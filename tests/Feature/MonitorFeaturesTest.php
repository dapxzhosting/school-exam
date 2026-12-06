<?php
namespace Tests\Feature;
use App\Models\{Answer, Exam, ExamSession, Question, SchoolClass, Subject, User};
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
// Pantau langsung guru: status siswa, tambah waktu, pengumuman, paksa selesai, dan detak siswa.
class MonitorFeaturesTest extends TestCase {
    protected function setUp(): void {
        parent::setUp();
        if (!(config('database.default') === 'sqlite' && config('database.connections.sqlite.database') === ':memory:')) $this->markTestSkipped('Hanya jalan di SQLite :memory:.');
        $this->artisan('migrate');
    }
    private function world(): array {
        $sub = Subject::create(['name' => 'Mat']); $c = SchoolClass::create(['name' => 'X A']); $c2 = SchoolClass::create(['name' => 'X B']);
        $t = User::forceCreate(['name' => 'Guru', 'email' => 'g@t.test', 'password' => bcrypt('x'), 'role' => 'teacher']);
        $t2 = User::forceCreate(['name' => 'Guru2', 'email' => 'g2@t.test', 'password' => bcrypt('x'), 'role' => 'teacher']);
        $st = fn ($n, $cl = null) => User::forceCreate(['name' => "Siswa $n", 'email' => "$n@s.test", 'nis' => $n, 'password' => bcrypt('x'), 'role' => 'student', 'class_id' => ($cl ?? $c)->id]);
        $ids = [];
        foreach (range(1, 3) as $n) { $q = Question::create(['user_id' => $t->id, 'subject_id' => $sub->id, 'type' => 'mcq', 'body' => "Soal $n", 'points' => 10]); $q->options()->create(['label' => 'a', 'is_correct' => true]); $q->options()->create(['label' => 'b', 'is_correct' => false]); $ids[] = $q->id; }
        $e = Exam::create(['user_id' => $t->id, 'subject_id' => $sub->id, 'class_id' => $c->id, 'title' => 'Ujian', 'duration' => 30, 'start_at' => now()->subHour(), 'end_at' => now()->addHour(), 'shuffle' => false]);
        $e->questions()->sync($ids);
        return [$e, $t, $t2, [$st('101'), $st('102'), $st('103'), $st('104'), $st('999', $c2)], $ids];
    }
    private function sess(Exam $e, User $u, array $extra = []): ExamSession { return ExamSession::create(['exam_id' => $e->id, 'user_id' => $u->id, 'started_at' => now()->subMinutes(5)] + $extra); }
    private function ans(ExamSession $s, int $qid, bool $correct = true): void { $q = Question::find($qid); Answer::create(['exam_session_id' => $s->id, 'question_id' => $qid, 'option_id' => $q->options()->where('is_correct', $correct)->first()->id]); }

