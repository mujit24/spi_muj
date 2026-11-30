<?php

use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\TimController;
use Illuminate\Support\Facades\Route;

// Pengaturan & Tim — views: resources/views/pengaturan/*
Route::middleware('spi.role:SPI')->group(function () {
    Route::get('pengaturan', [PengaturanController::class, 'index'])->name('pengaturan.index');
    Route::put('pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');
    Route::post('tim', [TimController::class, 'store'])->name('tim.store');
    Route::delete('tim/{kode}', [TimController::class, 'destroy'])->name('tim.destroy');
});
