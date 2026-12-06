<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{ExamGuardController as G, ExamMonitorController as M, QuestionImageController as QI, ViolationLogController as V};
use App\Http\Middleware\Role;
// Gambar soal: guru/admin (semua) dan siswa (hanya soal dari ujian yang ia ikuti, dicek di controller).
Route::middleware('auth')->get('soal/{question}/gambar', [QI::class, 'show'])->name('soal.gambar');
Route::middleware(['auth', Role::class . ':teacher,admin'])->prefix('guru')->name('guru.')->group(function () {
    Route::post('soal/{question}/gambar', [QI::class, 'store'])->name('soal.gambar');
    Route::delete('soal/{question}/gambar', [QI::class, 'destroy'])->name('soal.gambar.hapus');
    Route::get('ujian/{exam}/pelanggaran', [V::class, 'index'])->name('pelanggaran');
    Route::get('ujian/{exam}/pelanggaran/export', [V::class, 'export'])->name('pelanggaran.export');
    Route::post('sesi/{session}/buka-kembali', [V::class, 'reopen'])->name('bukakembali');
    Route::get('ujian/{exam}/pantau', [M::class, 'index'])->name('pantau');
    Route::get('ujian/{exam}/pantau/data', [M::class, 'data'])->name('pantau.data');
    Route::post('ujian/{exam}/tambah-waktu', [M::class, 'extend'])->name('tambahwaktu');
    Route::post('ujian/{exam}/pengumuman', [M::class, 'announce'])->name('pengumuman');
    Route::post('sesi/{session}/paksa-selesai', [M::class, 'forceFinish'])->name('paksaselesai');
});
Route::middleware(['auth', Role::class . ':student'])->prefix('siswa')->name('siswa.')->group(function () {
    Route::post('sesi/{session}/guard/init', [G::class, 'init'])->name('guard.init');
    Route::post('sesi/{session}/guard/beat', [G::class, 'beat'])->name('guard.beat');
    Route::post('sesi/{session}/guard/flush', [G::class, 'flush'])->name('guard.flush');
});
