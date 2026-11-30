<?php

namespace App\Services\Spi;

use App\Models\Spi\Penugasan;
use App\Models\Spi\Setting;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Menyusun isi Surat Tugas, PKA dan KKP dari satu penugasan.
 * Dipakai bersama oleh generator PDF (Blade + dompdf) dan Excel (PhpSpreadsheet).
 */
class DokumenData
{
    public static function dari(Penugasan $p): array
    {
        $p->loadMissing(['unit', 'ketua', 'anggota', 'prosedur']);

        if (! $p->st_no || ! $p->pka_no || $p->prosedur->isEmpty()) {
            $pesan = 'Data Surat Tugas/PKA penugasan ini belum lengkap. Buka "Edit penugasan", lengkapi, lalu simpan.';
            throw new HttpResponseException(request()->expectsJson()
                ? response()->json(['message' => $pesan], 422)
                : redirect()->route('penugasan.show', $p)->with('error', $pesan));
        }

        $cfg = Setting::asConfig();
        $tim = $p->timLengkap();
        $metodeDesc = config('spi.metode');

        return [
            'p' => $p,
            'cfg' => $cfg,
            'logo' => self::logoDataUri(),
            'tahun' => $p->tahun,
            'unitNama' => $p->unit?->name ?? $p->unit_code,
            'tim' => $tim->map(fn ($t) => ['nik' => $t->nik ?: '-', 'nama' => $t->nama, 'jabatan' => $t->jabatan])->all(),
            'timNama' => $tim->pluck('nama')->all(),
            'ketuaNama' => $p->ketua?->nama ?? '-',
            'st' => [
                'no' => $p->st_no,
                'tglTeks' => $cfg['kota'].', '.Fmt::tglPanjang($p->st_tgl),
                'pembuka' => rtrim($p->st_dasar, " ,.\n").', dengan ini menugaskan kepada:',
                'maksud' => 'Untuk melakukan '.rtrim($p->st_maksud, " .\n").'.',
                'hari' => $p->st_hari ?: Fmt::hariKerja($p->mulai, $p->selesai),
                'mulai' => Fmt::tglPanjang($p->mulai),
                'selesai' => Fmt::tglPanjang($p->selesai),
            ],
            'pka' => [
                'no' => $p->pka_no,
                'tgl' => Fmt::tglPanjang($p->pka_tgl, false),
                'info' => [
                    ['No. PKA', $p->pka_no],
                    ['Disusun oleh/tanggal', ($p->ketua?->nama ?? '-').' / '.Fmt::tglPanjang($p->pka_tgl, false)],
                    ['Disetujui oleh/tanggal', $cfg['ttdNama'].' / '.Fmt::tglPanjang($p->pka_tgl, false)],
                    ['Auditee', mb_strtoupper($p->unit?->name ?? $p->unit_code)],
                    ['Ruang Lingkup Kegiatan', $p->pka_lingkup],
                    ['Tahun Audit', (string) $p->tahun],
                    ['Tujuan Kegiatan', $p->pka_tujuan],
                    ['Kriteria Kegiatan', collect($p->pka_kriteria)->values()->map(fn ($k, $i) => ($i + 1).'. '.$k)->implode("\n")],
                    ['Nomor Surat Tugas', $p->st_no],
                ],
                'kriteria' => array_values($p->pka_kriteria ?? []),
                'prosedur' => $p->prosedur->values()->map(fn ($x, $i) => [
                    'no' => '1.'.($i + 1),
                    'ref' => 'KKP '.($i + 1),
                    'judul' => $x->judul,
                    'uraian' => $x->uraian,
                    'langkah' => $x->langkah ?? [],
                ])->all(),
                'metode' => collect($p->pka_metode ?? [])->values()->map(fn ($m, $i) => [
                    'no' => '2.'.($i + 1),
                    'judul' => $m.' :',
                    'uraian' => $metodeDesc[$m] ?? '',
                ])->all(),
                'waktu' => Fmt::alokasi($p->mulai, $p->selesai),
                'kotaTgl' => $cfg['kota'].', '.Fmt::tglPanjang($p->pka_tgl, false),
                'perusahaanSingkat' => trim(preg_replace('/\s*\(Perseroda\)/', '', $cfg['perusahaan'])),
            ],
            'periode' => Fmt::tglPanjang($p->mulai).' s.d. '.Fmt::tglPanjang($p->selesai),
        ];
    }

    public static function logoDataUri(): ?string
    {
        $f = config('spi.logo');

        return is_file($f) ? 'data:image/png;base64,'.base64_encode(file_get_contents($f)) : null;
    }

    public static function namaFile(string $jenis, Penugasan $p, string $ext): string
    {
        $no = explode('/', $jenis === 'ST' ? $p->st_no : $p->pka_no)[0];

        return Fmt::namaFile("$jenis $no - {$p->judul}").'.'.$ext;
    }
}
