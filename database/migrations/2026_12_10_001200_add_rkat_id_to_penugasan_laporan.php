<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tautan penugasan & laporan ke kegiatan RKAT tahun itu (mis. LHA Kas & Bank → "Pemeriksaan Kas dan Bank").
 * Diisi otomatis dari judul (App\Services\Spi\RkatTautan) dan bisa diubah di form Laporan.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['spi_penugasan', 'spi_laporan'] as $tabel) {
            Schema::table($tabel, function (Blueprint $t) {
                $t->foreignId('rkat_id')->nullable()->constrained('spi_rkat')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (['spi_penugasan', 'spi_laporan'] as $tabel) {
            Schema::table($tabel, fn (Blueprint $t) => $t->dropConstrainedForeignId('rkat_id'));
        }
    }
};
