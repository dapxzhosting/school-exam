<?php
namespace Tests\Feature;
use App\Models\{Exam, ExamSession, Question, SchoolClass, Subject, User};
use Tests\TestCase;
// Mode ujian (waktu di atas, tanpa tombol keluar) dan aturan pilihan ganda A–E.
class ExamModeAndOptionsTest extends TestCase {
    protected function setUp(): void {
        parent::setUp();
        if (!(config('database.default') === 'sqlite' && config('database.connections.sqlite.database') === ':memory:')) $this->markTestSkipped('Hanya jalan di SQLite :memory:.');
        $this->artisan('migrate');
    }
    private function world(): array {
        $sub = Subject::create(['name' => 'Mat']); $c = SchoolClass::create(['name' => 'X A']);
        $t = User::forceCreate(['name' => 'Guru', 'email' => 'g@t.test', 'password' => bcrypt('x'), 'role' => 'teacher']);
        $a = User::forceCreate(['name' => 'Budi Santoso', 'email' => 'a@s.test', 'nis' => '111', 'password' => bcrypt('x'), 'role' => 'student', 'class_id' => $c->id]);
        $q = Question::create(['user_id' => $t->id, 'subject_id' => $sub->id, 'type' => 'mcq', 'body' => 'Berapa 1+1?', 'points' => 10]);
        foreach (['1', '2', '3', '4', '5'] as $i => $l) $q->options()->create(['label' => $l, 'is_correct' => $i === 1]);
        $e = Exam::create(['user_id' => $t->id, 'subject_id' => $sub->id, 'class_id' => $c->id, 'title' => 'Ulangan Harian', 'duration' => 30, 'start_at' => now()->subHour(), 'end_at' => now()->addHour(), 'shuffle' => false]);
        $e->questions()->sync([$q->id]);
        return [$e, $q, $t, $a, $sub];
    }
    public function test_halaman_ujian_tanpa_tombol_keluar_waktu_di_atas_dan_nama_akun_tampil(): void {
        [$e, , , $a] = $this->world();
        $s = ExamSession::create(['exam_id' => $e->id, 'user_id' => $a->id, 'started_at' => now()]);
        $html = $this->actingAs($a)->get(route('siswa.show', $s))->assertOk()->assertSee('Budi Santoso')->assertDontSee(route('logout'), false)->assertDontSee('aria-label="Keluar"', false)->getContent();
        $this->assertLessThan(strpos($html, 'class="q card'), strpos($html, 'id="timer"'));
        $this->assertLessThan(strpos($html, '</header>'), strpos($html, 'id="timer"')); // waktu berada di dalam bilah atas
        $this->assertStringNotContainsString('student-timer card', $html);
        // urutan: soal + jawaban (atas) -> Selesai -> nomor soal (bawah)
        $this->assertSame(1, substr_count($html, 'Sebelumnya'));                         // tombol Sebelumnya ada di dalam kartu soal
        $this->assertGreaterThan(strrpos($html, 'class="q card'), strpos($html, 'id="fin-wrap"'));
        $this->assertGreaterThan(strpos($html, 'id="fin-wrap"'), strpos($html, 'class="question-nav'));
        $this->assertStringNotContainsString('id="exam-bar"', $html);
        $this->assertStringContainsString('autocomplete="off"', $html);                  // browser tidak memulihkan pilihan lama
        $this->assertStringContainsString('id="cur-q"', $html);            // penanda nomor soal aktif di bilah atas
        $this->assertStringContainsString('Plus+Jakarta+Sans', $html);       // font baru dimuat
        $this->assertLessThan(strpos($html, '</header>'), strpos($html, 'id="cur-q"'));
        // halaman lain tetap punya tombol keluar
        $this->actingAs($a)->get(route('siswa.index'))->assertOk()->assertSee(route('logout'), false);
    }
    public function test_selesai_muncul_hanya_setelah_semua_soal_terjawab_dan_tanpa_ragu_ragu(): void {
        [$e, $q, , $a] = $this->world();
        $s = ExamSession::create(['exam_id' => $e->id, 'user_id' => $a->id, 'started_at' => now()]);
        $html = $this->actingAs($a)->get(route('siswa.show', $s))->assertOk()->assertDontSee('Ragu-ragu')->getContent();
        $this->assertStringContainsString('id="fin-wrap" class="fin-wrap d-none"', $html);                       // belum terjawab -> tersembunyi
        $this->assertGreaterThan(strrpos($html, 'class="q card'), strpos($html, 'id="fin"'));                    // tombol ada di bawah soal, bukan di bilah atas
        $this->assertLessThan(strpos($html, '</header>'), strpos($html, 'id="timer"'));
        $this->assertGreaterThan(strpos($html, '</header>'), strpos($html, 'id="fin"'));
        \App\Models\Answer::create(['exam_session_id' => $s->id, 'question_id' => $q->id, 'option_id' => $q->options()->first()->id]);
        $this->actingAs($a)->get(route('siswa.show', $s))->assertOk()->assertSee('id="fin-wrap" class="fin-wrap "', false);
    }
    public function test_pilihan_ganda_wajib_lima_opsi(): void {
        [, , $t, , $sub] = $this->world();
        $base = ['subject_id' => $sub->id, 'type' => 'mcq', 'body' => 'Soal baru', 'points' => 5, 'correct' => 2];
        $this->actingAs($t)->post(route('guru.soal.simpan'), $base + ['options' => ['a', 'b', 'c', 'd', '']])->assertSessionHasErrors('options');
        $this->assertSame(1, Question::count());
        $this->actingAs($t)->post(route('guru.soal.simpan'), $base + ['options' => ['a', 'b', 'c', 'd', 'e']])->assertSessionHasNoErrors();
        $q = Question::where('body', 'Soal baru')->firstOrFail();
        $this->assertSame(5, $q->options()->count()); $this->assertSame(1, $q->options()->where('is_correct', true)->count());
    }
    public function test_bank_soal_menampilkan_lima_opsi_abcde(): void {
        [, , $t] = $this->world();
        $this->actingAs($t)->get(route('guru.soal'))->assertOk()->assertSee('while(n<5)addOpt', false)->assertDontSee('+ Tambah opsi')->assertSee('A. 1');
    }
}
