<?php

use App\Http\Controllers\KonsultasiController;
use Illuminate\Support\Facades\Route;

// Auditee: ajukan konsultasi — views: resources/views/konsultasi/*
Route::middleware('spi.role:AUDITEE')->group(function () {
    Route::resource('konsultasi', KonsultasiController::class)->only(['index', 'create', 'store']);
});
