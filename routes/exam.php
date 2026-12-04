<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{TeacherController as T, StudentExamController as S};
use App\Http\Middleware\Role;
Route::middleware('auth')->group(function () {
    Route::get('/mulai', fn () => redirect(auth()->user()->role === 'student' ? route('siswa.index') : route('guru.ujian')));
    Route::middleware(Role::class . ':teacher,admin')->prefix('guru')->name('guru.')->group(function () {
        Route::get('soal', [T::class, 'questions'])->name('soal');
        Route::post('soal', [T::class, 'storeQuestion'])->name('soal.store');
        Route::get('ujian', [T::class, 'exams'])->name('ujian');
        Route::post('ujian', [T::class, 'storeExam'])->name('ujian.store');
        Route::get('ujian/{exam}/hasil', [T::class, 'results'])->name('hasil');
    });
    Route::middleware(Role::class . ':student')->prefix('siswa')->name('siswa.')->group(function () {
        Route::get('ujian', [S::class, 'index'])->name('index');
        Route::post('ujian/{exam}/mulai', [S::class, 'start'])->name('start');
        Route::get('sesi/{session}', [S::class, 'show'])->name('show');
        Route::post('sesi/{session}/jawab', [S::class, 'answer'])->name('answer');
        Route::post('sesi/{session}/selesai', [S::class, 'finish'])->name('finish');
    });
});
