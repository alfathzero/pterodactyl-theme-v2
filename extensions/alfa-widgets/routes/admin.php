<?php

use AlfaWidgets\Http\Controllers\AdminController;
use Illuminate\Support\Facades\Route;

Route::get('/announcements', [AdminController::class, 'index'])->name('announcements.index');
Route::post('/announcements', [AdminController::class, 'store'])->name('announcements.store');
Route::patch('/announcements/{id}', [AdminController::class, 'update'])->name('announcements.update');
Route::delete('/announcements/{id}', [AdminController::class, 'destroy'])->name('announcements.destroy');
