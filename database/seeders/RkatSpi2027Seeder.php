<?php

namespace Database\Seeders;

use App\Models\Spi\Rkat;
use App\Models\Spi\RkatBaris;
use App\Models\Spi\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * RKAT SPI MUJ Group 2027 (Holding + MUJI + ENM) dari Google Sheets
 * "PRINT FORMAT RKAT 2027 - PENUGASAN".
 * Data: database/seeders/data/rkat_spi_2027.json (tidak ikut ke GitHub).
 * Aman dijalankan ulang: kegiatan dengan tahun + nama yang sama dilewati.
 *   php artisan db:seed --class=RkatSpi2027Seeder
 */
class RkatSpi2027Seeder extends Seeder
{
    public function run(): void
    {
        $file = __DIR__.'/data/rkat_spi_2027.json';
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
                    [$m, $s] = RkatBaris::bulanDariWaktu($b['waktu']);
                    $rkat->baris()->create($b + ['bulan_mulai' => $m, 'bulan_selesai' => $s, 'urut' => $j + 1]);
                }
                $baru++;
            }

            if ($ttd = $data['ttd'] ?? null) {
                Setting::put('rkatSetujuNama', $ttd['disetujui_nama']);
                Setting::put('rkatSetujuJabatan', $ttd['disetujui_jabatan']);
            }
            $this->command?->info("RKAT {$tahun}: {$baru} kegiatan baru dari {$data['sumber']}.");
        });
    }
}
