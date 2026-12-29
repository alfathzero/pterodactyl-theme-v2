<?php

use AlfaMusic\Http\Controllers\AdminMusicController;
use AlfaMusic\Http\Controllers\MusicController;
use Illuminate\Support\Facades\Route;

Route::get('/login-track', [MusicController::class, 'loginTrack'])->name('login-track');
Route::get('/login-track/stream', [AdminMusicController::class, 'stream'])->name('login-track.stream');
