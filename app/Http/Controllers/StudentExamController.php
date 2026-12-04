<?php
namespace App\Http\Controllers;
use App\Models\{Exam, ExamSession, Answer, QuestionOption};
use Illuminate\Http\Request;
class StudentExamController extends Controller {
    // Menampilkan SEMUA ujian untuk kelas siswa (belum dibuka / berlangsung / ditutup), supaya tidak terlihat "hilang".
    function index() {
        $u = auth()->user();
        // Sesi yang waktunya sudah habis tapi belum dikumpulkan ikut dikumpulkan & dinilai.
        ExamSession::where('user_id', $u->id)->whereNull('finished_at')->with('exam')->get()->each(fn ($s) => $s->expired() && $s->finish());
        $exams = Exam::where(fn ($q) => $q->whereNull('class_id')->orWhere('class_id', $u->class_id))
            ->with('subject')->orderByDesc('start_at')->limit(30)->get();
        $sessions = ExamSession::where('user_id', $u->id)->get()->keyBy('exam_id');
        return view('exam.student.index', compact('exams', 'sessions'));
    }
    function start(Request $r, Exam $exam) {
        abort_unless(is_null($exam->class_id) || $exam->class_id == auth()->user()->class_id, 403, 'Ujian ini bukan untuk kelasmu.');
        $s = ExamSession::where(['exam_id' => $exam->id, 'user_id' => auth()->id()])->first();
        if ($s) { // lanjutkan sesi yang masih berjalan: tanpa token, dan walau jadwal ujian sudah lewat (mis. diberi tambahan waktu)
            if ($s->finished_at || $s->expired()) { $s->finish(); return redirect()->route('siswa.index')->with('status', 'Ujian sudah selesai.'); }
            return redirect()->route('siswa.show', $s);
        }
        if (!now()->between($exam->start_at, $exam->end_at)) return back()->with('error', 'Ujian belum dibuka atau sudah ditutup.');
        if ($exam->token && !hash_equals($exam->token, (string) $r->token)) return back()->with('error', 'Token salah.');
        $s = ExamSession::firstOrCreate(['exam_id' => $exam->id, 'user_id' => auth()->id()], ['started_at' => now()]);
        return redirect()->route('siswa.show', $s);
    }
    private function own(ExamSession $s) { abort_unless($s->user_id === auth()->id(), 403); }
    function show(ExamSession $session) {
        $this->own($session);
        if ($session->finished_at || $session->expired()) { $session->finish(); return redirect()->route('siswa.index')->with('status', 'Ujian sudah selesai.'); }
        $exam = $session->exam;
        $questions = $exam->questions()->orderBy('questions.id')->with('options:id,question_id,label')->get(); // is_correct tidak dikirim ke browser
        if ($exam->shuffle) {
            $questions = $questions->shuffle($session->id)->each(fn ($q) => $q->setRelation('options', $q->options->shuffle($session->id + $q->id)));
        }
        $answers = $session->answers->keyBy('question_id');
        $remaining = max(0, (int) now()->diffInSeconds($session->deadline(), false));
        return view('exam.student.take', compact('session', 'questions', 'answers', 'remaining'));
    }
    function answer(Request $r, ExamSession $session) {
        $this->own($session);
        if ($session->finished_at || $session->expired()) return response()->json(['ok' => false], 409);
        $d = $r->validate(['question_id' => 'required|integer', 'option_id' => 'nullable|integer', 'text' => 'nullable|string|max:10000']);
        abort_unless($session->exam->questions()->whereKey($d['question_id'])->exists(), 422);
        if (!empty($d['option_id'])) abort_unless(QuestionOption::where('id', $d['option_id'])->where('question_id', $d['question_id'])->exists(), 422);
        Answer::updateOrCreate(['exam_session_id' => $session->id, 'question_id' => $d['question_id']], ['option_id' => $d['option_id'] ?? null, 'text' => $d['text'] ?? null]);
        return ['ok' => true];
    }
    function finish(ExamSession $session) {
        $this->own($session); $session->finish();
        return redirect()->route('siswa.index')->with('status', 'Ujian selesai. Jawaban Anda tersimpan.');
    }
}
