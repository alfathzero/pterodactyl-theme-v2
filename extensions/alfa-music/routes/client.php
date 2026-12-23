<?php

use AlfaMusic\Http\Controllers\MusicController;
use Illuminate\Support\Facades\Route;

Route::get('/tracks', [MusicController::class, 'index'])->name('tracks.index');
Route::post('/tracks', [MusicController::class, 'store'])->name('tracks.store');
Route::delete('/tracks/{id}', [MusicController::class, 'destroy'])->name('tracks.destroy');
