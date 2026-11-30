<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Struktur organisasi: Pengadaan masuk Divisi SDM & Umum, Hukum & Kepatuhan masuk Divisi Sekretaris Perusahaan.
 * Data penugasan, rekomendasi & akun dipindahkan ke unit baru, lalu unit lama dihapus.
 */
return new class extends Migration
{
    private const GABUNG = ['PGD' => 'SDM', 'HKM' => 'SEKPER'];

    public function up(): void
    {
        foreach (self::GABUNG as $lama => $baru) {
            if (! DB::table('spi_units')->where('code', $lama)->exists()) {
                continue;
            }
            DB::table('spi_penugasan')->where('unit_code', $lama)->update(['unit_code' => $baru]);
            DB::table('spi_rekomendasi')->where('unit_code', $lama)->update(['unit_code' => $baru]);
            DB::table('users')->where('unit_code', $lama)->update(['unit_code' => $baru]);
            DB::table('spi_units')->where('code', $lama)->delete();
        }
    }

    public function down(): void
    {
        // tidak dikembalikan otomatis (data sudah digabung ke SDM/SEKPER)
    }
};
