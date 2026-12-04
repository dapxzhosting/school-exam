<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SchoolController;
use App\Http\Middleware\Role;
Route::middleware(['auth', Role::class . ':teacher,admin'])->get('/guru/kelas', [SchoolController::class, 'index'])->name('guru.kelas');
