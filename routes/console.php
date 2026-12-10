<?php

use App\Services\Spi\RkatTautan;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Tautkan penugasan & laporan suatu tahun ke kegiatan RKAT-nya (yang belum bertaut). Contoh: php artisan spi:rkat-tautkan 2026
Artisan::command('spi:rkat-tautkan {tahun}', function (int $tahun) {
    $this->info('Ditautkan: '.RkatTautan::tautkanTahun($tahun).' penugasan/laporan.');
})->purpose('Tautkan penugasan & laporan ke kegiatan RKAT tahun itu');
