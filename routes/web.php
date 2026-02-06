<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\GmailController;
use App\Http\Controllers\OutlookController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/gmail', [GmailController::class, 'connect'])->name('gmail.connect');
    Route::get('/gmail/redirect', [GmailController::class, 'redirect'])->name('gmail.redirect');
    Route::get('/gmail/callback', [GmailController::class, 'callback'])->name('gmail.callback');
    Route::get('/gmail/inbox', [GmailController::class, 'inbox'])->name('gmail.inbox');
    Route::get('/gmail/email/{id}', [GmailController::class, 'show'])->name('gmail.show');
    Route::get('/gmail/compose', [GmailController::class, 'compose'])->name('gmail.compose');
    Route::post('/gmail/send', [GmailController::class, 'send'])->name('gmail.send');
    Route::post('/gmail/disconnect', [GmailController::class, 'disconnect'])->name('gmail.disconnect');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/outlook', [OutlookController::class, 'connect'])->name('outlook.connect');
    Route::get('/outlook/redirect', [OutlookController::class, 'redirect'])->name('outlook.redirect');
    Route::get('/outlook/callback', [OutlookController::class, 'callback'])->name('outlook.callback');
    Route::get('/outlook/inbox', [OutlookController::class, 'inbox'])->name('outlook.inbox');
    Route::get('/outlook/email/{id}', [OutlookController::class, 'show'])->name('outlook.show');
    Route::get('/outlook/compose', [OutlookController::class, 'compose'])->name('outlook.compose');
    Route::post('/outlook/send', [OutlookController::class, 'send'])->name('outlook.send');
    Route::post('/outlook/disconnect', [OutlookController::class, 'disconnect'])->name('outlook.disconnect');
});

require __DIR__.'/auth.php';
