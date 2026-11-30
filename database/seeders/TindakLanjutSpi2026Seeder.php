<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\Spi\TindakLanjutExcel;
use Illuminate\Database\Seeder;

/**
 * Data Tindak Lanjut SPI 2026 dari Google Drive "TINDAK LANJUT SPI 26" (sheet Entry Meeting per divisi).
 * Memakai logika yang sama dengan fitur Impor Excel → aman dijalankan ulang (tidak dobel).
 *   php artisan db:seed --class=TindakLanjutSpi2026Seeder
 */
class TindakLanjutSpi2026Seeder extends Seeder
{
    private const KOLOM = ['no_urut', 'user_pic', 'pemeriksaan', 'keterangan', 'temuan', 'uraian_risiko', 'rekomendasi', 'tanggapan', 'rencana_aksi', 'waktu_pelaksanaan'];

    public function run(TindakLanjutExcel $excel): void
    {
        $data = json_decode(file_get_contents(__DIR__.'/data/tl_spi_2026.json'), true);
        $admin = User::query()->where('role', 'SPI')->orderBy('id')->firstOrFail();

        foreach ($data['sheets'] as $s) {
            $rows = array_map(fn ($r) => array_combine(self::KOLOM, array_slice(array_pad($r, count(self::KOLOM), ''), 0, count(self::KOLOM))), $s['rows']);
            $h = $excel->importRows($rows, $s['unit'], $admin, [
                'tanggal' => $s['tanggal'],
                'sumber' => 'Google Sheets: '.$s['file'],
            ]);
            $this->command?->info(sprintf('%-55s → %-6s baru %2d · diperbarui %2d · dilewati %2d', $s['file'], $s['unit'], $h['baru'], $h['diperbarui'], $h['dilewati']));
        }
    }
}
