<?php

namespace Database\Seeders;

use App\Models\Spi\Penugasan;
use App\Models\Spi\Rekomendasi;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Contoh temuan/rekomendasi & riwayat TL dari prototipe.
 * Hanya berjalan bila tabel spi_rekomendasi masih kosong (aman untuk data produksi).
 *   php artisan db:seed --class=RekomendasiSeeder
 */
class RekomendasiSeeder extends Seeder
{
    public function run(): void
    {
        if (Rekomendasi::query()->exists()) {
            $this->command?->info('spi_rekomendasi sudah berisi data — dilewati.');

            return;
        }

        $rows = json_decode(file_get_contents(__DIR__.'/data/spi_rekomendasi.json'), true);
        $pen = Penugasan::query()->pluck('id', 'uid');

        DB::transaction(function () use ($rows, $pen) {
            foreach ($rows as $r) {
                if (! isset($pen[$r['pid']])) {
                    continue;
                }
                $rek = Rekomendasi::create([
                    'kode' => $r['kode'],
                    'penugasan_id' => $pen[$r['pid']],
                    'unit_code' => $r['unit'],
                    'temuan' => $r['temuan'],
                    'rekomendasi' => $r['rek'],
                    'risiko' => $r['risiko'],
                    'jatuh_tempo' => $r['due'],
                    'status' => $r['status'],
                ]);
                foreach ($r['hist'] as $h) {
                    $rek->histori()->create([
                        'tanggal' => $h['t'],
                        'oleh' => $h['by'],
                        'aksi' => $h['act'],
                        'catatan' => $h['note'] ?? null,
                        'bukti' => $h['bukti'] ?? null,
                    ]);
                }
            }
        });
    }
}
