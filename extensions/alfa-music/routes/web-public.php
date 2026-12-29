<?php

use AlfaMusic\Http\Controllers\MusicController;
use Illuminate\Support\Facades\Route;

Route::get('/login-track', [MusicController::class, 'loginTrack'])->name('login-track');
