<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

// views: resources/views/dashboard/*
Route::get('/', [DashboardController::class, 'home'])->name('home');
Route::get('dashboard', [DashboardController::class, 'index'])->middleware('spi.role:SPI,PIMPINAN')->name('dashboard');
