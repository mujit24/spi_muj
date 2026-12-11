<?php

use App\Http\Controllers\PenggunaController;
use Illuminate\Support\Facades\Route;

// Kelola akun SPI / Pimpinan / Auditee — views: resources/views/pengguna/*
Route::middleware('spi.role:SPI')->group(function () {
    Route::post('pengguna/{pengguna}/verifikasi', [PenggunaController::class, 'verifikasi'])->name('pengguna.verifikasi');
    Route::resource('pengguna', PenggunaController::class)->except(['show'])->parameters(['pengguna' => 'pengguna']);
});
