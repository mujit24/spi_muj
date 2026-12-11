<?php

use App\Http\Controllers\BantuanController;
use Illuminate\Support\Facades\Route;

// Bantuan & FAQ — semua peran (isi FAQ: config/spi_bantuan.php). Unduh panduan PDF: routes/modules/auth.php
Route::get('bantuan', [BantuanController::class, 'index'])->name('bantuan.index');
