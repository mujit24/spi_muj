<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\RegistrasiController;
use App\Http\Controllers\BantuanController;
use Illuminate\Support\Facades\Route;

// Login / logout — views: resources/views/auth/index.blade.php
Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'index'])->name('login');
    Route::post('login', [LoginController::class, 'login'])->name('login.attempt');
    // registrasi auditee (views: resources/views/auth/daftar.blade.php) → diverifikasi SPI di menu Pengguna
    Route::get('daftar', [RegistrasiController::class, 'create'])->name('daftar');
    Route::post('daftar', [RegistrasiController::class, 'store'])->middleware('throttle:10,1')->name('daftar.store');
});
Route::post('logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

// ganti password sendiri — wajib setelah masuk dengan password standar SPI (views: resources/views/auth/password.blade.php)
Route::middleware('auth')->group(function () {
    Route::get('password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('password', [PasswordController::class, 'update'])->middleware('throttle:10,1')->name('password.update');
});

// panduan penggunaan PDF: auditee terbuka (dibaca sebelum mendaftar), SPI hanya untuk SPI & Pimpinan (dicek di controller)
Route::get('panduan/{untuk}.pdf', [BantuanController::class, 'panduan'])->whereIn('untuk', array_keys(BantuanController::PANDUAN))
    ->middleware('throttle:20,1')->name('bantuan.panduan');
