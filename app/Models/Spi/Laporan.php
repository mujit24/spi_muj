<?php

namespace App\Models\Spi;

use App\Services\Spi\Fmt;
use App\Services\Spi\RkatTautan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Laporan hasil pengawasan SPI (LHA/LHR/LHE/LP/LAP), bersumber dari penugasan (Surat Tugas).
 * Nomor laporan otomatis tercatat di Register Nomor SPI.
 */
class Laporan extends Model
{
    protected $table = 'spi_laporan';

    protected $fillable = ['nomor', 'jenis', 'tanggal', 'judul', 'entitas', 'unit_code', 'penugasan_id', 'rkat_id', 'status', 'link', 'keterangan', 'tahun', 'created_by'];

    protected $casts = ['tanggal' => 'date'];

    protected static function booted(): void
    {
        static::saving(function (Laporan $l) {
            [, , $jenis, $thn] = NomorSpi::urai($l->nomor);
            $l->jenis = $l->jenis ?: $jenis;
            $l->tahun = $l->tahun ?: ($thn ?? config('spi.tahun'));
            // kegiatan RKAT: dari penugasan / ditebak dari judul bila belum dipilih
            if (! $l->rkat_id) {
                $l->rkat_id = RkatTautan::untukLaporan($l);
            }
        });

        // nomor laporan ikut tercatat di register
        static::saved(function (Laporan $l) {
            NomorSpi::catat($l->nomor, [
                'kategori' => $l->jenis, 'tanggal' => $l->tanggal, 'entitas' => $l->entitas,
                'keterangan' => $l->judul, 'penugasan_id' => $l->penugasan_id,
                'status' => $l->status === 'Terbit' ? null : $l->status,
            ]);
        });
    }

    public function penugasan(): BelongsTo
    {
        return $this->belongsTo(Penugasan::class, 'penugasan_id');
    }

    /** Kegiatan RKAT yang direalisasikan laporan ini. */
    public function rkat(): BelongsTo
    {
        return $this->belongsTo(Rkat::class, 'rkat_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_code', 'code');
    }

    public function rekomendasi(): HasMany
    {
        return $this->hasMany(Rekomendasi::class, 'laporan_id')->orderBy('id');
    }

    public function namaJenis(): string
    {
        return config('spi.jenis_laporan.'.$this->jenis, $this->jenis);
    }

    public function scopeTahunIni(Builder $q): Builder
    {
        return $q->where('tahun', config('spi.tahun'));
    }

    /** @see Fmt::rapikanLink() */
    public static function rapikanLink(?string $link): ?string
    {
        return Fmt::rapikanLink($link);
    }

    /** Link untuk tombol "Lihat" (terbuka di tab baru). */
    public function urlLihat(): ?string
    {
        return self::rapikanLink($this->link);
    }

    /** Link mengarah ke Google Drive/Docs? (untuk ikon & keterangan) */
    public function linkDrive(): bool
    {
        return (bool) preg_match('#^https?://(drive|docs)\.google\.com/#i', (string) $this->link);
    }

    /** Label singkat untuk pilihan: "067/LHA/… · LHA Pemeriksaan Kas dan Bank MUJ" */
    public function label(): string
    {
        return $this->nomor.' · '.$this->judul;
    }
}
