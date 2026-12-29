<?php

use AlfaAiAgent\Http\Controllers\ConfigController;
use AlfaAiAgent\Http\Controllers\ConversationController;
use AlfaAiAgent\Http\Controllers\ModelController;
use Illuminate\Support\Facades\Route;

Route::get('/config', [ConfigController::class, 'show'])->name('config.show');
Route::put('/config', [ConfigController::class, 'update'])->name('config.update');
Route::post('/config/test', [ConfigController::class, 'test'])->name('config.test');

Route::get('/config/models', [ModelController::class, 'index'])->name('config.models.index');
Route::post('/config/models/import', [ModelController::class, 'import'])->name('config.models.import');
Route::post('/config/models/test', [ModelController::class, 'test'])->name('config.models.test');
Route::post('/config/models/disable-dead', [ModelController::class, 'disableDead'])->name('config.models.disable-dead');
Route::patch('/config/models/{id}', [ModelController::class, 'update'])->whereNumber('id')->name('config.models.update');
Route::delete('/config/models', [ModelController::class, 'destroy'])->name('config.models.destroy');

Route::get('/conversations', [ConversationController::class, 'index'])->name('conversations.index');
Route::post('/conversations', [ConversationController::class, 'store'])->name('conversations.store');
Route::get('/conversations/{id}', [ConversationController::class, 'show'])->whereNumber('id')->name('conversations.show');
Route::patch('/conversations/{id}', [ConversationController::class, 'update'])->whereNumber('id')->name('conversations.update');
Route::delete('/conversations/{id}', [ConversationController::class, 'destroy'])->whereNumber('id')->name('conversations.destroy');
Route::get('/conversations/{id}/progress', [ConversationController::class, 'progress'])->whereNumber('id')->name('conversations.progress');
Route::post('/conversations/{id}/cancel', [ConversationController::class, 'cancel'])->whereNumber('id')->name('conversations.cancel');
Route::post('/conversations/{id}/messages', [ConversationController::class, 'sendMessage'])->whereNumber('id')->name('conversations.messages');
