<?php

namespace App\Services\Spi;

use App\Models\Spi\NomorSpi;
use App\Models\Spi\Penugasan;
use App\Models\Spi\Setting;
use App\Models\Spi\TimAuditor;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PenugasanService
{
    /**
     * Simpan penugasan dari form (lihat App\Http\Requests\PenugasanRequest).
     * $pen null = penugasan baru. Kolom ST/PKA yang kosong diisi otomatis (DokumenDefault).
     */
    public function simpan(array $v, ?Penugasan $pen, User $user): Penugasan
    {
        return DB::transaction(function () use ($v, $pen, $user) {
            $tim = TimAuditor::query()->pluck('id', 'kode');
            $cfg = Setting::asConfig();
            $ctx = ['kat' => $v['kat'], 'judul' => $v['judul'], 'unit' => $v['unit'], 'mulai' => $v['mulai'], 'selesai' => $v['selesai'], 'det' => $v['det'] ?? []];
            $S = DokumenDefault::st($ctx, $cfg);
            $P = DokumenDefault::pka($ctx, $cfg);
            $baru = ! $pen;

            $pen ??= new Penugasan([
                'uid' => 'P_'.Str::lower(Str::random(10)),
                'kode' => $this->kodeBaru($v['sumber'], $v['kat']),
                'tahun' => config('spi.tahun'),
                'created_by' => $user->id,
            ]);

            $pen->fill([
                'kategori' => $v['kat'],
                'sumber' => $baru && $v['kat'] === 'AH' ? 'Non-PKAT' : $v['sumber'],
                'judul' => trim($v['judul']),
                'unit_code' => $v['unit'],
                'triwulan' => $v['tw'],
                'mulai' => $v['mulai'],
                'selesai' => $v['selesai'],
                'ketua_id' => $tim[$v['ketua']] ?? null,
                'hp' => $v['hp'],
                'tahap' => $v['tahap'],
                'no_laporan' => $v['no_laporan'] ?? null,
                'detail' => $v['det'] ?? [],
                'st_no' => $v['st_no'] ?: $S['no'],
                'st_tgl' => $v['st_tgl'] ?: $S['tgl'],
                'st_dasar' => $v['st_dasar'] ?: $S['dasar'],
                'st_maksud' => $v['st_maksud'] ?: $S['maksud'],
                'st_hari' => $v['st_hari'] ?: $S['hari'],
                'pka_no' => $v['pka_no'] ?: $P['no'],
                'pka_tgl' => $v['pka_tgl'] ?: $P['tgl'],
                'pka_template' => $v['pka_tpl'] ?? $P['tpl'],
                'pka_lingkup' => $v['pka_lingkup'] ?: $P['lingkup'],
                'pka_tujuan' => $v['pka_tujuan'] ?: $P['tujuan'],
                'pka_kriteria' => $v['pka_kriteria'] ?: $P['kriteria'],
                'pka_metode' => array_values($v['pka_metode'] ?? []),
                'updated_by' => $user->id,
            ]);
            $pen->save();

            $sync = [];
            foreach (array_values(array_diff($v['anggota'] ?? [], [$v['ketua']])) as $i => $kode) {
                if (isset($tim[$kode])) {
                    $sync[$tim[$kode]] = ['urutan' => $i + 1];
                }
            }
            $pen->anggota()->sync($sync);

            $pen->prosedur()->delete();
            foreach (array_values($v['prosedur']) as $i => $x) {
                $pen->prosedur()->create([
                    'urutan' => $i + 1,
                    'judul' => trim($x['judul']),
                    'uraian' => trim($x['uraian'] ?? ''),
                    'langkah' => $x['langkah'] ?? [],
                ]);
            }

            $this->catatNomor($pen, $user);

            return $pen;
        });
    }

    /** Permintaan konsultasi dari auditee — masuk sebagai penugasan KS tahap DIAJUKAN. */
    public function ajukanKonsultasi(array $v, User $user): Penugasan
    {
        $ketua = TimAuditor::query()->where('is_kepala', false)->where('aktif', true)->orderBy('id')->first();
        $hari = today();

        return Penugasan::create([
            'uid' => 'P_'.Str::lower(Str::random(10)),
            'kode' => $this->kodeBaru('Non-PKAT', 'KS'),
            'kategori' => 'KS',
            'sumber' => 'Non-PKAT',
            'judul' => trim($v['judul']),
            'unit_code' => $user->unit_code,
            'tahun' => config('spi.tahun'),
            'triwulan' => intdiv($hari->month - 1, 3) + 1,
            'mulai' => $hari->toDateString(),
            'selesai' => $v['target'],
            'ketua_id' => $ketua?->id,
            'hp' => 10,
            'tahap' => 'DIAJUKAN',
            'detail' => [
                'pemohon' => $user->name,
                'tglMinta' => $hari->toDateString(),
                'bentuk' => $v['bentuk'],
                'topik' => trim($v['topik']).(! empty($v['link']) ? ' — '.$v['link'] : ''),
            ],
            'created_by' => $user->id,
        ]);
    }

    private function kodeBaru(string $sumber, string $kat): string
    {
        $tahun = config('spi.tahun');
        $prefix = ($sumber === 'PKAT' ? 'PKAT-' : 'NP-').$kat.'-';
        $n = Penugasan::query()->count() + 1;
        do {
            $kode = $prefix.str_pad((string) $n++, 2, '0', STR_PAD_LEFT).'/'.$tahun;
        } while (Penugasan::query()->where('kode', $kode)->exists());

        return $kode;
    }

    /** Nomor ST & PKA penugasan dicatat di Register Nomor SPI. */
    private function catatNomor(Penugasan $pen, User $user): void
    {
        $entitas = $pen->unit?->type === 'Anak Perusahaan' ? $pen->unit_code : 'MUJ';
        NomorSpi::catat($pen->st_no, ['kategori' => 'ST', 'tanggal' => $pen->st_tgl, 'entitas' => $entitas,
            'keterangan' => 'ST '.$pen->judul, 'penugasan_id' => $pen->id, 'created_by' => $user->id]);
        NomorSpi::catat($pen->pka_no, ['kategori' => 'PKA', 'tanggal' => $pen->pka_tgl, 'entitas' => $entitas,
            'keterangan' => 'PKA '.$pen->judul, 'penugasan_id' => $pen->id, 'created_by' => $user->id]);
    }
}
