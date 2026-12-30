<?php

use AlfaMaintenance\Http\Controllers\MaintenanceController;
use Illuminate\Support\Facades\Route;

Route::get('/', [MaintenanceController::class, 'page']);
