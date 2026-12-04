<?php
namespace App\Http\Controllers;
use App\Models\{Exam, ExamSession, Answer, Subject, SchoolClass, Major, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class ManageController extends Controller {
    private function mayManage(Exam $exam) { abort_unless($exam->user_id === auth()->id() || auth()->user()->role === 'admin', 403); }

    // --- Analisis soal ---
    function analysis(Exam $exam) {
        $this->mayManage($exam);
        $ids = $exam->sessions()->whereNotNull('finished_at')->pluck('id');
        return view('exam.teacher.analisis', [
            'exam' => $exam, 'total' => $ids->count(),
            'questions' => $exam->questions()->with('options')->get(),
            'answers' => Answer::whereIn('exam_session_id', $ids)->get()->groupBy('question_id'),
        ]);
    }
    // --- Tambah waktu / reset sesi ---
    function addTime(Request $r, ExamSession $session) {
        $this->mayManage($session->exam);
        abort_if($session->finished_at, 403, 'Siswa sudah selesai.');
        $m = $r->validate(['minutes' => 'required|integer|min:1|max:120'])['minutes'];
        $session->increment('extra_minutes', $m);
        return back()->with('status', "Waktu {$session->user->name} ditambah $m menit.");
    }
    function reset(ExamSession $session) {
        $this->mayManage($session->exam);
        $name = $session->user->name; $session->delete();
        return back()->with('status', "Sesi $name direset. Siswa bisa mengerjakan ulang.");
    }
    // --- Kelola data ---
    function data() {
        return view('exam.teacher.data', [
            'subjects' => Subject::orderBy('name')->get(), 'classes' => SchoolClass::orderBy('grade')->orderBy('name')->get(),
            'majors' => Major::orderBy('code')->get(),
            'counts' => User::where('role', 'student')->selectRaw('class_id, count(*) as c')->groupBy('class_id')->pluck('c', 'class_id'),
        ]);
    }
    function storeSubject(Request $r) {
        $d = $r->validate(['name' => 'required|string|max:80|unique:subjects,name'], ['name.unique' => 'Mapel itu sudah ada.']);
        Subject::create($d); return back()->with('status', 'Mapel ditambahkan.');
    }
    function storeClass(Request $r) {
        $d = $r->validate(['name' => 'required|string|max:40|unique:classes,name', 'major_id' => 'nullable|exists:majors,id', 'grade' => 'nullable|integer|in:10,11,12'], ['name.unique' => 'Nama kelas itu sudah ada.']);
        SchoolClass::create($d); return back()->with('status', 'Kelas ditambahkan.');
    }
    function storeStudent(Request $r) {
        $d = $r->validate(['nis' => 'required|string|max:20|unique:users,nis', 'name' => 'required|string|max:100', 'class_id' => 'required|exists:classes,id'], ['nis.unique' => 'NIS itu sudah terdaftar.']);
        User::forceCreate(['name' => $d['name'], 'nis' => $d['nis'], 'email' => $d['nis'] . '@siswa.test', 'password' => bcrypt('password'),
            'role' => 'student', 'class_id' => $d['class_id'], 'email_verified_at' => now()]);
        return back()->with('status', "Siswa {$d['name']} ditambahkan (password awal: password).");
    }
    // Import CSV: kolom nis,nama,kelas (pemisah koma atau titik koma)
    function importStudents(Request $r) {
        $r->validate(['file' => 'required|file|mimes:csv,txt|max:2048']);
        $path = $r->file('file')->getRealPath();
        $first = (string) fgets(fopen($path, 'r')); $sep = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        $classes = SchoolClass::pluck('id', 'name'); $h = fopen($path, 'r'); $ok = $dup = $noClass = 0; $now = now();
        while (($row = fgetcsv($h, 0, $sep)) !== false) {
            $row = array_map(fn ($v) => trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $v)), $row);
            if (count($row) < 3 || $row[0] === '' || !ctype_digit($row[0])) continue; // lewati header/baris kosong
            [$nis, $name, $kelas] = $row;
            if (!isset($classes[$kelas])) { $noClass++; continue; }
            if (User::where('nis', $nis)->exists()) { $dup++; continue; }
            User::forceCreate(['name' => $name, 'nis' => $nis, 'email' => "$nis@siswa.test", 'password' => bcrypt('password'), 'role' => 'student', 'class_id' => $classes[$kelas], 'email_verified_at' => $now]);
            $ok++;
        }
        fclose($h);
        return back()->with('status', "Import selesai: $ok siswa ditambahkan, $dup NIS sudah ada, $noClass baris dilewati karena kelas tidak ditemukan.");
    }
    // --- Kelola ujian: ubah jadwal, tutup sekarang, hapus ---
    function examUpdate(Request $r, Exam $exam) {
        $this->mayManage($exam);
        $d = $r->validate(['title' => 'required|string|max:150', 'duration' => 'required|integer|min:1|max:600', 'start_at' => 'required|date', 'end_at' => 'required|date|after:start_at', 'token' => 'nullable|string|max:30'],
            ['end_at.after' => 'Waktu selesai harus setelah waktu mulai.']);
        $exam->update(['title' => $d['title'], 'duration' => $d['duration'], 'start_at' => $d['start_at'], 'end_at' => $d['end_at'], 'token' => $d['token'] ?? null]);
        return back()->with('status', 'Ujian diperbarui.');
    }
    function examClose(Exam $exam) {
        $this->mayManage($exam); $now = now();
        $exam->update(['start_at' => $exam->start_at->gt($now) ? $now->copy()->subMinute() : $exam->start_at, 'end_at' => $now]);
        return back()->with('status', 'Ujian ditutup. Siswa yang sedang mengerjakan otomatis dikumpulkan.');
    }
    function examDestroy(Exam $exam) {
        $this->mayManage($exam); $t = $exam->title; $exam->delete();
        return back()->with('status', "Ujian \"$t\" beserta seluruh hasilnya dihapus.");
    }
    // --- Riwayat nilai siswa ---
    function history() {
        $max = DB::table('exam_question')->join('questions', 'questions.id', '=', 'exam_question.question_id')
            ->groupBy('exam_question.exam_id')->selectRaw('exam_question.exam_id as eid, sum(questions.points) as p')->pluck('p', 'eid');
        return view('exam.student.riwayat', [
            'sessions' => ExamSession::where('user_id', auth()->id())->whereNotNull('finished_at')->with('exam.subject')->latest('finished_at')->get(), 'max' => $max,
        ]);
    }
}
