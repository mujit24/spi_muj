<?php

use App\Http\Controllers\RkatController;
use App\Http\Controllers\RkatLaporanController;
use App\Http\Controllers\RkatPkatController;
use App\Http\Controllers\RkatRealisasiController;
use Illuminate\Support\Facades\Route;

// RKAT SPI MUJ Group (Holding + AP): penyusunan, realisasi bulanan, laporan bulanan — views: resources/views/rkat/*
// Tab PKAT & Laporan: penugasan per tahun (PKAT 2026 dst.) beserta nomor & link laporannya.
// Filter bersama lewat query string: ?tahun=2027&entitas=GROUP|HOLDING|MUJI|ENM&bulan=1..12
Route::middleware('spi.role:SPI')->group(function () {
    Route::resource('rkat', RkatController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);
    Route::post('rkat-realisasi', [RkatRealisasiController::class, 'simpan'])->name('rkat.realisasi.simpan');
    Route::post('rkat-laporan', [RkatLaporanController::class, 'simpan'])->name('rkat.laporan.simpan');
});
Route::middleware('spi.role:SPI,PIMPINAN')->group(function () {
    Route::get('rkat', [RkatController::class, 'index'])->name('rkat.index');
    Route::get('rkat-realisasi', [RkatRealisasiController::class, 'index'])->name('rkat.realisasi');
    Route::get('rkat-laporan', [RkatLaporanController::class, 'show'])->name('rkat.laporan');
    Route::get('rkat-pkat', [RkatPkatController::class, 'index'])->name('rkat.pkat'); // PKAT/penugasan + nomor & link laporan per tahun
    Route::get('rkat-laporan/unduh/{format}', [RkatLaporanController::class, 'unduh'])->whereIn('format', ['pdf', 'xlsx'])->name('rkat.laporan.unduh');
    Route::get('rkat-dokumen/{format}', [RkatLaporanController::class, 'rencana'])->whereIn('format', ['pdf', 'xlsx'])->name('rkat.unduh');
});
