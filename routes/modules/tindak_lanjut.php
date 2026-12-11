<?php

use App\Http\Controllers\TindakLanjutController;
use App\Http\Controllers\TindakLanjutExcelController;
use App\Http\Controllers\TindakLanjutProsesController;
use Illuminate\Support\Facades\Route;

// Tindak Lanjut SPI (format Google Sheets) — views: resources/views/tindak_lanjut/*
// Rute statis (create, export, import) didaftarkan sebelum {rekomendasi}.
Route::prefix('tindak-lanjut')->name('tindak-lanjut.')->group(function () {
    Route::get('/', [TindakLanjutController::class, 'index'])->name('index');
    Route::get('export', [TindakLanjutExcelController::class, 'export'])->name('export');

    Route::middleware('spi.role:SPI')->group(function () {
        Route::get('create', [TindakLanjutController::class, 'create'])->name('create');
        Route::post('/', [TindakLanjutController::class, 'store'])->name('store');
        Route::post('import', [TindakLanjutExcelController::class, 'import'])->name('import');
        Route::get('{rekomendasi}/edit', [TindakLanjutController::class, 'edit'])->name('edit');
        Route::put('{rekomendasi}', [TindakLanjutController::class, 'update'])->name('update');
        Route::delete('{rekomendasi}', [TindakLanjutController::class, 'destroy'])->name('destroy');
        Route::post('{rekomendasi}/verifikasi', [TindakLanjutProsesController::class, 'verifikasi'])->name('verifikasi');
    });

    Route::get('{rekomendasi}', [TindakLanjutController::class, 'show'])->name('show');
    Route::post('{rekomendasi}/approval', [TindakLanjutProsesController::class, 'approval'])->middleware('spi.role:AUDITEE')->name('approval');
    Route::put('{rekomendasi}/tanggapan', [TindakLanjutProsesController::class, 'tanggapan'])->middleware('spi.role:AUDITEE')->name('tanggapan');
});
