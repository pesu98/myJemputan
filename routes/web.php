<?php

use App\Http\Controllers\EventController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\ManagementController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/urus');
Route::get('/jemputan', [EventController::class, 'show'])->name('shared');
Route::post('/jemputan', [EventController::class, 'register'])->middleware('throttle:15,1')->name('shared.rsvp');
Route::post('/semak-pekerja', [EventController::class, 'lookup'])->middleware('throttle:20,1')->name('lookup');
Route::get('/kuota', [EventController::class, 'quotas'])->middleware('throttle:120,1')->name('quotas');
Route::get('/vip/{token}', [EventController::class, 'show'])->where('token', '[a-f0-9]{16}(?:[a-f0-9]{32})?')->name('vip');
Route::post('/vip/{token}', [EventController::class, 'register'])->where('token', '[a-f0-9]{16}(?:[a-f0-9]{32})?')->middleware('throttle:15,1');
Route::view('/daftar-hadir', 'checkin')->middleware('signed')->name('checkin');
Route::post('/daftar-hadir', [EventController::class, 'checkIn'])->middleware(['signed', 'throttle:60,1']);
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
    Route::post('/urus/vip/{id}', [ManagementController::class, 'updateVip'])->name('vip.update');
    Route::get('/urus/laporan.pdf', [ManagementController::class, 'report'])->name('report');
    Route::get('/urus/eksport', [ManagementController::class, 'export'])->name('export');
    Route::post('/urus/rsvp/{id}', [ManagementController::class, 'decide'])->name('decide');
});
