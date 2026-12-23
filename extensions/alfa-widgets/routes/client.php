<?php

use AlfaWidgets\Http\Controllers\WidgetsController;
use AlfaWidgets\Http\Controllers\VpsController;
use Illuminate\Support\Facades\Route;

Route::get('/overview', [WidgetsController::class, 'overview'])->name('overview');
Route::get('/vps', VpsController::class)->name('vps');
Route::post('/visit', [WidgetsController::class, 'visit'])->name('visit');
Route::get('/announcements', [WidgetsController::class, 'announcements'])->name('announcements');
