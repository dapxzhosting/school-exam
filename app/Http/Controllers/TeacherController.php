<?php
namespace App\Http\Controllers;
use App\Models\{Exam, Question, Subject, SchoolClass};
use Illuminate\Http\Request;
class TeacherController extends Controller {
    function questions() {
        return view('exam.teacher.questions', ['questions' => Question::with(['subject', 'options'])->latest()->paginate(20), 'subjects' => Subject::all()]);
    }
    function storeQuestion(Request $r) {
        $d = $r->validate([
            'subject_id' => 'required|exists:subjects,id', 'type' => 'required|in:mcq,essay', 'body' => 'required',
            'points' => 'required|integer|min:1', 'options' => 'required_if:type,mcq|array', 'options.*' => 'nullable|string', 'correct' => 'required_if:type,mcq|integer',
        ]);
        $q = Question::create(['user_id' => auth()->id()] + collect($d)->only('subject_id', 'type', 'body', 'points')->all());
        if ($d['type'] === 'mcq') foreach (array_filter($d['options'], 'strlen') as $i => $l) $q->options()->create(['label' => $l, 'is_correct' => $i == $d['correct']]);
        return back();
    }
    function exams() {
        return view('exam.teacher.exams', [
            'exams' => Exam::withCount('sessions')->with('subject')->latest()->get(),
            'subjects' => Subject::all(), 'classes' => SchoolClass::all(), 'questions' => Question::with('subject')->latest()->get(),
        ]);
    }
    function storeExam(Request $r) {
        $d = $r->validate([
            'title' => 'required', 'subject_id' => 'required|exists:subjects,id', 'class_id' => 'nullable|exists:classes,id',
            'duration' => 'required|integer|min:1', 'start_at' => 'required|date', 'end_at' => 'required|date|after:start_at',
            'token' => 'nullable|string', 'questions' => 'required|array|min:1', 'questions.*' => 'exists:questions,id',
        ]);
        $e = Exam::create(['user_id' => auth()->id(), 'shuffle' => $r->boolean('shuffle')] + collect($d)->except('questions')->all());
        $e->questions()->sync($d['questions']);
        return back();
    }
    function results(Exam $exam) {
        abort_unless($exam->user_id === auth()->id() || auth()->user()->role === 'admin', 403);
        return view('exam.teacher.results', ['exam' => $exam, 'sessions' => $exam->sessions()->with('user')->get()]);
    }
}
