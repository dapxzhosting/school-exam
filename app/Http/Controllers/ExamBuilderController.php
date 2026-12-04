<?php
namespace App\Http\Controllers;
use App\Models\Exam;
use Illuminate\Http\Request;
class ExamBuilderController extends Controller {
    function store(Request $r) {
        $d = $r->validate([
            'title' => 'required|string|max:150', 'subject_id' => 'required|exists:subjects,id', 'class_id' => 'nullable|exists:classes,id',
            'duration' => 'required|integer|min:1|max:600', 'start_at' => 'required|date', 'end_at' => 'required|date|after:start_at',
            'token' => 'nullable|string|max:30', 'questions' => 'required|array|min:1', 'questions.*' => 'exists:questions,id',
        ], [
            'title.required' => 'Judul ujian wajib diisi.', 'questions.required' => 'Pilih minimal 1 soal.', 'questions.min' => 'Pilih minimal 1 soal.',
            'end_at.after' => 'Waktu selesai harus setelah waktu mulai.', 'start_at.required' => 'Waktu mulai wajib diisi.', 'end_at.required' => 'Waktu selesai wajib diisi.',
        ]);
        $e = Exam::create([
            'user_id' => auth()->id(), 'subject_id' => $d['subject_id'], 'class_id' => $d['class_id'] ?? null, 'title' => $d['title'],
            'duration' => $d['duration'], 'start_at' => $d['start_at'], 'end_at' => $d['end_at'], 'token' => $d['token'] ?? null, 'shuffle' => $r->boolean('shuffle'),
        ]);
        $e->questions()->sync($d['questions']);
        return redirect()->route('guru.ujian')->with('status', 'Ujian "' . $e->title . '" berhasil dibuat.');
    }
}
