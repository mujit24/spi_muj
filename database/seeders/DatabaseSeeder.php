<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Instalasi baru: master data + data ASLI SPI 2026 (tanpa data dummy). */
    public function run(): void
    {
        $this->call([
            MasterDataSeeder::class,
            TindakLanjutSpi2026Seeder::class,   // 58 temuan dari Google Drive "TINDAK LANJUT SPI 26"
            DataRealSpi2026Seeder::class,       // register nomor, penugasan dari ST, laporan + tautan temuan
            AgendaSpiDesember2026Seeder::class, // agenda kerja Desember 2026 (papan tulis)
            RkatSpi2026Seeder::class,           // RKAT 2026 revisi + realisasi (sheet "RKAT Rev 26"), laporan ditautkan
            RkatSpi2027Seeder::class,           // RKAT SPI MUJ Group 2027 (Holding, MUJI, ENM)
        ]);
    }
}
