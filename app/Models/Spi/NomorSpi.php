<?php

namespace App\Models\Spi;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Register Nomor SPI (sheet "8. Nomor SPI").
 * Semua surat SPI memakai SATU urutan nomor per tahun: 055/ST, 056/PKA, 067/LHA, …
 */
class NomorSpi extends Model
{
    protected $table = 'spi_nomor';

    protected $fillable = ['nomor', 'urut', 'sub', 'kategori', 'tanggal', 'entitas', 'keterangan', 'status', 'tahun', 'penugasan_id', 'created_by'];

    protected $casts = ['tanggal' => 'date'];

    protected static function booted(): void
    {
        static::saving(function (NomorSpi $n) {
            $n->nomor = trim($n->nomor);
            [$urut, $sub, $kat, $thn] = self::urai($n->nomor);
            $n->urut = $urut;
            $n->sub = $sub;
            $n->kategori = $n->kategori ?: $kat;
            $n->tahun = $n->tahun ?: ($thn ?? config('spi.tahun'));
        });
    }

    /** "077.1/PKA/SPI/MUJ/X/2026" → [77, '.1', 'PKA', 2026] */
    public static function urai(string $nomor): array
    {
        $bag = array_map('trim', explode('/', trim($nomor)));
        preg_match('/^(\d+)(\.\d+)?/', $bag[0] ?? '', $m);
        $tahun = null;
        foreach (array_reverse($bag) as $b) {
            if (preg_match('/^(20\d{2})$/', $b)) {
                $tahun = (int) $b;
                break;
            }
        }

        return [(int) ($m[1] ?? 0), $m[2] ?? null, strtoupper($bag[1] ?? ''), $tahun];
    }

    public function penugasan(): BelongsTo
    {
        return $this->belongsTo(Penugasan::class, 'penugasan_id');
    }

    public function scopeTahunIni(Builder $q): Builder
    {
        return $q->where('tahun', config('spi.tahun'));
    }

    /** Nomor urut terakhir yang terpakai di register tahun berjalan. */
    public static function terakhir(): int
    {
        return (int) static::query()->tahunIni()->max('urut');
    }

    /** Nomor urut berikutnya (+$lompat untuk nomor kedua dst. dalam satu penugasan, mis. PKA = ST + 1). */
    public static function berikutnya(int $lompat = 0): int
    {
        return static::terakhir() + 1 + $lompat;
    }

    /**
     * Catat/perbarui nomor di register (dipanggil saat penugasan/laporan disimpan).
     * Nomor kosong diabaikan.
     */
    public static function catat(?string $nomor, array $data): ?self
    {
        if (blank($nomor)) {
            return null;
        }

        return static::query()->updateOrCreate(['nomor' => trim($nomor)], array_filter($data, fn ($v) => $v !== null));
    }
}
