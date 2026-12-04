<?php
namespace App\Http\Controllers;
use App\Models\{Exam, ExamSession, SchoolClass};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class ExamExtraController extends Controller {
    const MAX_VIOLATIONS = 3; // batas pelanggaran sebelum ujian otomatis dikumpulkan

    private function mayManage(Exam $exam) { abort_unless($exam->user_id === auth()->id() || auth()->user()->role === 'admin', 403); }
    private function data(Exam $exam) {
        foreach ($exam->sessions()->whereNull('finished_at')->get() as $x) if ($x->expired()) $x->finish(); // sesi yang waktunya habis ikut dikumpulkan
        $sessions = $exam->sessions()->with('user')->get();
        $viol = DB::table('violations')->whereIn('exam_session_id', $sessions->pluck('id'))
            ->selectRaw('exam_session_id, count(*) as c')->groupBy('exam_session_id')->pluck('c', 'exam_session_id');
        return [$sessions, $viol, SchoolClass::pluck('name', 'id')];
    }
    function rekap(Exam $exam) {
        $this->mayManage($exam);
        [$sessions, $viol, $classes] = $this->data($exam);
        $hasEssay = $exam->questions()->where('type', 'essay')->exists();
        $max = (int) $exam->questions()->sum('points');
        return view('exam.teacher.rekap', compact('exam', 'sessions', 'viol', 'classes', 'hasEssay', 'max'));
    }
    function export(Exam $exam) {
        $this->mayManage($exam);
        [$sessions, $viol, $classes] = $this->data($exam);
        $max = (int) $exam->questions()->sum('points');
        return response()->streamDownload(function () use ($sessions, $viol, $classes, $max) {
            $safe = fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v; // cegah formula berbahaya di Excel
            $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF"); // BOM supaya Excel membaca UTF-8
            fputcsv($o, ['NIS', 'Nama', 'Kelas', 'Mulai', 'Selesai', 'Nilai', 'Nilai (0-100)', 'Pelanggaran']);
            foreach ($sessions as $s) fputcsv($o, [$safe($s->user->nis), $safe($s->user->name), $classes[$s->user->class_id] ?? '-', $s->started_at, $s->finished_at, $s->score, ($max && $s->score !== null) ? round($s->score / $max * 100) : '', $viol[$s->id] ?? 0]);
            fclose($o);
        }, 'hasil-' . Str::slug($exam->title) . '.csv', ['Content-Type' => 'text/csv']);
    }
    // Koreksi esai manual
    function grade(ExamSession $session) {
        $this->mayManage($session->exam);
        abort_unless($session->finished_at, 403, 'Siswa belum selesai mengerjakan.');
        $answers = $session->answers()->with('question')->whereHas('question', fn ($q) => $q->where('type', 'essay'))->get();
        return view('exam.teacher.grade', compact('session', 'answers'));
    }
    function saveGrade(Request $r, ExamSession $session) {
        $this->mayManage($session->exam);
        abort_unless($session->finished_at, 403);
        foreach ($session->answers()->with('question')->get() as $a) {
            $v = $r->input("score.{$a->id}");
            if ($a->question->type !== 'essay' || $v === null || $v === '') continue;
            $a->update(['score' => min(max((float) $v, 0), $a->question->points)]);
        }
        $session->update(['score' => $session->answers()->sum('score')]);
        return redirect()->route('guru.rekap', $session->exam_id)->with('status', 'Nilai esai tersimpan.');
    }
    // Sinkron sisa waktu dari server (agar tambahan waktu dari guru berlaku langsung di layar siswa)
    function time(ExamSession $session) {
        abort_unless($session->user_id === auth()->id(), 403);
        if (!$session->finished_at && $session->expired()) $session->finish();
        return ['finished' => (bool) $session->finished_at, 'left' => $session->finished_at ? 0 : max(0, (int) now()->diffInSeconds($session->deadline(), false))];
    }
    // Anti-curang: dicatat saat siswa pindah tab / keluar jendela
    function violation(Request $r, ExamSession $session) {
        abort_unless($session->user_id === auth()->id(), 403);
        if ($session->finished_at) return ['count' => 0, 'max' => self::MAX_VIOLATIONS, 'finished' => true];
        DB::table('violations')->insert(['exam_session_id' => $session->id, 'type' => substr((string) $r->input('type', 'tab'), 0, 30), 'created_at' => now()]);
        $n = DB::table('violations')->where('exam_session_id', $session->id)->count();
        $done = $n >= self::MAX_VIOLATIONS;
        if ($done) $session->finish();
        return ['count' => $n, 'max' => self::MAX_VIOLATIONS, 'finished' => $done];
    }
}
