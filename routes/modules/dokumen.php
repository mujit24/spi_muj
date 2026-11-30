<?php

use App\Http\Controllers\DokumenController;
use Illuminate\Support\Facades\Route;

// Unduhan dokumen per pemeriksaan + rekap PKAT — templates: resources/views/dokumen/*
Route::middleware('spi.role:SPI,PIMPINAN')->prefix('dokumen')->name('dokumen.')->group(function () {
    Route::get('penugasan/{penugasan}/surat-tugas.{format}', [DokumenController::class, 'suratTugas'])->whereIn('format', ['pdf', 'xlsx'])->name('st');
    Route::get('penugasan/{penugasan}/pka.{format}', [DokumenController::class, 'pka'])->whereIn('format', ['pdf', 'xlsx'])->name('pka');
    Route::get('penugasan/{penugasan}/kkp.xlsx', [DokumenController::class, 'kkp'])->name('kkp');
    Route::get('pkat.{format}', [DokumenController::class, 'pkat'])->whereIn('format', ['pdf', 'xlsx'])->name('pkat');
});
