<?php

namespace App\Services\Spi;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/** Format tanggal & nomor gaya dokumen SPI (port dari helper prototipe). */
class Fmt
{
    public const BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    public const ROMAWI = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

    public static function d(CarbonInterface|string|null $d): ?Carbon
    {
        return $d ? Carbon::parse($d) : null;
    }

    /** 05 Oktober 2026 */
    public static function tglPanjang(CarbonInterface|string|null $d, bool $nolDepan = true): string
    {
        if (! $d = self::d($d)) {
            return '';
        }
        $hari = $nolDepan ? $d->format('d') : $d->format('j');

        return $hari.' '.self::BULAN[$d->month - 1].' '.$d->year;
    }

    /** 05 Okt 2026 — format tabel. */
    public static function tgl(CarbonInterface|string|null $d): string
    {
        if (! $d = self::d($d)) {
            return '–';
        }

        return $d->format('d').' '.mb_substr(self::BULAN[$d->month - 1], 0, 3).' '.$d->year;
    }

    /** Senin, 23 November 2026 */
    public static function hariTanggal(CarbonInterface|string|null $d = null): string
    {
        $d = self::d($d) ?? now();
        $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][$d->dayOfWeek];

        return $hari.', '.$d->day.' '.self::BULAN[$d->month - 1].' '.$d->year;
    }

    public static function romawi(CarbonInterface|string|null $d): string
    {
        return self::ROMAWI[(self::d($d) ?? now())->month - 1];
    }

    /** Jumlah hari kerja Senin–Jumat (inklusif). */
    public static function hariKerja(CarbonInterface|string $a, CarbonInterface|string $b): int
    {
        $n = 0;
        for ($d = self::d($a)->copy(); $d->lte(self::d($b)); $d->addDay()) {
            if (! $d->isWeekend()) {
                $n++;
            }
        }

        return $n;
    }

    /** "Oktober - November 2026" — kolom Alokasi Waktu PKA. */
    public static function alokasi(CarbonInterface|string $a, CarbonInterface|string $b): string
    {
        $x = self::d($a);
        $y = self::d($b);
        $bx = self::BULAN[$x->month - 1];
        $by = self::BULAN[$y->month - 1];
        if ($x->year === $y->year) {
            return $x->month === $y->month ? "$bx {$x->year}" : "$bx - $by {$y->year}";
        }

        return "$bx {$x->year} - $by {$y->year}";
    }

    public static function namaFile(string $s): string
    {
        $s = preg_replace('/[\/\\\\:*?"<>|]+/', '-', $s);

        return mb_substr(trim(preg_replace('/\s+/', ' ', $s)), 0, 150);
    }

    /**
     * Rapikan link Google Drive yang ditempel pengguna menjadi link tampilan berkas.
     *   https://drive.google.com/open?id=ID&usp=drive_fs     → https://drive.google.com/file/d/ID/view
     *   https://drive.google.com/file/d/ID/edit?usp=sharing  → https://drive.google.com/file/d/ID/view
     * Link Google Docs/Sheets, folder, dan link lain dibiarkan apa adanya.
     */
    public static function rapikanLink(?string $link): ?string
    {
        $link = trim((string) $link);
        if ($link === '') {
            return null;
        }
        if (preg_match('#^https?://drive\.google\.com/(?:file/d/([\w-]{10,})|(?:open|uc)\?(?:.*&)?id=([\w-]{10,}))#i', $link, $m)) {
            return 'https://drive.google.com/file/d/'.($m[1] ?: $m[2]).'/view';
        }

        return $link;
    }
}
