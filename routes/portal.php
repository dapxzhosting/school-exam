<?php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PortalLoginController as P;
use App\Http\Controllers\ExamExtraController as X;
use App\Http\Controllers\QuestionController as Q;
use App\Http\Controllers\ExamBuilderController as B;
use App\Http\Controllers\ManageController as M;
use App\Http\Middleware\Role;
// Harus di-require PALING AKHIR di routes/web.php supaya "/" menggantikan halaman welcome bawaan.
Route::get('/', [P::class, 'siswaForm'])->name('portal.siswa');
Route::post('/masuk', [P::class, 'siswa'])->middleware('throttle:10,1')->name('portal.siswa.login');
Route::get('/guru', [P::class, 'guruForm'])->name('portal.guru');
Route::post('/guru/masuk', [P::class, 'guru'])->middleware('throttle:10,1')->name('portal.guru.login');
Route::get('/login', fn () => redirect()->route(str_contains((string) session('url.intended'), '/guru') ? 'portal.guru' : 'portal.siswa'))->name('login');
Route::post('/logout', function (Request $r) {
    Auth::logout(); $r->session()->invalidate(); $r->session()->regenerateToken();
    return redirect('/');
})->middleware('auth')->name('logout');

Route::middleware(['auth', Role::class . ':teacher,admin'])->prefix('guru')->name('guru.')->group(function () {
    Route::get('ujian/{exam}/rekap', [X::class, 'rekap'])->name('rekap');
    Route::get('ujian/{exam}/export', [X::class, 'export'])->name('export');
    Route::get('sesi/{session}/koreksi', [X::class, 'grade'])->name('koreksi');
    Route::post('sesi/{session}/koreksi', [X::class, 'saveGrade'])->name('koreksi.save');
    Route::post('soal/simpan', [Q::class, 'store'])->name('soal.simpan');
    Route::delete('soal/{question}', [Q::class, 'destroy'])->name('soal.hapus');
    Route::post('ujian/simpan', [B::class, 'store'])->name('ujian.simpan');
    // v0.7
    Route::get('ujian/{exam}/analisis', [M::class, 'analysis'])->name('analisis');
    Route::post('sesi/{session}/tambah-waktu', [M::class, 'addTime'])->name('tambahwaktu');
    Route::post('sesi/{session}/reset', [M::class, 'reset'])->name('reset');
    Route::get('data', [M::class, 'data'])->name('data');
    Route::post('data/mapel', [M::class, 'storeSubject'])->name('data.mapel');
    Route::post('data/kelas', [M::class, 'storeClass'])->name('data.kelas');
    Route::post('data/siswa', [M::class, 'storeStudent'])->name('data.siswa');
    Route::post('data/import', [M::class, 'importStudents'])->name('data.import');
    Route::post('ujian/{exam}/ubah', [M::class, 'examUpdate'])->name('ujian.ubah');
    Route::post('ujian/{exam}/tutup', [M::class, 'examClose'])->name('ujian.tutup');
    Route::delete('ujian/{exam}', [M::class, 'examDestroy'])->name('ujian.hapus');
});
Route::middleware(['auth', Role::class . ':student'])->group(function () {
    Route::post('siswa/sesi/{session}/pelanggaran', [X::class, 'violation'])->name('siswa.pelanggaran');
    Route::get('siswa/riwayat', [M::class, 'history'])->name('siswa.riwayat');
    Route::get('siswa/sesi/{session}/waktu', [X::class, 'time'])->name('siswa.waktu');
});
