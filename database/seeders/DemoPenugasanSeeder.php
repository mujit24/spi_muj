<?php

namespace Database\Seeders;

use App\Models\Spi\Penugasan;
use App\Models\Spi\TimAuditor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Penugasan CONTOH (dummy) dari prototipe — HANYA untuk test otomatis (tests/Feature).
 * Jangan dijalankan di server; data asli: DataRealSpi2026Seeder.
 */
class DemoPenugasanSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(file_get_contents(__DIR__.'/data/spi_seed.json'), true);
        $tim = TimAuditor::query()->pluck('id', 'kode');

        DB::transaction(function () use ($data, $tim) {
            foreach ($data['pk'] as $p) {
                $pen = Penugasan::updateOrCreate(['uid' => $p['id']], [
                    'kode' => $p['kode'],
                    'kategori' => $p['kat'],
                    'sumber' => $p['sumber'],
                    'judul' => $p['judul'],
                    'unit_code' => $p['unit'],
                    'tahun' => config('spi.tahun'),
                    'triwulan' => $p['tw'],
                    'mulai' => $p['mulai'],
                    'selesai' => $p['selesai'],
                    'real_selesai' => $p['realSelesai'] ?: null,
                    'ketua_id' => $tim[$p['ketua']] ?? null,
                    'hp' => $p['hp'],
                    'tahap' => $p['tahap'],
                    'no_laporan' => $p['noLap'] ?: null,
                    'detail' => $p['det'] ?? [],
                    'st_no' => $p['st']['no'],
                    'st_tgl' => $p['st']['tgl'],
                    'st_dasar' => $p['st']['dasar'],
                    'st_maksud' => $p['st']['maksud'],
                    'st_hari' => $p['st']['hari'],
                    'pka_no' => $p['pka']['no'],
                    'pka_tgl' => $p['pka']['tgl'],
                    'pka_template' => $p['pka']['tpl'],
                    'pka_lingkup' => $p['pka']['lingkup'],
                    'pka_tujuan' => $p['pka']['tujuan'],
                    'pka_kriteria' => $p['pka']['kriteria'],
                    'pka_metode' => $p['pka']['metode'],
                ]);

                $sync = [];
                foreach (array_values($p['anggota'] ?? []) as $i => $kode) {
                    if (isset($tim[$kode])) {
                        $sync[$tim[$kode]] = ['urutan' => $i + 1];
                    }
                }
                $pen->anggota()->sync($sync);

                $pen->prosedur()->delete();
                foreach ($p['pka']['prosedur'] as $i => $x) {
                    $pen->prosedur()->create([
                        'urutan' => $i + 1,
                        'judul' => $x['judul'],
                        'uraian' => $x['uraian'],
                        'langkah' => $x['langkah'],
                    ]);
                }
            }

        });
    }
}
