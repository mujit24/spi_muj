<?php

namespace App\Services\Spi;

use Illuminate\Support\Carbon;

/**
 * Membaca teks bebas "Waktu Pelaksanaan" menjadi tanggal jatuh tempo (akhir periode).
 *   "7 Oktober 2026"          → 2026-10-07
 *   "Oktober 2026"            → 2026-10-31
 *   "November-Desember 2026"  → 2026-12-31
 *   "TW 4 2026"               → 2026-12-31
 *   "Desember 2026 - Februari 2027" → 2027-02-28
 *   "Telah Dilaksanakan", "Setiap tanggal transaksi" → null (tidak dapat ditentukan)
 */
class WaktuTarget
{
    private const BULAN = [
        'januari' => 1, 'jan' => 1, 'februari' => 2, 'feb' => 2, 'maret' => 3, 'mar' => 3, 'april' => 4, 'apr' => 4,
        'mei' => 5, 'juni' => 6, 'jun' => 6, 'juli' => 7, 'jul' => 7, 'agustus' => 8, 'agu' => 8, 'agt' => 8,
        'september' => 9, 'sep' => 9, 'oktober' => 10, 'okt' => 10, 'november' => 11, 'nov' => 11, 'desember' => 12, 'des' => 12,
        'january' => 1, 'february' => 2, 'march' => 3, 'may' => 5, 'june' => 6, 'july' => 7, 'august' => 8, 'aug' => 8,
        'october' => 10, 'oct' => 10, 'december' => 12, 'dec' => 12,
    ];

    public static function baca(?string $teks, ?Carbon $acuan = null): ?Carbon
    {
        $t = mb_strtolower(trim((string) $teks));
        if ($t === '') {
            return null;
        }
        // pisahkan angka/huruf yang menempel, mis. "September2026"
        $t = preg_replace('/([a-z])(\d)/u', '$1 $2', $t);

        // ISO: 2026-10-20
        if (preg_match('/\b(20\d{2})-(\d{1,2})-(\d{1,2})\b/u', $t, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return Carbon::create((int) $m[1], (int) $m[2], (int) $m[3])->startOfDay();
        }

        // tanggal lengkap: 7 Oktober 2026 / 07-10-2026
        if (preg_match('/\b(\d{1,2})[\s\-\/]+([a-z]+|\d{1,2})[\s\-\/]+(20\d{2})\b/u', $t, $m)) {
            $bln = ctype_digit($m[2]) ? (int) $m[2] : (self::BULAN[$m[2]] ?? null);
            if ($bln && checkdate($bln, (int) $m[1], (int) $m[3])) {
                return Carbon::create((int) $m[3], $bln, (int) $m[1])->startOfDay();
            }
        }

        // triwulan: TW 4 2026 / triwulan IV 2026
        if (preg_match('/\b(?:tw|triwulan)\s*([1-4]|i{1,3}|iv)\b.*?(20\d{2})/u', $t, $m)) {
            $tw = ['i' => 1, 'ii' => 2, 'iii' => 3, 'iv' => 4][$m[1]] ?? (int) $m[1];

            return Carbon::create((int) $m[2], $tw * 3, 1)->endOfMonth()->startOfDay();
        }

        // semester: semester II 2026
        if (preg_match('/\bsemester\s*(1|2|i|ii)\b.*?(20\d{2})/u', $t, $m)) {
            return Carbon::create((int) $m[2], in_array($m[1], ['1', 'i'], true) ? 6 : 12, 1)->endOfMonth()->startOfDay();
        }

        // bulan + tahun. Beberapa periode ("MUJI Desember 2026, ENM Oktober 2026") → ambil yang paling akhir.
        // "November-Desember 2026": bulan tanpa tahun memakai tahun berikutnya yang disebut.
        $nama = implode('|', array_keys(self::BULAN));
        if (preg_match_all('/\b('.$nama.')\b(?:\s*(20\d{2}))?/u', $t, $mb, PREG_SET_ORDER) && preg_match('/\b20\d{2}\b/u', $t)) {
            $kandidat = [];
            $tahunSisa = null;
            foreach (array_reverse($mb) as $m) {
                $tahunSisa = ! empty($m[2]) ? (int) $m[2] : $tahunSisa;
                if ($tahunSisa) {
                    $kandidat[] = Carbon::create($tahunSisa, self::BULAN[$m[1]], 1)->endOfMonth()->startOfDay();
                }
            }
            if ($kandidat) {
                return collect($kandidat)->max();
            }
        }

        // "sebelum tahun buku 2026 berakhir" / "akhir tahun 2026"
        if (preg_match('/tahun(?:\s+buku)?\s+(20\d{2})/u', $t, $m)) {
            return Carbon::create((int) $m[1], 12, 31)->startOfDay();
        }

        // "selama 6 bulan" / "30 hari kerja" relatif terhadap tanggal acuan
        if ($acuan && preg_match('/(\d+)\s*bulan/u', $t, $m)) {
            return $acuan->copy()->addMonths((int) $m[1])->startOfDay();
        }
        if ($acuan && preg_match('/(\d+)\s*hari/u', $t, $m)) {
            return $acuan->copy()->addWeekdays((int) $m[1])->startOfDay();
        }

        return null;
    }
}
