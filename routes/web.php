<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes — Portal SPI
|--------------------------------------------------------------------------
| Route dipecah per modul di folder routes/modules/ supaya tiap orang bisa
| mengubah modulnya sendiri tanpa bentrok (merge conflict) di satu file.
| Tambah modul baru: buat routes/modules/<nama>.php — otomatis dimuat.
*/

require __DIR__.'/modules/auth.php';

Route::middleware('auth')->group(function () {
    foreach (glob(__DIR__.'/modules/*.php') as $file) {
        if (basename($file) !== 'auth.php') {
            require $file;
        }
    }
});
