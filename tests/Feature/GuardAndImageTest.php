<?php
namespace Tests\Feature;
use App\Models\{Exam, ExamSession, Question, SchoolClass, Subject, User};
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
// Uji penjaga ujian (refresh/tab ganda/antrean pelanggaran), buka-kembali sesi, log pelanggaran, dan gambar soal.
class GuardAndImageTest extends TestCase {
    const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';
    protected function setUp(): void {
        parent::setUp();
        if (!(config('database.default') === 'sqlite' && config('database.connections.sqlite.database') === ':memory:')) $this->markTestSkipped('Hanya jalan di SQLite :memory:.');
        $this->artisan('migrate');
    }
    private function world(): array {
        $sub = Subject::create(['name' => 'Mat']); $c = SchoolClass::create(['name' => 'X A']);
        $t = User::forceCreate(['name' => 'Guru', 'email' => 'g@t.test', 'password' => bcrypt('x'), 'role' => 'teacher']);
        $t2 = User::forceCreate(['name' => 'Guru2', 'email' => 'g2@t.test', 'password' => bcrypt('x'), 'role' => 'teacher']);
        $st = fn ($n) => User::forceCreate(['name' => "S$n", 'email' => "$n@s.test", 'nis' => $n, 'password' => bcrypt('x'), 'role' => 'student', 'class_id' => $c->id]);
        $q = Question::create(['user_id' => $t->id, 'subject_id' => $sub->id, 'type' => 'mcq', 'body' => 'q', 'points' => 10]);
        $q->options()->create(['label' => 'a', 'is_correct' => true]); $q->options()->create(['label' => 'b', 'is_correct' => false]);
        $e = Exam::create(['user_id' => $t->id, 'subject_id' => $sub->id, 'class_id' => $c->id, 'title' => 'E', 'duration' => 30, 'start_at' => now()->subHour(), 'end_at' => now()->addHour(), 'token' => null, 'shuffle' => false]);
        $e->questions()->sync([$q->id]);
        return [$e, $q, $t, $t2, $st('111'), $st('222')];
    }
    private function png(): UploadedFile { return UploadedFile::fake()->createWithContent('a.png', base64_decode(self::PNG)); }

