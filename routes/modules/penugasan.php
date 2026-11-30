<?php

use App\Http\Controllers\PenugasanController;
use Illuminate\Support\Facades\Route;

// PKAT 2026 & Input Penugasan — views: resources/views/penugasan/*
// Catatan: rute SPI (create/edit) didaftarkan lebih dulu agar "penugasan/create" tidak tertangkap {penugasan}.
Route::middleware('spi.role:SPI')->group(function () {
    Route::resource('penugasan', PenugasanController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);
    Route::patch('penugasan/{penugasan}/tahap', [PenugasanController::class, 'tahap'])->name('penugasan.tahap');
    // Temuan & rekomendasi: modul tindak_lanjut (routes/modules/tindak_lanjut.php)
});

Route::middleware('spi.role:SPI,PIMPINAN')->group(function () {
    Route::resource('penugasan', PenugasanController::class)->only(['index', 'show']);
});
