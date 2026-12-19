<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

// Placeholder sementara sebelum Anggota 2 mengerjakan CustomerController
Route::get('/', fn () => redirect()->route('login'))->name('home');

// Auth (sudah asli)
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Placeholder sementara untuk link sidebar di panel.blade.php
Route::prefix('owner')->name('owner.')->middleware(['auth', 'role:owner'])->group(function () {
    Route::get('/dashboard', fn () => 'Dashboard Owner (dalam pengerjaan)')->name('dashboard');
    Route::get('/materials', fn () => 'Stok Bahan')->name('materials.index');
    Route::get('/staff', fn () => 'Kelola Staff')->name('staff.index');
    Route::get('/services', fn () => 'Kelola Layanan')->name('services.index');
    Route::get('/reports', fn () => 'Laporan')->name('reports.index');
    Route::get('/stock-logs', fn () => 'Log Stok')->name('stock-logs.index');
});

Route::prefix('staff')->name('staff.')->middleware(['auth', 'role:staff'])->group(function () {
    Route::get('/dashboard', fn () => 'Dashboard Staff (dalam pengerjaan)')->name('dashboard');
    Route::get('/transactions', fn () => 'Transaksi')->name('transactions.index');
    Route::get('/materials', fn () => 'Stok Bahan')->name('materials.index');
    Route::get('/stock-logs', fn () => 'Log Stok')->name('stock-logs.index');
});