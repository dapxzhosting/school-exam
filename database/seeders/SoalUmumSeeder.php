<?php
namespace Database\Seeders;
use App\Models\{Exam, Question, Subject, User};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

// 40 soal pilihan ganda (10 per mapel: Matematika, Bahasa Indonesia, Bahasa Inggris, Informatika)
// + 1 ujian "Ujian Umum SMK" yang terbuka untuk SEMUA kelas. Aman dijalankan ulang (tidak menggandakan).
// Jalankan:  php artisan db:seed --class=SoalUmumSeeder
class SoalUmumSeeder extends Seeder {
    public function run(): void {
        $title = 'Ujian Umum SMK (40 Soal)';
        if (Exam::where('title', $title)->exists()) { $this->command?->warn('Ujian ini sudah ada, dilewati.'); return; }
        $guru = User::whereIn('role', ['teacher', 'admin'])->orderByRaw("role = 'teacher' desc")->first();
        if (!$guru) { $this->command?->error('Belum ada akun guru/admin. Jalankan dulu: php artisan db:seed --class=SmkSeeder'); return; }

        // Format tiap soal: [mapel, teks soal, [opsi A-D], indeks jawaban benar (0 = A)]
        $bank = json_decode(<<<'JSON'
[
[
"Matematika",
"Hasil dari 15 × 12 adalah ...",
[
"160",
"170",
"180",
"190"
],
2
],
[
"Matematika",
"Jika 3x + 5 = 20, maka nilai x adalah ...",
[
"5",
"4",
"3",
"6"
],
0
],
[
"Matematika",
"Luas persegi panjang dengan panjang 12 cm dan lebar 8 cm adalah ... cm²",
[
"80",
"96",
"120",
"40"
],
1
],
[
"Matematika",
"Keliling lingkaran dengan jari-jari 7 cm (π = 22/7) adalah ... cm",
[
"22",
"44",
"88",
"154"
],
1
],
[
"Matematika",
"25% dari 480 adalah ...",
[
"110",
"100",
"130",
"120"
],
3
],
[
"Matematika",
"Hasil dari 2³ + 3² adalah ...",
[
"13",
"15",
"17",
"19"
],
2
],
[
"Matematika",
"Rata-rata dari nilai 70, 80, 90, 60, dan 100 adalah ...",
[
"80",
"70",
"85",
"75"
],
0
],
[
"Matematika",
"Akar kuadrat dari 144 adalah ...",
[
"14",
"12",
"11",
"10"
],
1
],
[
"Matematika",
"Sebuah mobil menempuh jarak 180 km dalam waktu 3 jam. Kecepatan rata-rata mobil tersebut adalah ... km/jam",
[
"50",
"70",
"90",
"60"
],
3
],
[
"Matematika",
"Hasil dari 5 + 3 × 4 adalah ...",
[
"17",
"32",
"12",
"22"
],
0
],
[
"Bahasa Indonesia",
"Kalimat yang penggunaan huruf kapitalnya benar adalah ...",
[
"Kami berlibur ke Yogyakarta pada bulan Desember.",
"saya membeli buku di toko buku.",
"Ibu membeli Sayur di pasar.",
"Adik bermain di Taman bersama teman."
],
0
],
[
"Bahasa Indonesia",
"Sinonim dari kata \"cermat\" adalah ...",
[
"ceroboh",
"teliti",
"lambat",
"malas"
],
1
],
[
"Bahasa Indonesia",
"Antonim dari kata \"rajin\" adalah ...",
[
"tekun",
"giat",
"malas",
"ulet"
],
2
],
[
"Bahasa Indonesia",
"Kalimat efektif adalah kalimat yang ...",
[
"panjang dan berbelit-belit",
"memakai banyak kata asing",
"tidak memiliki subjek",
"singkat, jelas, dan mudah dipahami"
],
3
],
[
"Bahasa Indonesia",
"Kata \"menulis\" terbentuk dari imbuhan me- dan kata dasar ...",
[
"ulis",
"nulis",
"tulis",
"menulis"
],
2
],
[
"Bahasa Indonesia",
"Gagasan pokok sebuah paragraf biasanya terdapat dalam ...",
[
"kalimat penjelas",
"kalimat utama",
"judul saja",
"kalimat penutup selalu"
],
1
],
[
"Bahasa Indonesia",
"Surat lamaran pekerjaan termasuk jenis surat ...",
[
"resmi",
"pribadi",
"persahabatan",
"kenangan"
],
0
],
[
"Bahasa Indonesia",
"Penulisan kata baku yang benar adalah ...",
[
"apotik",
"apoteck",
"appotek",
"apotek"
],
3
],
[
"Bahasa Indonesia",
"Teks yang bertujuan membujuk pembaca agar melakukan sesuatu disebut teks ...",
[
"deskripsi",
"narasi",
"persuasi",
"prosedur"
],
2
],
[
"Bahasa Indonesia",
"Kalimat tanya yang tepat adalah ...",
[
"Siapa yang menulis laporan ini?",
"Dia menulis laporan ini.",
"Tolong tulis laporan ini.",
"Laporan ini sudah selesai ditulis."
],
0
],
[
"Bahasa Inggris",
"She ... to school every day.",
[
"go",
"goes",
"going",
"gone"
],
1
],
[
"Bahasa Inggris",
"The past tense of \"write\" is ...",
[
"writed",
"written",
"wrote",
"writes"
],
2
],
[
"Bahasa Inggris",
"I am interested ... learning programming.",
[
"in",
"on",
"at",
"with"
],
0
],
[
"Bahasa Inggris",
"The opposite of \"difficult\" is ...",
[
"hard",
"tough",
"complex",
"easy"
],
3
],
[
"Bahasa Inggris",
"They ... football when it started to rain.",
[
"are playing",
"were playing",
"have played",
"will play"
],
1
],
[
"Bahasa Inggris",
"My brother is ... than me.",
[
"tall",
"tallest",
"taller",
"more tall"
],
2
],
[
"Bahasa Inggris",
"Which sentence is correct?",
[
"He doesn't like coffee.",
"He don't like coffee.",
"He doesn't likes coffee.",
"He not like coffee."
],
0
],
[
"Bahasa Inggris",
"Look at those dark clouds! It ... rain.",
[
"rained",
"is going to",
"has rained",
"was raining"
],
1
],
[
"Bahasa Inggris",
"Please ... the door; it's cold.",
[
"closes",
"closing",
"closed",
"close"
],
3
],
[
"Bahasa Inggris",
"The meaning of \"deadline\" is ...",
[
"batas waktu penyelesaian",
"kegiatan rutin",
"jadwal liburan",
"hasil akhir"
],
0
],
[
"Informatika",
"Komponen komputer yang berfungsi sebagai otak pemroses data adalah ...",
[
"RAM",
"Monitor",
"CPU (Processor)",
"Keyboard"
],
2
],
[
"Informatika",
"Kepanjangan dari URL adalah ...",
[
"Universal Resource Link",
"Uniform Resource Locator",
"United Resource Locator",
"Unique Reference Locator"
],
1
],
[
"Informatika",
"Perangkat lunak yang digunakan untuk menjelajah internet disebut ...",
[
"compiler",
"driver",
"router",
"browser"
],
3
],
[
"Informatika",
"Satu byte sama dengan ... bit.",
[
"8",
"4",
"16",
"10"
],
0
],
[
"Informatika",
"Protokol yang digunakan untuk membuka halaman web secara aman (terenkripsi) adalah ...",
[
"FTP",
"SMTP",
"HTTPS",
"DHCP"
],
2
],
[
"Informatika",
"Bahasa markup yang digunakan untuk membuat struktur halaman web adalah ...",
[
"SQL",
"HTML",
"Python",
"C#"
],
1
],
[
"Informatika",
"Perangkat jaringan yang meneruskan data ke tujuan tertentu berdasarkan alamat MAC adalah ...",
[
"Hub",
"Repeater",
"Modem",
"Switch"
],
3
],
[
"Informatika",
"Berikut yang merupakan contoh sistem operasi adalah ...",
[
"Photoshop",
"Chrome",
"Linux",
"Excel"
],
2
],
[
"Informatika",
"Perintah SQL untuk menampilkan data dari sebuah tabel adalah ...",
[
"SELECT",
"INSERT",
"UPDATE",
"DELETE"
],
0
],
[
"Informatika",
"Password yang paling aman adalah ...",
[
"tanggal lahir sendiri",
"123456",
"kombinasi huruf besar-kecil, angka, dan simbol yang panjang",
"nama sendiri"
],
2
]
]
JSON, true);

        DB::transaction(function () use ($bank, $guru, $title) {
            $subjects = []; $ids = [];
            foreach ($bank as [$mapel, $body, $opsi, $benar]) {
                $s = $subjects[$mapel] ??= Subject::firstOrCreate(['name' => $mapel]);
                $q = Question::create(['user_id' => $guru->id, 'subject_id' => $s->id, 'type' => 'mcq', 'body' => $body, 'points' => 1]);
                foreach ($opsi as $i => $label) $q->options()->create(['label' => $label, 'is_correct' => $i === $benar]);
                $ids[] = $q->id;
            }
            $umum = Subject::firstOrCreate(['name' => 'Umum']);
            $exam = Exam::create([
                'user_id' => $guru->id, 'subject_id' => $umum->id, 'class_id' => null, // null = semua kelas
                'title' => $title, 'duration' => 90, 'start_at' => now()->subMinutes(5), 'end_at' => now()->addDays(7),
                'token' => null, 'shuffle' => true,
            ]);
            $exam->questions()->sync($ids);
        });
        $this->command?->info('Selesai: 40 soal dibuat + ujian "' . $title . '" untuk semua kelas (90 menit, dibuka 7 hari).');
    }
}