    public function test_refresh_dihitung_pelanggaran_tapi_tab_pertama_tidak(): void {
        [$e, , , , $a] = $this->world();
        $s = ExamSession::create(['exam_id' => $e->id, 'user_id' => $a->id, 'started_at' => now()]);
        $this->actingAs($a);
        $this->postJson(route('siswa.guard.init', $s), ['token' => 'aaa-1'])->assertOk()->assertJsonPath('violated', false)->assertJsonPath('count', 0);
        $this->postJson(route('siswa.guard.init', $s), ['token' => 'bbb-2'])->assertJsonPath('violated', true)->assertJsonPath('count', 1);
        $this->assertSame('refresh_halaman', DB::table('violations')->value('type'));
    }
    public function test_tab_lama_ditandai_stale_dan_tab_aktif_tidak(): void {
        [$e, , , , $a] = $this->world();
        $s = ExamSession::create(['exam_id' => $e->id, 'user_id' => $a->id, 'started_at' => now()]);
        $this->actingAs($a);
        $this->postJson(route('siswa.guard.init', $s), ['token' => 'tab-a']); $this->postJson(route('siswa.guard.init', $s), ['token' => 'tab-b']);
        $this->postJson(route('siswa.guard.beat', $s), ['token' => 'tab-a'])->assertJsonPath('stale', true);
        $this->postJson(route('siswa.guard.beat', $s), ['token' => 'tab-b'])->assertJsonPath('stale', false);
    }
    public function test_pelanggaran_tertunda_dikirim_ulang_dan_tiga_kali_mengakhiri_ujian(): void {
        [$e, , , , $a] = $this->world();
        $s = ExamSession::create(['exam_id' => $e->id, 'user_id' => $a->id, 'started_at' => now()->subMinutes(5)]);
        $this->actingAs($a);
        $at = now()->subMinutes(2)->toIso8601String();
        $r = $this->postJson(route('siswa.guard.flush', $s), ['events' => [['type' => 'pindah_tab', 'at' => $at], ['type' => 'keluar_fullscreen', 'at' => $at]]])->assertOk();
        $this->assertSame(2, $r->json('count')); $this->assertFalse($r->json('finished'));
        $r = $this->postJson(route('siswa.guard.flush', $s), ['events' => [['type' => 'frame_pause'], ['type' => 'pindah_tab'], ['type' => 'pindah_tab']]]);
        $this->assertTrue($r->json('finished')); $this->assertSame(3, DB::table('violations')->count()); // dipotong di batas 3
        $this->assertNotNull($s->fresh()->finished_at);
        // waktu kejadian dari perangkat dipakai bila masuk akal (2 menit lalu), bukan waktu kirim ulang
        $this->assertLessThanOrEqual(now()->subMinute()->toDateTimeString(), DB::table('violations')->orderBy('id')->first()->created_at);
    }
    public function test_siswa_lain_tidak_bisa_memakai_endpoint_guard(): void {
        [$e, , , , $a, $b] = $this->world();
        $s = ExamSession::create(['exam_id' => $e->id, 'user_id' => $a->id, 'started_at' => now()]);
        $this->actingAs($b)->postJson(route('siswa.guard.init', $s), ['token' => 'x'])->assertForbidden();
    }
    public function test_esai_terlalu_panjang_ditolak(): void {
        [$e, $q, , , $a] = $this->world();
        $s = ExamSession::create(['exam_id' => $e->id, 'user_id' => $a->id, 'started_at' => now()]);
        $this->actingAs($a)->postJson(route('siswa.answer', $s), ['question_id' => $q->id, 'text' => str_repeat('a', 10001)])->assertStatus(422);
    }
    public function test_buka_kembali_mengembalikan_sesi_dan_mereset_pelanggaran(): void {
        [$e, , $t, $t2, $a] = $this->world();
        $e->update(['end_at' => now()->subMinutes(30)]); // jadwal ujian sudah lewat
        $s = ExamSession::create(['exam_id' => $e->id, 'user_id' => $a->id, 'started_at' => now()->subMinutes(40), 'finished_at' => now()->subMinutes(35), 'score' => 10, 'page_token' => 'old']);
        foreach (range(1, 3) as $i) DB::table('violations')->insert(['exam_session_id' => $s->id, 'type' => 'pindah_tab', 'created_at' => now()]);
        $this->actingAs($t2)->post(route('guru.bukakembali', $s), ['minutes' => 15])->assertForbidden(); // guru lain
        $this->actingAs($t)->post(route('guru.bukakembali', $s), ['minutes' => 15])->assertSessionHas('status');
        $s = $s->fresh();
        $this->assertNull($s->finished_at); $this->assertNull($s->page_token); $this->assertSame(0, DB::table('violations')->count());
        $this->assertFalse($s->expired());
        $left = now()->diffInSeconds($s->deadline(), false);
        $this->assertGreaterThan(14 * 60, $left); $this->assertLessThanOrEqual(16 * 60, $left);
        // sesi yang sedang berlangsung tidak bisa "dibuka kembali"
        $this->actingAs($t)->post(route('guru.bukakembali', $s), ['minutes' => 15])->assertForbidden();
    }
    public function test_log_pelanggaran_guru_filter_export_dan_hak_akses(): void {
        [$e, , $t, $t2, $a, $b] = $this->world();
        $sa = ExamSession::create(['exam_id' => $e->id, 'user_id' => $a->id, 'started_at' => now()]);
        $sb = ExamSession::create(['exam_id' => $e->id, 'user_id' => $b->id, 'started_at' => now()]);
        DB::table('violations')->insert([['exam_session_id' => $sa->id, 'type' => 'pindah_tab', 'created_at' => now()], ['exam_session_id' => $sb->id, 'type' => 'keluar_fullscreen', 'created_at' => now()]]);
        $this->actingAs($t)->get(route('guru.pelanggaran', $e))->assertOk()->assertSee('Pindah tab')->assertSee('Keluar layar penuh')->assertSee('S111')->assertSee('S222');
        $this->actingAs($t)->get(route('guru.pelanggaran', [$e, 'jenis' => 'pindah_tab']))->assertOk()->assertSee('S111')->assertDontSee('S222');
        $this->actingAs($t)->get(route('guru.pelanggaran', [$e, 'q' => '222']))->assertOk()->assertSee('S222')->assertDontSee('S111');
        $csv = $this->actingAs($t)->get(route('guru.pelanggaran.export', $e))->assertOk()->streamedContent();
        $this->assertStringContainsString('S111', $csv); $this->assertStringContainsString('Pindah tab', $csv);
        $this->actingAs($t2)->get(route('guru.pelanggaran', $e))->assertForbidden();
        $this->actingAs($a)->get(route('guru.pelanggaran', $e))->assertForbidden();
        $this->actingAs($t)->get(route('guru.rekap', $e))->assertOk()->assertSee('Log pelanggaran');
    }
    public function test_unggah_gambar_saat_buat_soal_dan_siswa_hanya_lihat_dari_ujiannya(): void {
        [$e, , $t, , $a, $b] = $this->world();
        $this->actingAs($t)->post(route('guru.soal.simpan'), ['subject_id' => Subject::first()->id, 'type' => 'essay', 'body' => 'Lihat gambar', 'points' => 5, 'image' => $this->png()])->assertSessionHasNoErrors();
        $q = Question::where('body', 'Lihat gambar')->firstOrFail();
        $this->assertSame('image/png', $q->image_mime);
        $e->questions()->attach($q->id);
        $this->actingAs($t)->get(route('soal.gambar', $q))->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
        ExamSession::create(['exam_id' => $e->id, 'user_id' => $a->id, 'started_at' => now()]);
        $r = $this->actingAs($a)->get(route('soal.gambar', $q))->assertOk();
        $this->assertSame(base64_decode(self::PNG), $r->getContent());
        $this->actingAs($b)->get(route('soal.gambar', $q))->assertForbidden(); // tidak ikut ujian
        auth()->logout(); $this->app['auth']->forgetGuards();
        $this->get(route('soal.gambar', $q))->assertRedirect();
    }
    public function test_halaman_ujian_memuat_gambar_dan_fitur_baru(): void {
        [$e, $q, $t, , $a] = $this->world();
        $this->actingAs($t)->post(route('guru.soal.gambar', $q), ['image' => $this->png()])->assertSessionHasNoErrors();
        $s = ExamSession::create(['exam_id' => $e->id, 'user_id' => $a->id, 'started_at' => now()]);
        $this->actingAs($a)->get(route('siswa.show', $s))->assertOk()
            ->assertSee(trim(json_encode(route('soal.gambar', $q)), '"'), false)->assertSee('fs-gate', false)->assertSee('net-bar', false)->assertSee('siswa/sesi/' . $s->id . '/guard/init', false);
        $this->actingAs($t)->get(route('guru.soal'))->assertOk()->assertSee(route('soal.gambar', $q), false);
    }
    public function test_gambar_svg_atau_terlalu_besar_ditolak_dan_bisa_dihapus(): void {
        [, $q, $t] = $this->world();
        $svg = UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->actingAs($t)->post(route('guru.soal.gambar', $q), ['image' => $svg])->assertSessionHasErrors('image');
        $big = UploadedFile::fake()->createWithContent('b.png', base64_decode(self::PNG) . str_repeat('0', 1100 * 1024));
        $this->actingAs($t)->post(route('guru.soal.gambar', $q), ['image' => $big])->assertSessionHasErrors('image');
        $this->assertNull($q->fresh()->image_mime);
        $this->actingAs($t)->post(route('guru.soal.gambar', $q), ['image' => $this->png()])->assertSessionHasNoErrors();
        $this->assertNotNull($q->fresh()->image_mime);
        $this->actingAs($t)->delete(route('guru.soal.gambar.hapus', $q))->assertSessionHas('status');
        $this->assertNull($q->fresh()->image_mime); $this->assertSame(0, DB::table('question_images')->count());
        $this->actingAs($t)->get(route('soal.gambar', $q))->assertNotFound();
    }
    public function test_guru_lain_tidak_bisa_mengubah_gambar_soal(): void {
        [, $q, , $t2] = $this->world();
        $this->actingAs($t2)->post(route('guru.soal.gambar', $q), ['image' => $this->png()])->assertForbidden();
        $this->actingAs($t2)->delete(route('guru.soal.gambar.hapus', $q))->assertForbidden();
    }
}
