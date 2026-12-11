<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

// views: resources/views/dashboard/*
Route::get('/', [DashboardController::class, 'home'])->name('home');
Route::get('dashboard-unit', [DashboardController::class, 'unit'])->middleware('spi.role:AUDITEE')->name('dashboard.unit'); // auditee: TL unitnya
Route::get('dashboard', [DashboardController::class, 'index'])->middleware('spi.role:SPI,PIMPINAN')->name('dashboard');
