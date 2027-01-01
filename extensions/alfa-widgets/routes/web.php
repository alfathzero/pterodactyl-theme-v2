<?php
use AlfaWidgets\Http\Controllers\PushController;
use Illuminate\Support\Facades\Route;

Route::get('/push-sw.js', [PushController::class, 'serviceWorker'])->name('push.sw');
