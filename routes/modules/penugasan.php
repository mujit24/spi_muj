<?php

use App\Http\Controllers\PenugasanController;
use App\Http\Controllers\RkatPkatController;
use Illuminate\Support\Facades\Route;

// Input & detail penugasan — views: resources/views/penugasan/*
// Daftar PKAT kini menjadi tab "PKAT & Laporan" di RKAT MUJ Group (rkat.pkat); penugasan.index mengalihkan ke sana.
// Catatan: rute SPI (create/edit) didaftarkan lebih dulu agar "penugasan/create" tidak tertangkap {penugasan}.
Route::middleware('spi.role:SPI')->group(function () {
    Route::resource('penugasan', PenugasanController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);
    Route::patch('penugasan/{penugasan}/tahap', [PenugasanController::class, 'tahap'])->name('penugasan.tahap');
    // Temuan & rekomendasi: modul tindak_lanjut (routes/modules/tindak_lanjut.php)
});

Route::middleware('spi.role:SPI,PIMPINAN')->group(function () {
    Route::get('penugasan', [RkatPkatController::class, 'lama'])->name('penugasan.index');
    Route::resource('penugasan', PenugasanController::class)->only(['show']);
});
