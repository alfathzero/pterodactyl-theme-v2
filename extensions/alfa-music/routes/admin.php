<?php

use AlfaMusic\Http\Controllers\AdminMusicController;
use Illuminate\Support\Facades\Route;

Route::get('/login-track', [AdminMusicController::class, 'index'])->name('login-track.index');
Route::post('/login-track', [AdminMusicController::class, 'store'])->name('login-track.store');
Route::delete('/login-track', [AdminMusicController::class, 'destroy'])->name('login-track.destroy');
