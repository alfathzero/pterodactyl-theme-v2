<?php

use AlfaLeaderboard\Http\Controllers\LeaderboardController;
use Illuminate\Support\Facades\Route;

Route::get('/top', [LeaderboardController::class, 'top'])->name('top');
