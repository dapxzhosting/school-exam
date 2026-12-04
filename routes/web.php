<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

require __DIR__.'/exam.php';
require __DIR__.'/school.php';
require __DIR__.'/guard.php';
require __DIR__.'/portal.php';