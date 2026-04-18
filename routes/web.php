<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect('/chat') : view('welcome');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/chat', [\App\Http\Controllers\GeminiChatController::class, 'index'])->name('chat');
    Route::get('/chat/{conversation}', [\App\Http\Controllers\GeminiChatController::class, 'show'])->name('chat.show');
    Route::post('/chat/gemini', [\App\Http\Controllers\GeminiChatController::class, 'chat']);
    Route::get('/dashboard', function() { return redirect('/chat'); })->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::middleware([\App\Http\Middleware\IsAdmin::class])->group(function () {
        Route::get('/admin', [\App\Http\Controllers\AdminController::class, 'index'])->name('admin');
        Route::post('/admin/users', [\App\Http\Controllers\AdminController::class, 'store']);
    });
});

require __DIR__.'/auth.php';
