<?php

use AlfaMusic\Http\Controllers\MusicController;
use Illuminate\Support\Facades\Route;

Route::get('/stream/{id}', [MusicController::class, 'stream'])->name('stream');
