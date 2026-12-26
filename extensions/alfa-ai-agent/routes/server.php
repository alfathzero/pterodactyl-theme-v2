<?php

use AlfaAiAgent\Http\Controllers\ConfigController;
use AlfaAiAgent\Http\Controllers\ConversationController;
use Illuminate\Support\Facades\Route;

Route::get('/config', [ConfigController::class, 'show'])->name('config.show');
Route::put('/config', [ConfigController::class, 'update'])->name('config.update');
Route::post('/config/test', [ConfigController::class, 'test'])->name('config.test');

Route::get('/conversations', [ConversationController::class, 'index'])->name('conversations.index');
Route::post('/conversations', [ConversationController::class, 'store'])->name('conversations.store');
Route::get('/conversations/{id}', [ConversationController::class, 'show'])->whereNumber('id')->name('conversations.show');
Route::patch('/conversations/{id}', [ConversationController::class, 'update'])->whereNumber('id')->name('conversations.update');
Route::delete('/conversations/{id}', [ConversationController::class, 'destroy'])->whereNumber('id')->name('conversations.destroy');
Route::post('/conversations/{id}/messages', [ConversationController::class, 'sendMessage'])->whereNumber('id')->name('conversations.messages');
