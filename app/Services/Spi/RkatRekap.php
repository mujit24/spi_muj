<?php

namespace App\Services\Spi;

use App\Models\Spi\Laporan;
use App\Models\Spi\Rkat;
use App\Models\Spi\RkatBaris;
use App\Models\Spi\RkatLaporan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Data RKAT + realisasi untuk satu tahun, posisi bulan, dan entitas (GROUP = semua).
 * Dipakai halaman RKAT, input realisasi, laporan bulanan (layar, PDF, Excel).
 */
class RkatRekap
{
    public const ENTITAS = ['GROUP', 'HOLDING', 'MUJI', 'ENM'];

    /** @return array{kegiatan: Collection, baris: Collection, ringkas: array, perEntitas: array, ...} */
    public static function buat(int $tahun, int $bulan, string $entitas = 'GROUP'): array
    {
        $kegiatan = Rkat::query()->tahun($tahun)
            ->with(['baris' => fn ($q) => $q->when($entitas !== 'GROUP', fn ($q) => $q->where('entitas', $entitas))->with('realisasi')])
            ->with(['laporan', 'penugasan' => fn ($q) => $q->with('laporan')])
            ->get()
            ->filter(fn (Rkat $k) => $k->baris->isNotEmpty())
            ->values();

        $baris = $kegiatan->flatMap(fn (Rkat $k) => $k->baris->each(fn (RkatBaris $b) => $b->setRelation('rkat', $k)));

        return [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'entitas' => $entitas,
            'labelEntitas' => Rkat::labelEntitas($entitas),
            'labelEntitasLengkap' => Rkat::labelEntitas($entitas, true),
            'periode' => Fmt::BULAN[$bulan - 1].' '.$tahun,
            'kegiatan' => $kegiatan,
            'baris' => $baris,
            'ringkas' => static::ringkas($baris, $bulan),
            'perEntitas' => collect(array_keys(config('spi.rkat_entitas')))
                ->mapWithKeys(fn ($e) => [$e => static::ringkas($baris->where('entitas', $e), $bulan)])
                ->filter(fn ($r) => $r['jumlah'] > 0)->all(),
            'bulanIni' => $baris->filter(fn (RkatBaris $b) => $b->direncanakan($bulan) || $b->isian($bulan))->values(),
            'tertinggal' => $baris->filter(fn (RkatBaris $b) => $b->tertinggal($bulan))->values(),
            'bulanDepan' => $bulan < 12 ? $baris->filter(fn (RkatBaris $b) => $b->direncanakan($bulan + 1) && $b->statusSampai($bulan) !== 'SELESAI')->values() : collect(),
            // laporan hasil pengawasan yang ditautkan ke kegiatan, terbit s.d. akhir bulan posisi
            'laporanSd' => Laporan::query()->whereIn('rkat_id', $kegiatan->pluck('id'))->where('status', 'Terbit')
                ->where(fn ($q) => $q->whereNull('tanggal')->orWhere('tanggal', '<=', Carbon::create($tahun, $bulan)->endOfMonth()))
                ->with('rkat')->orderBy('tanggal')->orderBy('nomor')->get(),
            'narasi' => RkatLaporan::query()->firstOrNew(['tahun' => $tahun, 'bulan' => $bulan, 'entitas' => $entitas]),
        ];
    }

    public static function ringkas(Collection $baris, int $bulan): array
    {
        $status = $baris->map(fn (RkatBaris $b) => $b->statusSampai($bulan))->countBy();

        return [
            'jumlah' => $baris->count(),
            'kegiatan' => $baris->pluck('rkat_id')->unique()->count(),
            'selesai' => $status['SELESAI'] ?? 0,
            'berjalan' => $status['BERJALAN'] ?? 0,
            'belum' => $status['BELUM'] ?? 0,
            'tunda' => $status['TUNDA'] ?? 0,
            'tertinggal' => $baris->filter(fn (RkatBaris $b) => $b->tertinggal($bulan))->count(),
            'capaian' => $baris->count() ? (int) round($baris->avg(fn (RkatBaris $b) => $b->capaian($bulan))) : 0,
            'anggaran' => (int) $baris->sum('anggaran'),
            'biaya' => (int) $baris->sum(fn (RkatBaris $b) => $b->biayaSampai($bulan)),
            'hari' => (int) $baris->sum('durasi_hari'),
        ];
    }

    /** Posisi bulan bawaan: bulan berjalan bila tahun ini, Desember bila tahun lalu, Januari bila tahun depan. */
    public static function bulanBawaan(int $tahun): int
    {
        $now = now();

        return $tahun === $now->year ? $now->month : ($tahun < $now->year ? 12 : 1);
    }
}
