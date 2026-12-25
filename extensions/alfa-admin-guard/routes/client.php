<?php

use AlfaAdminGuard\Http\Controllers\StatusController;
use Illuminate\Support\Facades\Route;

Route::get('/status', StatusController::class)->name('status');
