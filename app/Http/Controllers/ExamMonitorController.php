<?php
namespace App\Http\Controllers;
use App\Models\{Exam, ExamSession, SchoolClass, User};
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
// Pemantauan langsung untuk guru: status tiap siswa, tambah waktu, pengumuman, dan paksa selesai.
class ExamMonitorController extends Controller {
    const ONLINE_SECONDS = 45; // detak siswa tiap 15 dtk; lebih dari 45 dtk tanpa detak = offline

    private function mayManage(Exam $exam) { abort_unless($exam->user_id === auth()->id() || auth()->user()->role === 'admin', 403); }

    function index(Exam $exam) {
        $this->mayManage($exam);
        return view('exam.teacher.monitor', ['exam' => $exam->load('subject'), 'max' => ExamExtraController::MAX_VIOLATIONS]);
    }
    function data(Exam $exam) {
        $this->mayManage($exam);
        return response()->json($this->snapshot($exam));
    }

    private function snapshot(Exam $exam): array {
        $total = $exam->questions()->count();
        $sessions = ExamSession::where('exam_id', $exam->id)->get()->keyBy('user_id');
        $ids = $sessions->pluck('id')->all();
        $students = User::where('role', 'student')->where(function ($q) use ($exam, $sessions) {
            if ($exam->class_id) $q->where('class_id', $exam->class_id)->orWhereIn('id', $sessions->keys()->all());
            else $q->whereRaw('1 = 1');
        })->orderBy('name')->get(['id', 'name', 'nis', 'class_id']);
        $answered = DB::table('answers')->whereIn('exam_session_id', $ids)
            ->where(fn ($q) => $q->whereNotNull('option_id')->orWhere(fn ($w) => $w->whereNotNull('text')->where('text', '!=', '')))
            ->groupBy('exam_session_id')->selectRaw('exam_session_id, count(*) as c')->pluck('c', 'exam_session_id');
        $viol = DB::table('violations')->whereIn('exam_session_id', $ids)->groupBy('exam_session_id')->selectRaw('exam_session_id, count(*) as c')->pluck('c', 'exam_session_id');
        $classes = SchoolClass::pluck('name', 'id');
        $order = ['berlangsung' => 0, 'belum' => 1, 'selesai' => 2];

        $rows = $students->map(function ($u) use ($sessions, $answered, $viol, $classes, $total) {
            $s = $sessions->get($u->id);
            $status = !$s ? 'belum' : ($s->finished_at ? 'selesai' : 'berlangsung');
            $seen = ($s && $s->last_seen_at) ? Carbon::parse($s->last_seen_at) : null;
            return [
                'session_id' => $s?->id, 'name' => $u->name, 'nis' => $u->nis, 'class' => $classes[$u->class_id] ?? '-', 'status' => $status,
                'answered' => $s ? (int) ($answered[$s->id] ?? 0) : 0, 'total' => $total, 'violations' => $s ? (int) ($viol[$s->id] ?? 0) : 0,
                'left' => $status === 'berlangsung' ? max(0, (int) now()->diffInSeconds($s->deadline(), false)) : null,
                'online' => $status === 'berlangsung' && $seen && $seen->gt(now()->subSeconds(self::ONLINE_SECONDS)),
                'score' => $status === 'selesai' ? $s->score : null,
            ];
        })->sortBy([fn ($a, $b) => $order[$a['status']] <=> $order[$b['status']], fn ($a, $b) => strcmp($a['name'], $b['name'])])->values();

        return [
            'rows' => $rows,
            'summary' => [
                'belum' => $rows->where('status', 'belum')->count(), 'berlangsung' => $rows->where('status', 'berlangsung')->count(),
                'selesai' => $rows->where('status', 'selesai')->count(), 'melanggar' => $rows->where('violations', '>', 0)->count(),
                'offline' => $rows->where('status', 'berlangsung')->where('online', false)->count(),
            ],
            'announcements' => DB::table('exam_announcements')->where('exam_id', $exam->id)->orderByDesc('id')->limit(5)->get(['body', 'created_at'])
                ->map(fn ($a) => ['body' => $a->body, 'at' => Carbon::parse($a->created_at)->format('H:i')])->values(),
            'time' => now()->format('H:i:s'),
        ];
    }

    // Tambah waktu untuk satu siswa (session_id) atau semua yang sedang mengerjakan.
    function extend(Request $r, Exam $exam) {
        $this->mayManage($exam);
        $d = $r->validate(['minutes' => 'required|integer|min:1|max:120', 'session_id' => 'nullable|integer']);
        $q = ExamSession::where('exam_id', $exam->id)->whereNull('finished_at');
        if (!empty($d['session_id'])) $q->whereKey($d['session_id']);
        $n = $q->increment('extra_minutes', $d['minutes']);
        return back()->with($n ? 'status' : 'error', $n ? "Waktu ditambah {$d['minutes']} menit untuk {$n} siswa." : 'Tidak ada siswa yang sedang mengerjakan.');
    }
    function announce(Request $r, Exam $exam) {
        $this->mayManage($exam);
        $d = $r->validate(['body' => 'required|string|max:300']);
        DB::table('exam_announcements')->insert(['exam_id' => $exam->id, 'user_id' => auth()->id(), 'body' => trim($d['body']), 'created_at' => now(), 'updated_at' => now()]);
        return back()->with('status', 'Pengumuman terkirim ke peserta yang sedang mengerjakan.');
    }
    // Paksa selesai: jawaban yang sudah masuk dinilai, siswa tidak bisa melanjutkan.
    function forceFinish(ExamSession $session) {
        $this->mayManage($session->exam);
        if ($session->finished_at) return back()->with('error', 'Sesi siswa ini sudah selesai.');
        $session->finish();
        return back()->with('status', "Ujian {$session->user->name} diselesaikan.");
    }
}
