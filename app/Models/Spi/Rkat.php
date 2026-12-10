<?php

namespace App\Models\Spi;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kegiatan RKAT SPI MUJ Group. Rencana per entitas (Holding / MUJI / ENM) ada di RkatBaris.
 * Format mengikuti sheet "PRINT FORMAT RKAT 2027 - PENUGASAN".
 */
class Rkat extends Model
{
    protected $table = 'spi_rkat';

    protected $fillable = ['tahun', 'no', 'nama_risiko', 'nama_kegiatan', 'tujuan', 'output', 'urut'];

    /** Laporan hasil pengawasan yang merealisasikan kegiatan ini (urut tanggal). */
    public function laporan(): HasMany
    {
        return $this->hasMany(Laporan::class, 'rkat_id')->where('status', '!=', 'Tidak Dibuat')->orderBy('tanggal')->orderBy('nomor');
    }

    /** Penugasan (surat tugas) untuk kegiatan ini. */
    public function penugasan(): HasMany
    {
        return $this->hasMany(Penugasan::class, 'rkat_id')->orderBy('mulai');
    }

    public function baris(): HasMany
    {
        return $this->hasMany(RkatBaris::class, 'rkat_id')->orderBy('urut')->orderBy('id');
    }

    public function scopeTahun(Builder $q, int $tahun): Builder
    {
        return $q->where('tahun', $tahun)->orderBy('urut')->orderBy('id');
    }

    /** Tahun RKAT yang tersedia (terbaru dulu); bila kosong: tahun berjalan + 1. */
    public static function daftarTahun(): array
    {
        // tahun RKAT + tahun PKAT/penugasan & laporan (mis. PKAT 2026 dilihat di tab "PKAT & Laporan")
        $t = static::query()->distinct()->pluck('tahun')
            ->concat(Penugasan::query()->distinct()->pluck('tahun'))
            ->concat(Laporan::query()->distinct()->pluck('tahun'))
            ->filter()->map(fn ($x) => (int) $x)->unique()->sortDesc()->values()->all();

        return $t ?: [(int) config('spi.tahun') + 1];
    }

    /** Label entitas: HOLDING → "MUJ Holding", GROUP → "MUJ Group". */
    public static function labelEntitas(string $kode, bool $lengkap = false): string
    {
        if ($kode === 'GROUP') {
            return $lengkap ? 'MUJ Group (Holding & Anak Perusahaan)' : 'MUJ Group';
        }
        $e = config('spi.rkat_entitas.'.$kode);

        return $e ? $e[$lengkap ? 1 : 0] : $kode;
    }
}
