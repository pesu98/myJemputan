<?php

use App\Http\Controllers\InvitationController;
use App\Http\Controllers\ManagementController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/urus');
Route::get('/jemputan/{token}', [InvitationController::class, 'show'])->name('invitation');
Route::post('/jemputan/{token}', [InvitationController::class, 'register'])->middleware('throttle:8,1')->name('rsvp');
Route::middleware(['signed', 'throttle:20,1'])->group(function () {
    Route::get('/sahkan/{id}', [InvitationController::class, 'confirmation'])->name('verify');
    Route::post('/sahkan/{id}', [InvitationController::class, 'verify']);
});

Route::view('/log-masuk', 'login')->middleware('guest')->name('login');
Route::post('/log-masuk', [ManagementController::class, 'login'])->middleware(['guest', 'throttle:6,1']);
Route::middleware('auth')->group(function () {
    Route::post('/log-keluar', [ManagementController::class, 'logout'])->name('logout');
    Route::get('/urus', [ManagementController::class, 'dashboard'])->name('dashboard');
    Route::get('/urus/eksport', [ManagementController::class, 'export'])->name('export');
    Route::post('/urus/rsvp/{id}', [ManagementController::class, 'decide'])->name('decide');
});
