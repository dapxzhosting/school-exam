<?php
namespace App\Http\Controllers;
use App\Models\{Exam, ExamSession, SchoolClass};
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
// Log pelanggaran terperinci untuk guru + tombol "buka kembali" bagi siswa yang terhenti karena salah deteksi.
class ViolationLogController extends Controller {
    const LABELS = [
        'pindah_tab' => 'Pindah tab', 'tab' => 'Pindah tab', 'keluar_jendela' => 'Keluar jendela / aplikasi',
        'frame_pause' => 'Layar berhenti (diduga pindah)', 'keluar_fullscreen' => 'Keluar layar penuh',
        'refresh_halaman' => 'Muat ulang / buka ulang halaman', 'lainnya' => 'Lainnya',
    ];
    private function mayManage(Exam $exam) { abort_unless($exam->user_id === auth()->id() || auth()->user()->role === 'admin', 403); }
    private function base(Exam $exam, Request $r, bool $withType = true) {
        return DB::table('violations as v')
            ->join('exam_sessions as s', 's.id', '=', 'v.exam_session_id')
            ->join('users as u', 'u.id', '=', 's.user_id')
            ->where('s.exam_id', $exam->id)
            ->when($r->filled('kelas'), fn ($q) => $q->where('u.class_id', (int) $r->input('kelas')))
            ->when($withType && $r->filled('jenis'), fn ($q) => $q->where('v.type', (string) $r->input('jenis')))
            ->when($r->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('u.name', 'like', '%' . $r->input('q') . '%')->orWhere('u.nis', 'like', '%' . $r->input('q') . '%')));
    }

    function index(Request $r, Exam $exam) {
        $this->mayManage($exam);
        $events = $this->base($exam, $r)->select('v.id', 'v.type', 'v.created_at', 's.id as session_id', 'u.name', 'u.nis', 'u.class_id')
            ->orderByDesc('v.created_at')->orderByDesc('v.id')->paginate(25)->withQueryString();
        $perStudent = $this->base($exam, $r)->selectRaw('s.id as session_id, u.name, u.nis, u.class_id, s.finished_at, count(*) as total, max(v.created_at) as last_at')
            ->groupBy('s.id', 'u.name', 'u.nis', 'u.class_id', 's.finished_at')->orderByDesc('total')->limit(100)->get();
        $byType = $this->base($exam, $r, false)->selectRaw('v.type, count(*) as c')->groupBy('v.type')->pluck('c', 'type');
        $stopped = $this->base($exam, $r, false)->selectRaw('v.exam_session_id')->groupBy('v.exam_session_id')
            ->havingRaw('count(*) >= ?', [ExamExtraController::MAX_VIOLATIONS])->get()->count();
        return view('exam.teacher.pelanggaran', [
            'exam' => $exam, 'events' => $events, 'perStudent' => $perStudent, 'byType' => $byType, 'stopped' => $stopped,
            'classes' => SchoolClass::orderBy('name')->get(['id', 'name']), 'labels' => self::LABELS, 'max' => ExamExtraController::MAX_VIOLATIONS,
        ]);
    }
    function export(Request $r, Exam $exam) {
        $this->mayManage($exam);
        $classes = SchoolClass::pluck('name', 'id');
        $rows = $this->base($exam, $r)->select('v.type', 'v.created_at', 'u.name', 'u.nis', 'u.class_id')->orderBy('v.created_at')->get();
        return response()->streamDownload(function () use ($rows, $classes) {
            $safe = fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
            $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
            fputcsv($o, ['Waktu', 'NIS', 'Nama', 'Kelas', 'Jenis']);
            foreach ($rows as $x) fputcsv($o, [$x->created_at, $safe($x->nis), $safe($x->name), $classes[$x->class_id] ?? '-', self::LABELS[$x->type] ?? $x->type]);
            fclose($o);
        }, 'pelanggaran-' . Str::slug($exam->title) . '.csv', ['Content-Type' => 'text/csv']);
    }
    // Buka kembali sesi yang sudah dikumpulkan (mis. salah deteksi): jawaban tetap, pelanggaran direset, waktu dijamin cukup.
    function reopen(Request $r, ExamSession $session) {
        $this->mayManage($session->exam);
        abort_unless($session->finished_at, 403, 'Sesi ini belum selesai.');
        $m = $r->validate(['minutes' => 'required|integer|min:1|max:120'])['minutes'];
        DB::transaction(function () use ($session, $m) {
            DB::table('violations')->where('exam_session_id', $session->id)->delete();
            $base = $session->started_at->copy()->addMinutes($session->exam->duration);
            $cap = $session->exam->end_at;
            $anchor = $base->lt($cap) ? $base : $cap;           // batas sebelum tambahan waktu
            $target = now()->addMinutes($m);
            $need = $anchor->lt($target) ? (int) ceil(abs($anchor->diffInSeconds($target)) / 60) : 0;
            $session->update(['finished_at' => null, 'score' => null, 'page_token' => null, 'extra_minutes' => max((int) $session->extra_minutes, $need)]);
        });
        return back()->with('status', "Sesi {$session->user->name} dibuka kembali. Pelanggaran direset dan waktu dilanjutkan.");
    }
}