    public function test_halaman_pantau_hanya_untuk_pemilik_ujian(): void {
        [$e, $t, $t2, [$a]] = $this->world();
        $this->actingAs($t)->get(route('guru.pantau', $e))->assertOk()->assertSee('Pantau langsung')->assertSee(route('guru.pantau.data', $e), false);
        $this->actingAs($t2)->get(route('guru.pantau', $e))->assertForbidden();
        $this->actingAs($t2)->getJson(route('guru.pantau.data', $e))->assertForbidden();
        $this->actingAs($a)->get(route('guru.pantau', $e))->assertForbidden();
        $this->actingAs($t)->get(route('guru.rekap', $e))->assertOk()->assertSee(route('guru.pantau', $e), false);
        $this->actingAs($t)->get(route('guru.ujian'))->assertOk()->assertSee(route('guru.pantau', $e), false);
    }
    public function test_data_pantau_status_progres_pelanggaran_dan_koneksi(): void {
        [$e, $t, , [$a, $b, $c, $d, $other], $q] = $this->world();
        $sb = $this->sess($e, $b, ['last_seen_at' => now()->subSeconds(5)]);       // mengerjakan, online
        $this->ans($sb, $q[0]); $this->ans($sb, $q[1]);
        DB::table('violations')->insert([['exam_session_id' => $sb->id, 'type' => 'pindah_tab', 'created_at' => now()], ['exam_session_id' => $sb->id, 'type' => 'pindah_tab', 'created_at' => now()]]);
        $sc = $this->sess($e, $c, ['last_seen_at' => now()->subMinutes(5)]);       // mengerjakan, offline
        $sd = $this->sess($e, $d, ['finished_at' => now(), 'score' => 20]);        // selesai
        $this->sess($e, $other, ['last_seen_at' => now()]);                         // kelas lain tapi punya sesi -> tetap tampil
        $r = $this->actingAs($t)->getJson(route('guru.pantau.data', $e))->assertOk();
        $rows = collect($r->json('rows'))->keyBy('nis');
        $this->assertSame(['101', '102', '103', '104', '999'], $rows->keys()->map(fn ($k) => (string) $k)->sort()->values()->all());
        $this->assertSame('belum', $rows['101']['status']); $this->assertNull($rows['101']['session_id']);
        $this->assertSame('berlangsung', $rows['102']['status']); $this->assertSame(2, $rows['102']['answered']); $this->assertSame(3, $rows['102']['total']);
        $this->assertSame(2, $rows['102']['violations']); $this->assertTrue($rows['102']['online']); $this->assertGreaterThan(20 * 60, $rows['102']['left']);
        $this->assertFalse($rows['103']['online']);
        $this->assertSame('selesai', $rows['104']['status']); $this->assertSame(20, $rows['104']['score']); $this->assertNull($rows['104']['left']);
        $this->assertSame(['belum' => 1, 'berlangsung' => 3, 'selesai' => 1, 'melanggar' => 1, 'offline' => 1], $r->json('summary'));
        $this->assertSame('berlangsung', $r->json('rows.0.status'));               // yang sedang mengerjakan di urutan atas
    }
    public function test_tambah_waktu_semua_atau_satu_siswa(): void {
        [$e, $t, $t2, [$a, $b, $c]] = $this->world();
        $sa = $this->sess($e, $a); $sb = $this->sess($e, $b); $sc = $this->sess($e, $c, ['finished_at' => now()]);
        $before = $sa->fresh()->deadline();
        $this->actingAs($t)->post(route('guru.tambahwaktu', $e), ['minutes' => 10])->assertSessionHas('status');
        $this->assertSame(10, (int) $sa->fresh()->extra_minutes); $this->assertSame(10, (int) $sb->fresh()->extra_minutes); $this->assertSame(0, (int) $sc->fresh()->extra_minutes);
        $this->assertSame(10, (int) round($before->diffInMinutes($sa->fresh()->deadline())));
        $this->actingAs($t)->post(route('guru.tambahwaktu', $e), ['minutes' => 5, 'session_id' => $sb->id]);
        $this->assertSame(10, (int) $sa->fresh()->extra_minutes); $this->assertSame(15, (int) $sb->fresh()->extra_minutes);
        $this->actingAs($t)->post(route('guru.tambahwaktu', $e), ['minutes' => 0])->assertSessionHasErrors('minutes');
        $this->actingAs($t)->post(route('guru.tambahwaktu', $e), ['minutes' => 500])->assertSessionHasErrors('minutes');
        $this->actingAs($t2)->post(route('guru.tambahwaktu', $e), ['minutes' => 5])->assertForbidden();
        $this->assertSame(10, (int) $sa->fresh()->extra_minutes);
    }
    public function test_pengumuman_tersimpan_dan_diterima_siswa_lewat_detak(): void {
        [$e, $t, $t2, [$a, $b]] = $this->world();
        $sa = $this->sess($e, $a);                                                   // mulai 5 menit lalu
        DB::table('exam_announcements')->insert(['exam_id' => $e->id, 'user_id' => $t->id, 'body' => 'Pengumuman lama', 'created_at' => now()->subMinutes(30), 'updated_at' => now()->subMinutes(30)]);
        $this->actingAs($t)->post(route('guru.pengumuman', $e), ['body' => '  Soal 3 diperbaiki.  '])->assertSessionHas('status');
        $this->actingAs($t)->post(route('guru.pengumuman', $e), ['body' => ''])->assertSessionHasErrors('body');
        $this->actingAs($t)->post(route('guru.pengumuman', $e), ['body' => str_repeat('x', 301)])->assertSessionHasErrors('body');
        $this->actingAs($t2)->post(route('guru.pengumuman', $e), ['body' => 'hai'])->assertForbidden();
        $this->assertSame(2, DB::table('exam_announcements')->count());
        $this->actingAs($a);
        $r = $this->postJson(route('siswa.guard.beat', $sa), ['token' => 't1', 'since' => 0])->assertOk();
        $this->assertSame(['Soal 3 diperbaiki.'], collect($r->json('announcements'))->pluck('body')->all());   // yang lama (sebelum siswa mulai) tidak ikut
        $id = $r->json('announcements.0.id');
        $this->assertSame([], $this->postJson(route('siswa.guard.beat', $sa), ['token' => 't1', 'since' => $id])->json('announcements'));   // sudah dilihat
        $this->actingAs($b)->postJson(route('siswa.guard.beat', $sa), ['token' => 'x'])->assertForbidden();
    }
    public function test_detak_mencatat_last_seen_dan_mengirim_sisa_waktu_yang_ikut_bertambah(): void {
        [$e, $t, , [$a]] = $this->world();
        $sa = $this->sess($e, $a);
        $this->actingAs($a)->postJson(route('siswa.guard.init', $sa), ['token' => 'tt']);
        $this->assertNotNull($sa->fresh()->last_seen_at);
        $sa->update(['last_seen_at' => null]);
        $l1 = $this->postJson(route('siswa.guard.beat', $sa), ['token' => 'tt'])->assertJsonPath('stale', false)->json('left');
        $this->assertNotNull($sa->fresh()->last_seen_at);
        $this->assertGreaterThan(24 * 60, $l1); $this->assertLessThanOrEqual(25 * 60, $l1);
        $this->actingAs($t)->post(route('guru.tambahwaktu', $e), ['minutes' => 10]);
        $l2 = $this->actingAs($a)->postJson(route('siswa.guard.beat', $sa), ['token' => 'tt'])->json('left');
        $this->assertGreaterThan($l1 + 9 * 60, $l2);
    }
    public function test_paksa_selesai_menilai_jawaban_dan_menutup_sesi(): void {
        [$e, $t, $t2, [$a], $q] = $this->world();
        $sa = $this->sess($e, $a); $this->ans($sa, $q[0], true); $this->ans($sa, $q[1], false);
        $this->actingAs($t2)->post(route('guru.paksaselesai', $sa))->assertForbidden();
        $this->actingAs($t)->post(route('guru.paksaselesai', $sa))->assertSessionHas('status');
        $sa = $sa->fresh(); $this->assertNotNull($sa->finished_at); $this->assertSame(10, (int) $sa->score);
        $this->actingAs($t)->post(route('guru.paksaselesai', $sa))->assertSessionHas('error');
        $this->actingAs($a)->postJson(route('siswa.guard.beat', $sa), ['token' => 'z'])->assertJsonPath('finished', true);   // siswa diarahkan keluar dari ujian
    }
    public function test_halaman_ujian_siswa_punya_banner_pengumuman(): void {
        [$e, , , [$a]] = $this->world();
        $sa = $this->sess($e, $a);
        $this->actingAs($a)->get(route('siswa.show', $sa))->assertOk()->assertSee('id="ann"', false)->assertSee('Pengumuman dari guru');
    }
}
