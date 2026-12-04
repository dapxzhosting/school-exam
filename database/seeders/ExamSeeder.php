<?php
namespace Database\Seeders;
use App\Models\{User, Subject, SchoolClass, Question, Exam};
use Illuminate\Database\Seeder;
class ExamSeeder extends Seeder {
    public function run(): void {
        $c = SchoolClass::create(['name' => 'X IPA 1']);
        $s = Subject::create(['name' => 'Matematika']);
        User::forceCreate(['name' => 'Admin', 'email' => 'admin@ujian.test', 'password' => bcrypt('password'), 'role' => 'admin']);
        $g = User::forceCreate(['name' => 'Guru Demo', 'email' => 'guru@ujian.test', 'password' => bcrypt('password'), 'role' => 'teacher']);
        User::forceCreate(['name' => 'Siswa Demo', 'email' => 'siswa@ujian.test', 'password' => bcrypt('password'), 'role' => 'student', 'class_id' => $c->id]);
        $q = Question::create(['user_id' => $g->id, 'subject_id' => $s->id, 'type' => 'mcq', 'body' => 'Berapakah 7 x 8?', 'points' => 10]);
        foreach (['54' => 0, '56' => 1, '58' => 0, '64' => 0] as $l => $ok) $q->options()->create(['label' => (string) $l, 'is_correct' => (bool) $ok]);
        $e = Question::create(['user_id' => $g->id, 'subject_id' => $s->id, 'type' => 'essay', 'body' => 'Jelaskan apa itu bilangan prima.', 'points' => 20]);
        $x = Exam::create(['user_id' => $g->id, 'subject_id' => $s->id, 'class_id' => $c->id, 'title' => 'Ulangan Harian 1', 'duration' => 30, 'start_at' => now()->subHour(), 'end_at' => now()->addDays(7), 'shuffle' => true]);
        $x->questions()->sync([$q->id, $e->id]);
    }
}
