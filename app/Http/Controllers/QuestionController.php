<?php
namespace App\Http\Controllers;
use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class QuestionController extends Controller {
    function store(Request $r) {
        $d = $r->validate([
            'subject_id' => 'required|exists:subjects,id',
            'type' => 'required|in:mcq,essay',
            'body' => 'required|string',
            'points' => 'required|integer|min:1|max:100',
            'options' => 'exclude_unless:type,mcq|required|array',
            'options.*' => 'nullable|string|max:500',
            'correct' => 'exclude_unless:type,mcq|required|integer',
            'image' => 'nullable|' . QuestionImageController::RULE,
        ], QuestionImageController::MESSAGES + [
            'subject_id.required' => 'Pilih mata pelajaran.', 'body.required' => 'Teks soal wajib diisi.',
            'points.required' => 'Poin wajib diisi.', 'correct.required' => 'Pilih jawaban yang benar.',
        ]);
        // Opsi kosong diabaikan; kunci array = nomor opsi yang dikirim form.
        $opts = collect($d['options'] ?? [])->map(fn ($v) => trim((string) $v))->filter(fn ($v) => $v !== '');
        if ($d['type'] === 'mcq') {
            if ($opts->count() !== 5) return back()->withInput()->withErrors(['options' => 'Pilihan ganda harus memiliki 5 opsi (A–E) yang terisi semua.']);
            if (!$opts->has((int) $d['correct'])) return back()->withInput()->withErrors(['correct' => 'Jawaban benar harus berada pada opsi yang terisi.']);
        }
        DB::transaction(function () use ($d, $opts, $r) {
            $q = Question::create(['user_id' => auth()->id(), 'subject_id' => $d['subject_id'], 'type' => $d['type'], 'body' => $d['body'], 'points' => $d['points']]);
            if ($d['type'] === 'mcq') foreach ($opts as $i => $label) $q->options()->create(['label' => $label, 'is_correct' => $i === (int) $d['correct']]);
            if ($r->hasFile('image')) QuestionImageController::save($q, $r->file('image'));
        });
        return redirect()->route('guru.soal')->with('status', 'Soal berhasil disimpan.');
    }
    function destroy(Question $question) {
        abort_unless($question->user_id === auth()->id() || auth()->user()->role === 'admin', 403, 'Soal ini milik guru lain.');
        if (DB::table('exam_question')->where('question_id', $question->id)->exists()) {
            return back()->withErrors(['delete' => 'Soal ini sudah dipakai di ujian, jadi tidak bisa dihapus.']);
        }
        $question->delete();
        return back()->with('status', 'Soal dihapus.');
    }
}
