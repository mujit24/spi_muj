<?php

namespace Database\Seeders;

use App\Models\Spi\Tugas;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Agenda kerja SPI Desember 2026 (dari papan tulis) → modul Agenda Kerja.
 * Data: database/seeders/data/agenda_spi_2026_12.json (tidak ikut ke GitHub).
 * Aman dijalankan ulang: tugas dengan judul yang sama dilewati.
 *   php artisan db:seed --class=AgendaSpiDesember2026Seeder
 */
class AgendaSpiDesember2026Seeder extends Seeder
{
    public function run(): void
    {
        $file = __DIR__.'/data/agenda_spi_2026_12.json';
        if (! is_file($file)) {
            $this->command?->warn('Lewati: '.$file.' tidak ada.');

            return;
        }
        $data = json_decode(file_get_contents($file), true);
        $admin = User::query()->where('role', 'SPI')->orderBy('id')->value('id');

        DB::transaction(function () use ($data, $admin) {
            $baru = 0;
            foreach ($data['tugas'] as $r) {
                if (Tugas::query()->where('judul', $r['judul'])->exists()) {
                    continue;
                }
                $t = Tugas::create([
                    'judul' => $r['judul'], 'kategori' => $r['kategori'] ?? null, 'prioritas' => $r['prioritas'] ?? 'Sedang',
                    'deskripsi' => $r['deskripsi'] ?? null, 'mulai' => $r['mulai'], 'tenggat' => $r['tenggat'],
                    'ingatkan_hari' => $r['ingatkan_hari'] ?? 3, 'created_by' => $admin,
                ]);
                foreach ($r['sub'] ?? [] as $i => $s) {
                    $t->sub()->create(['judul' => $s['judul'], 'tenggat' => $s['tenggat'] ?? null, 'urut' => $i + 1]);
                }
                $baru++;
            }
            $this->command?->info("Agenda kerja: {$baru} tugas baru dari \"{$data['sumber']}\".");
        });
    }
}
