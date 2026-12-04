<?php
namespace Database\Seeders;
use App\Models\{User, Subject, SchoolClass, Major, Question, Exam};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
// DATA DEMO: 4 jurusan x kelas X/XI/XII x 36 siswa = 432 siswa.
class SmkSeeder extends Seeder {
    public function run(): void {
        $pw = bcrypt('password'); // di-hash sekali saja supaya seeding cepat
        $now = now();
        foreach ([['admin@ujian.test', 'Admin', 'admin'], ['guru@ujian.test', 'Guru Demo', 'teacher']] as [$e, $n, $r]) {
            $u = User::firstOrNew(['email' => $e]);
            $attributes = ['name' => $n, 'role' => $r, 'email_verified_at' => $now];
            if (!$u->exists) {
                $attributes['password'] = $pw;
            }
            $u->forceFill($attributes)->save();
        }
        $subjects = collect(['Matematika', 'Bahasa Indonesia', 'Bahasa Inggris', 'Informatika'])->map(fn ($n) => Subject::firstOrCreate(['name' => $n]));

        $first = ['Ahmad','Budi','Citra','Dewi','Eka','Fajar','Gita','Hadi','Indah','Joko','Kartika','Lukman','Maya','Naufal','Olivia','Putra','Qori','Rina','Satria','Tiara','Umar','Vina','Wahyu','Yusuf','Zahra','Aldi','Bella','Dimas','Elsa','Farhan'];
        $last = ['Pratama','Saputra','Wijaya','Lestari','Hidayat','Nugroho','Kusuma','Ramadhan','Setiawan','Permata','Santoso','Wulandari','Firmansyah','Anggraini','Maulana','Putri','Rahman','Utami','Susanto','Kurniawan','Handayani','Syahputra','Fadilah','Hakim','Aprilia'];
        $pairs = [];
        foreach ($first as $f) foreach ($last as $l) $pairs[] = "$f $l";
        mt_srand(2026); shuffle($pairs); // 750 nama unik, urutan tetap

        $majors = [['RPL', 'Rekayasa Perangkat Lunak', 1], ['TKJ', 'Teknik Komputer dan Jaringan', 2], ['AKL', 'Akuntansi dan Keuangan Lembaga', 3], ['DKV', 'Desain Komunikasi Visual', 4]];
        $roman = [10 => 'X', 11 => 'XI', 12 => 'XII'];
        $tahunAjaran = 2026; $n = 0;
        foreach ($majors as [$kode, $nama, $no]) {
            $m = Major::firstOrCreate(['code' => $kode], ['name' => $nama]);
            foreach ($roman as $grade => $rom) {
                $angkatan = $tahunAjaran - ($grade - 10); // kelas XII = angkatan 2 tahun lalu
                $c = SchoolClass::firstOrCreate(['name' => "$rom $kode 1"], ['major_id' => $m->id, 'grade' => $grade]);
                $rows = [];
                for ($i = 1; $i <= 36; $i++) {
                    $nis = sprintf('%d%02d%03d', $angkatan, $no, $i); // angkatan + kode jurusan + urut
                    $rows[] = ['name' => $pairs[$n++], 'email' => "$nis@siswa.test", 'nis' => $nis, 'password' => $pw, 'role' => 'student',
                        'class_id' => $c->id, 'email_verified_at' => $now, 'created_at' => $now, 'updated_at' => $now];
                }
                DB::table('users')->insertOrIgnore($rows);
            }
        }
        if (!Exam::exists()) {
            $g = User::where('email', 'guru@ujian.test')->first();
            $q = Question::create(['user_id' => $g->id, 'subject_id' => $subjects->first()->id, 'type' => 'mcq', 'body' => 'Berapakah 7 x 8?', 'points' => 10]);
            foreach (['54' => 0, '56' => 1, '58' => 0, '64' => 0] as $l => $ok) $q->options()->create(['label' => (string) $l, 'is_correct' => (bool) $ok]);
            $x = Exam::create(['user_id' => $g->id, 'subject_id' => $q->subject_id, 'class_id' => null, 'title' => 'Ulangan Harian 1 (Semua Kelas)', 'duration' => 30, 'start_at' => now()->subHour(), 'end_at' => now()->addDays(7)]);
            $x->questions()->sync([$q->id]);
        }
    }
}
