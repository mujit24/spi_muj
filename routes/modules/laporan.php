<?php

use App\Http\Controllers\LaporanController;
use Illuminate\Support\Facades\Route;

// Laporan hasil pengawasan (LHA/LHR/LHE/LP/LAP) dari Surat Tugas — views: resources/views/laporan/*
// Rute SPI (create/edit) didaftarkan lebih dulu agar "laporan/create" tidak tertangkap {laporan}.
Route::middleware('spi.role:SPI')->group(function () {
    Route::resource('laporan', LaporanController::class)->only(['create', 'store', 'edit', 'update', 'destroy'])->parameters(['laporan' => 'laporan']);
});
Route::middleware('spi.role:SPI,PIMPINAN')->group(function () {
    Route::resource('laporan', LaporanController::class)->only(['index', 'show'])->parameters(['laporan' => 'laporan']);
});
