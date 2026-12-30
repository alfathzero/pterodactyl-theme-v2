<?php

use AlfaMaintenance\Http\Controllers\LoginController;
use AlfaMaintenance\Http\Controllers\MaintenanceController;
use Illuminate\Support\Facades\Route;

Route::get('/maintenance', [MaintenanceController::class, 'page']);
Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:6,1');
