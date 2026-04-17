<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\GeminiChatController;

Route::get('/', function () {
    return view('welcome');
});


Route::get('/chat', [GeminiChatController::class, 'index'])->name('chat');
Route::post('/chat/gemini', [GeminiChatController::class, 'chat']);