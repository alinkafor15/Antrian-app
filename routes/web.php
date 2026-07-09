<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AntrianController;

// Halaman Monitor Publik
Route::get('/monitor', [AntrianController::class, 'monitor']);

// Halaman Dashboard Staf (Contoh akses: /dashboard/a, /dashboard/b)
Route::get('/dashboard/{bagian}', [AntrianController::class, 'dashboard']);

// --- API Endpoints untuk AJAX --- //

// Monitor mengambil data realtime
Route::get('/api/monitor-data', [AntrianController::class, 'getMonitorData']);

// Aksi dari Dashboard Staf
Route::post('/api/panggil/{bagian}', [AntrianController::class, 'panggilSelanjutnya']);
Route::post('/api/lewati/{id}', [AntrianController::class, 'lewatiAntrian']);
Route::post('/api/panggil-ulang/{id}', [AntrianController::class, 'panggilUlang']);
Route::post('/api/tambah/{bagian}', [AntrianController::class, 'tambahAntrian']);