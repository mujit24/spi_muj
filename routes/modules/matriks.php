<?php

use App\Http\Controllers\MatriksController;
use Illuminate\Support\Facades\Route;

// Matriks TL per unit — views: resources/views/matriks/*
Route::get('matriks', [MatriksController::class, 'index'])->middleware('spi.role:SPI,PIMPINAN')->name('matriks.index');
