<?php
namespace Tests\Feature;
use App\Models\{Exam, ExamSession, Question, SchoolClass, Subject, User};
use Tests\TestCase;
// Uji logika inti. AMAN: hanya jalan di SQLite :memory: (cek phpunit.xml); selain itu otomatis dilewati supaya database aslimu tidak tersentuh.
class ExamFlowTest extends TestCase {
    protected function setUp(): void {
        parent::setUp();
        if (!(config('database.default') === 'sqlite' && config('database.connections.sqlite.database') === ':memory:')) {
            $this->markTestSkipped('Dilewati: aktifkan DB_CONNECTION=sqlite dan DB_DATABASE=:memory: di phpunit.xml agar database aslimu aman.');
        }
        $this->artisan('migrate');
    }
    private function world(): array {
        $sub = Subject::create(['name' => 'Mat']); $c1 = SchoolClass::create(['name' => 'X A']); $c2 = SchoolClass::create(['name' => 'X B']);
        $t = User::forceCreate(['name' => 'Guru', 'email' => 'g@t.test', 'password' => bcrypt('x'), 'role' => 'teacher']);
        $st = fn ($n, $c) => User::forceCreate(['name' => "S$n", 'email' => "$n@s.test", 'nis' => $n, 'password' => bcrypt('x'), 'role' => 'student', 'class_id' => $c->id]);
        $q = Question::create(['user_id' => $t->id, 'subject_id' => $sub->id, 'type' => 'mcq', 'body' => 'q', 'points' => 10]);
        $ok = $q->options()->create(['label' => 'a', 'is_correct' => true]); $q->options()->create(['label' => 'b', 'is_correct' => false]);
        $e = Exam::create(['user_id' => $t->id, 'subject_id' => $sub->id, 'class_id' => $c1->id, 'title' => 'E', 'duration' => 30, 'start_at' => now()->subHour(), 'end_at' => now()->addHour(), 'token' => 'TKN', 'shuffle' => false]);
        $e->questions()->sync([$q->id]);
        return [$e, $q, $ok, $st('111', $c1), $st('222', $c2)];
    }
    public function test_teacher_question_bank_renders_mcq_preview_data(): void {
        [$exam] = $this->world();
        $teacher = User::findOrFail($exam->user_id);

        $this->actingAs($teacher)
            ->get(route('guru.soal'))
            ->assertOk()
            ->assertSee('data-q=', false)
            ->assertSee('subject-filter')
            ->assertSee('type-filter');
    }
    public function test_siswa_harus_mengaktifkan_layar_penuh_dan_suara_sebelum_mengerjakan(): void {
        [$exam, , , $student] = $this->world();
        $session = ExamSession::create(['exam_id' => $exam->id, 'user_id' => $student->id, 'started_at' => now()]);

        $this->actingAs($student)
            ->get(route('siswa.show', $session))
            ->assertOk()
            ->assertSee('Masuk ke ujian')
            ->assertSee('requestFullscreen', false)
            ->assertSee('playWarningSound', false);
    }
    public function test_siswa_kelas_lain_tidak_bisa_mulai(): void {
        [$e, , , , $b] = $this->world();
        $this->actingAs($b)->post(route('siswa.start', $e), ['token' => 'TKN'])->assertForbidden();
    }
    public function test_token_wajib_saat_mulai_tapi_tidak_saat_lanjut(): void {
        [$e, , , $a] = $this->world();
        $this->actingAs($a)->post(route('siswa.start', $e), ['token' => 'salah'])->assertSessionHas('error');
        $this->assertSame(0, ExamSession::count());
        $this->post(route('siswa.start', $e), ['token' => 'TKN']);
        $s = ExamSession::first(); $this->assertNotNull($s);
        $this->post(route('siswa.start', $e))->assertRedirect(route('siswa.show', $s)); // tanpa token
    }
    public function test_penilaian_pilihan_ganda(): void {
        [$e, $q, $ok, $a] = $this->world();
        $this->actingAs($a)->post(route('siswa.start', $e), ['token' => 'TKN']); $s = ExamSession::first();
        $this->postJson(route('siswa.answer', $s), ['question_id' => $q->id, 'option_id' => $ok->id])->assertOk();
        $this->post(route('siswa.finish', $s));
        $this->assertEquals(10, $s->fresh()->score);
    }
    public function test_tambahan_waktu_menggeser_batas(): void {
        [$e, , , $a] = $this->world();
        $s = ExamSession::create(['exam_id' => $e->id, 'user_id' => $a->id, 'started_at' => now()->subMinutes(31)]);
        $this->assertTrue($s->expired());
        $s->update(['extra_minutes' => 10]);
        $this->assertFalse($s->fresh()->expired());
    }
    public function test_lanjut_setelah_ujian_ditutup_jika_ada_tambahan_waktu(): void {
        [$e, , , $a] = $this->world();
        $e->update(['end_at' => now()->subMinutes(5)]);
        $s = ExamSession::create(['exam_id' => $e->id, 'user_id' => $a->id, 'started_at' => now()->subMinutes(20), 'extra_minutes' => 10]);
        $this->actingAs($a)->post(route('siswa.start', $e))->assertRedirect(route('siswa.show', $s));
    }
    public function test_sesi_kedaluwarsa_otomatis_dikumpulkan(): void {
        [$e, , , $a] = $this->world();
        $s = ExamSession::create(['exam_id' => $e->id, 'user_id' => $a->id, 'started_at' => now()->subMinutes(40)]);
        $this->actingAs($a)->get(route('siswa.index'))->assertOk();
        $this->assertNotNull($s->fresh()->finished_at);
    }
    public function test_sinkron_waktu_mengembalikan_sisa_detik(): void {
        [$e, , , $a] = $this->world();
        $s = ExamSession::create(['exam_id' => $e->id, 'user_id' => $a->id, 'started_at' => now()->subMinutes(10)]);
        $d = $this->actingAs($a)->getJson(route('siswa.waktu', $s))->assertOk()->json();
        $this->assertFalse($d['finished']); $this->assertGreaterThan(1100, $d['left']); $this->assertLessThanOrEqual(1200, $d['left']);
    }
    public function test_tiga_pelanggaran_mengumpulkan_ujian(): void {
        [$e, , , $a] = $this->world();
        $s = ExamSession::create(['exam_id' => $e->id, 'user_id' => $a->id, 'started_at' => now()]);
        $this->actingAs($a);
        $this->postJson(route('siswa.pelanggaran', $s)); $this->postJson(route('siswa.pelanggaran', $s));
        $this->assertTrue($this->postJson(route('siswa.pelanggaran', $s))->json('finished'));
        $this->assertNotNull($s->fresh()->finished_at);
    }
    public function test_teacher_rekap_shows_student_violations(): void {
        [$e, , , $student] = $this->world();
        $s = ExamSession::create(['exam_id' => $e->id, 'user_id' => $student->id, 'started_at' => now()]);

        $this->actingAs($student)
            ->postJson(route('siswa.pelanggaran', $s), ['type' => 'keluar_jendela'])
            ->assertOk()
            ->assertJsonPath('count', 1);

        $teacher = User::findOrFail($e->user_id);
        $this->actingAs($teacher)
            ->get(route('guru.rekap', $e))
            ->assertOk()
            ->assertSee('1x');
    }
}
