<?php

namespace App\Models\Spi;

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

    protected $fillable = ['nomor', 'jenis', 'tanggal', 'judul', 'entitas', 'unit_code', 'penugasan_id', 'status', 'link', 'keterangan', 'tahun', 'created_by'];

    protected $casts = ['tanggal' => 'date'];

    protected static function booted(): void
    {
        static::saving(function (Laporan $l) {
            [, , $jenis, $thn] = NomorSpi::urai($l->nomor);
            $l->jenis = $l->jenis ?: $jenis;
            $l->tahun = $l->tahun ?: ($thn ?? config('spi.tahun'));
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

    /**
     * Rapikan link Google Drive yang ditempel pengguna menjadi link tampilan berkas.
     *   https://drive.google.com/open?id=ID&usp=drive_fs     → https://drive.google.com/file/d/ID/view
     *   https://drive.google.com/file/d/ID/edit?usp=sharing  → https://drive.google.com/file/d/ID/view
     *   https://drive.google.com/uc?id=ID&export=download    → https://drive.google.com/file/d/ID/view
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
