<?php

use AlfaChat\Http\Controllers\ChatController;
use Illuminate\Support\Facades\Route;

Route::get('/messages', [ChatController::class, 'index'])->name('messages.index');
Route::post('/messages', [ChatController::class, 'store'])->name('messages.store');
Route::delete('/messages/{id}', [ChatController::class, 'destroy'])->name('messages.destroy');
Route::post('/messages/{id}/reactions', [ChatController::class, 'react'])->name('messages.react');
Route::post('/mutes', [ChatController::class, 'mute'])->name('mutes.store');
Route::delete('/mutes/{userId}', [ChatController::class, 'unmute'])->name('mutes.destroy');
