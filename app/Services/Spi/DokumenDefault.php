<?php

namespace App\Services\Spi;

use App\Models\Spi\NomorSpi;
use App\Models\Spi\Setting;
use App\Models\Spi\Unit;

/**
 * Isian bawaan Surat Tugas & PKA dari data penugasan (port stDefault/pkaDefault prototipe).
 * Dipakai saat form create diisi pertama kali dan sebagai cadangan bila kolom dikosongkan.
 *
 * $p: ['kat','judul','unit','mulai','selesai','det'=>[]]
 */
class DokumenDefault
{
    public static function st(array $p, ?array $cfg = null): array
    {
        $cfg ??= Setting::asConfig();
        $tahun = config('spi.tahun');
        $d = $p['det'] ?? [];
        $unitNama = self::unitNama($p['unit'] ?? null);
        $judul = (string) ($p['judul'] ?? '');
        $mulai = $p['mulai'] ?: now()->toDateString();

        $dasar = match ($p['kat'] ?? '') {
            'AH' => 'Menindaklanjuti '.(! empty($d['dasar']) ? self::lcFirst($d['dasar']) : 'disposisi Direksi').' '.$cfg['perusahaan']
                .(! empty($d['noDasar']) ? ' Nomor: '.$d['noDasar'] : '').' perihal '.$judul,
            'KS' => 'Menindaklanjuti permintaan konsultasi dari '.(($d['pemohon'] ?? '') ?: $unitNama)
                .(! empty($d['tglMinta']) ? ' tanggal '.Fmt::tglPanjang($d['tglMinta']) : '').' perihal '.$judul,
            default => 'Berdasarkan Program Kerja Audit Tahunan (PKAT) Satuan Pengawas Internal '.$cfg['perusahaan'].' Tahun '.$tahun,
        };

        return [
            // satu urutan nomor untuk semua surat SPI (Register Nomor SPI)
            'no' => sprintf('%03d', NomorSpi::berikutnya()).'/ST/SPI/MUJ/'.Fmt::romawi($mulai).'/'.$tahun,
            'tgl' => $mulai,
            'dasar' => $dasar,
            'maksud' => ($p['kat'] ?? '') === 'KS'
                ? 'konsultasi/pemberian saran atas '.self::lcFirst($judul).' pada '.$unitNama
                : self::lcFirst($judul).' pada '.$unitNama,
            'hari' => Fmt::hariKerja($mulai, $p['selesai'] ?: $mulai),
        ];
    }

    public static function pka(array $p, ?array $cfg = null): array
    {
        $cfg ??= Setting::asConfig();
        $tpl = config('spi_kategori.'.($p['kat'] ?? 'AO').'.template', 'OPS');
        $T = config('spi_prosedur.'.$tpl);
        $mulai = $p['mulai'] ?: now()->toDateString();
        $kode = $p['unit'] ?? 'MUJ';

        return [
            // PKA = nomor ST + 1 (format register: 056/PKA/SPI/MUJ/VIII/2026)
            'no' => sprintf('%03d', NomorSpi::berikutnya(1)).'/PKA/SPI/MUJ/'.Fmt::romawi($mulai).'/'.config('spi.tahun'),
            'tgl' => $mulai,
            'tpl' => $tpl,
            'lingkup' => (string) ($p['judul'] ?? ''),
            'tujuan' => $T['tujuan'],
            'kriteria' => array_map(fn ($k) => str_replace('{AUD}', $kode, $k), $T['kriteria']),
            'prosedur' => $T['prosedur'],
            'metode' => array_keys(config('spi.metode')),
        ];
    }

    private static function unitNama(?string $code): string
    {
        return $code ? (Unit::query()->whereKey($code)->value('name') ?? $code) : '';
    }

    private static function lcFirst(string $s): string
    {
        return $s === '' ? $s : mb_strtolower(mb_substr($s, 0, 1)).mb_substr($s, 1);
    }
}
