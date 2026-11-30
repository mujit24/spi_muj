<?php

use App\Http\Controllers\NomorController;
use Illuminate\Support\Facades\Route;

// Register Nomor SPI (sheet "8. Nomor SPI") — views: resources/views/nomor/*
Route::middleware('spi.role:SPI')->group(function () {
    Route::resource('nomor', NomorController::class)->only(['create', 'store', 'edit', 'update', 'destroy'])->parameters(['nomor' => 'nomor']);
});
Route::middleware('spi.role:SPI,PIMPINAN')->group(function () {
    Route::get('nomor', [NomorController::class, 'index'])->name('nomor.index');
});
