<?php

use AlfaMaintenance\Http\Controllers\AdminController;
use Illuminate\Support\Facades\Route;

Route::get('/state', [AdminController::class, 'state']);
Route::put('/settings', [AdminController::class, 'update']);
Route::post('/toggle', [AdminController::class, 'toggle']);
