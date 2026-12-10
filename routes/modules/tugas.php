<?php

use App\Http\Controllers\TugasController;
use App\Http\Controllers\TugasDokumenController;
use App\Http\Controllers\TugasPapanController;
use App\Http\Controllers\TugasProgresController;
use App\Http\Controllers\TugasSubController;
use Illuminate\Support\Facades\Route;

// Agenda Kerja SPI (to-do list, Gantt, pengingat) — views: resources/views/tugas/*
// Rute SPI (create/edit) didaftarkan lebih dulu agar "tugas/create" tidak tertangkap {tugas}.
Route::middleware('spi.role:SPI')->group(function () {
    Route::resource('tugas', TugasController::class)->only(['create', 'store', 'edit', 'update', 'destroy'])->parameters(['tugas' => 'tugas']);
    Route::post('tugas-papan/pindah', [TugasPapanController::class, 'pindah'])->name('tugas.papan.pindah');
    Route::post('tugas/{tugas}/progres', [TugasProgresController::class, 'update'])->name('tugas.progres');
    Route::post('tugas/{tugas}/selesai', [TugasController::class, 'selesai'])->name('tugas.selesai');

    Route::post('tugas/{tugas}/sub', [TugasSubController::class, 'store'])->name('tugas.sub.store');
    Route::put('tugas-sub/{sub}', [TugasSubController::class, 'update'])->name('tugas.sub.update');
    Route::post('tugas-sub/{sub}/centang', [TugasSubController::class, 'centang'])->name('tugas.sub.centang');
    Route::delete('tugas-sub/{sub}', [TugasSubController::class, 'destroy'])->name('tugas.sub.destroy');

    Route::post('tugas/{tugas}/dokumen', [TugasDokumenController::class, 'store'])->name('tugas.dokumen.store');
    Route::delete('tugas-dokumen/{dokumen}', [TugasDokumenController::class, 'destroy'])->name('tugas.dokumen.destroy');
});
Route::middleware('spi.role:SPI,PIMPINAN')->group(function () {
    Route::resource('tugas', TugasController::class)->only(['index', 'show'])->parameters(['tugas' => 'tugas']);
});
