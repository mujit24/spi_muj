<?php

namespace Database\Seeders;

use App\Models\Spi\Rkat;
use App\Services\Spi\RkatTautan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * RKAT SPI 2026 (revisi) + realisasi bulanan dari Google Sheets "3. RKAT Rev 26"
 * (Realisasi KPI dan Program Kerja Divisi SPI 2026). Target = target revisi; realisasi s.d. = Realisasi YTD revisi;
 * keterangan per bulan (Januari, Februari, Semester I, Agustus–November) dari sheet.
 * Setelah itu penugasan & laporan 2026 ditautkan ke kegiatannya (RkatTautan).
 * Data: database/seeders/data/rkat_spi_2026.json (tidak ikut ke GitHub).
 * Aman dijalankan ulang: kegiatan dengan tahun + nama yang sama dilewati (isian manual tidak tertimpa).
 *   php artisan db:seed --class=RkatSpi2026Seeder
 */
class RkatSpi2026Seeder extends Seeder
{
    public function run(): void
    {
        $file = __DIR__.'/data/rkat_spi_2026.json';
        if (! is_file($file)) {
            $this->command?->warn('Lewati: '.$file.' tidak ada.');

            return;
        }
        $data = json_decode(file_get_contents($file), true);
        $tahun = (int) $data['tahun'];

        DB::transaction(function () use ($data, $tahun) {
            $baru = 0;
            foreach ($data['kegiatan'] as $i => $k) {
                if (Rkat::query()->where('tahun', $tahun)->where('nama_kegiatan', $k['nama_kegiatan'])->exists()) {
                    continue;
                }
                $rkat = Rkat::create([
                    'tahun' => $tahun, 'no' => $k['no'], 'nama_risiko' => $k['nama_risiko'], 'nama_kegiatan' => $k['nama_kegiatan'],
                    'tujuan' => $k['tujuan'], 'output' => $k['output'], 'urut' => $i + 1,
                ]);
                foreach ($k['baris'] as $j => $b) {
                    $baris = $rkat->baris()->create(collect($b)->except('realisasi')->all() + ['urut' => $j + 1]);
                    foreach ($b['realisasi'] as $r) {
                        $baris->realisasi()->create($r);
                    }
                }
                $baru++;
            }
            $tautan = RkatTautan::tautkanTahun($tahun);
            $this->command?->info("RKAT {$tahun}: {$baru} kegiatan baru dari {$data['sumber']}; {$tautan} penugasan/laporan ditautkan.");
        });
    }
}
