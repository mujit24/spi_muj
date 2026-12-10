<?php

namespace App\Services\Spi;

use App\Models\Spi\Laporan;
use App\Models\Spi\Penugasan;
use App\Models\Spi\Rkat;

/**
 * Menautkan penugasan & laporan ke kegiatan RKAT tahun yang sama berdasarkan judulnya,
 * mis. "LHA Pemeriksaan Kas dan Bank MUJ" → kegiatan "Pemeriksaan Kas dan Bank (Termasuk Cash Advance)".
 * Aturan dicek berurutan: [pola judul, pola nama kegiatan]. Tidak cocok → kegiatan ad-hoc (bila ada).
 * Tautan yang dipilih manual (form Laporan) tidak ditimpa.
 */
class RkatTautan
{
    private const ATURAN = [
        ['/TL BPK|tindak lanjut/i', '/tindak lanjut/i'],
        ['/kas dan bank|opname kas|cash advance/i', '/kas dan bank/i'],
        ['/\baset\b/i', '/aset/i'],
        ['/laporan keuangan/i', '/laporan keuangan/i'],
        ['/pengendalian internal/i', '/pengendalian internal/i'],
        ['/manajemen risiko/i', '/manajemen risiko/i'],
        ['/\bGCG\b|governance/i', '/governance|\bGCG\b/i'],
        ['/\bKAP\b|auditor eksternal|audit eksternal/i', '/auditor eksternal/i'],
        ['/TJSL|\bCSR\b/i', '/TJSL/i'],
        ['/\bRKAT\b|\bPKAT\b|audit universe/i', '/\bRKAT\b/i'],
        ['/bisnis|\bKSO\b|truba|\bTMS\b|\bCNG\b/i', '/kegiatan bisnis/i'],
        ['/konsulta?n?si|advisory/i', '/konsulta?n?si/i'],
        ['/.*/', '/ad-?hoc/i'],
    ];

    /** Entitas RKAT dari unit: ENM → ENM, MUJI → MUJI, selainnya (divisi Holding, ONWJ) → HOLDING. */
    public static function entitas(?string $unit, ?string $teks = null): string
    {
        $u = strtoupper((string) $unit);
        if (in_array($u, ['ENM', 'MUJI'], true)) {
            return $u;
        }
        if (! $u && $teks && preg_match('/\b(ENM|MUJI)\b/i', $teks, $m)) {
            return strtoupper($m[1]);
        }

        return 'HOLDING';
    }

    /** Kegiatan RKAT tahun $tahun yang paling cocok untuk judul ini (null bila RKAT tahun itu belum ada). */
    public static function tebak(?int $tahun, ?string $teks): ?int
    {
        if (! $tahun || ! filled($teks)) {
            return null;
        }
        $kegiatan = Rkat::query()->where('tahun', $tahun)->orderBy('urut')->get(['id', 'nama_kegiatan']);
        foreach (self::ATURAN as [$pola, $polaKegiatan]) {
            if (preg_match($pola, $teks) && ($k = $kegiatan->first(fn (Rkat $k) => preg_match($polaKegiatan, $k->nama_kegiatan)))) {
                return $k->id;
            }
        }

        return null;
    }

    /** Isi tautan yang masih kosong untuk semua penugasan & laporan tahun itu. @return int jumlah yang ditautkan */
    public static function tautkanTahun(int $tahun): int
    {
        $n = 0;
        foreach (Penugasan::query()->where('tahun', $tahun)->whereNull('rkat_id')->get() as $p) {
            if ($id = static::tebak($tahun, $p->judul)) {
                $p->forceFill(['rkat_id' => $id])->saveQuietly();
                $n++;
            }
        }
        foreach (Laporan::query()->where('tahun', $tahun)->whereNull('rkat_id')->with('penugasan')->get() as $l) {
            if ($id = static::untukLaporan($l)) {
                $l->forceFill(['rkat_id' => $id])->saveQuietly();
                $n++;
            }
        }

        return $n;
    }

    /** Laporan dari surat tugas ikut kegiatan penugasannya; selainnya ditebak dari judul. */
    public static function untukLaporan(Laporan $l): ?int
    {
        $tahun = (int) $l->tahun;
        $p = $l->penugasan;
        if ($p && $p->rkat_id && (int) $p->tahun === $tahun) {
            return $p->rkat_id;
        }

        return static::tebak($tahun, $l->judul) ?? ($p ? static::tebak($tahun, $p->judul) : null);
    }
}
