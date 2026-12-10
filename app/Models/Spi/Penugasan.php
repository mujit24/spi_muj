<?php

namespace App\Models\Spi;

use App\Services\Spi\RkatTautan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Penugasan extends Model
{
    protected $table = 'spi_penugasan';

    protected $fillable = [
        'uid', 'kode', 'kategori', 'sumber', 'judul', 'unit_code', 'tahun', 'triwulan',
        'mulai', 'selesai', 'real_selesai', 'ketua_id', 'hp', 'tahap', 'no_laporan', 'detail', 'rkat_id',
        'st_no', 'st_tgl', 'st_dasar', 'st_maksud', 'st_hari',
        'pka_no', 'pka_tgl', 'pka_template', 'pka_lingkup', 'pka_tujuan', 'pka_kriteria', 'pka_metode',
        'created_by', 'updated_by',
    ];

    protected $casts = [
        'mulai' => 'date',
        'selesai' => 'date',
        'real_selesai' => 'date',
        'st_tgl' => 'date',
        'pka_tgl' => 'date',
        'detail' => 'array',
        'pka_kriteria' => 'array',
        'pka_metode' => 'array',
    ];

    protected static function booted(): void
    {
        // kegiatan RKAT tahun itu ditebak dari judul (bila belum ada)
        static::saving(function (Penugasan $p) {
            if (! $p->rkat_id || $p->isDirty('tahun')) {
                $p->rkat_id = RkatTautan::tebak((int) $p->tahun, $p->judul);
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uid';
    }

    // ---------- relasi ----------
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_code', 'code');
    }

    public function rkat(): BelongsTo
    {
        return $this->belongsTo(Rkat::class, 'rkat_id');
    }

    public function ketua(): BelongsTo
    {
        return $this->belongsTo(TimAuditor::class, 'ketua_id');
    }

    public function anggota(): BelongsToMany
    {
        return $this->belongsToMany(TimAuditor::class, 'spi_penugasan_anggota', 'penugasan_id', 'tim_id')
            ->withPivot('urutan')->orderByPivot('urutan');
    }

    public function prosedur(): HasMany
    {
        return $this->hasMany(Prosedur::class, 'penugasan_id')->orderBy('urutan');
    }

    public function rekomendasi(): HasMany
    {
        return $this->hasMany(Rekomendasi::class, 'penugasan_id')->orderBy('kode');
    }

    /** Laporan hasil (LHA/LHR/LHE…) dari surat tugas ini. */
    public function laporan(): HasMany
    {
        return $this->hasMany(Laporan::class, 'penugasan_id')->orderBy('tanggal')->orderBy('nomor');
    }

    /** Nomor-nomor SPI (ST, PKA, laporan, surat) terkait penugasan ini. */
    public function nomor(): HasMany
    {
        return $this->hasMany(NomorSpi::class, 'penugasan_id')->orderBy('urut')->orderBy('sub');
    }

    // ---------- helper untuk view ----------
    /** Ketua lalu anggota (tanpa duplikasi) — urutan tabel tim di Surat Tugas/PKA. */
    public function timLengkap(): Collection
    {
        $tim = collect([$this->ketua])->filter();

        return $tim->concat($this->anggota->reject(fn ($a) => $a->id === $this->ketua_id))->values();
    }

    /** Info kategori dari config/spi_kategori.php (label, short, icon, fields, ...). */
    public function kat(): array
    {
        return config('spi_kategori.'.$this->kategori, ['label' => $this->kategori, 'short' => $this->kategori, 'icon' => 'help', 'fields' => [], 'rekomendasi' => true, 'output' => '-', 'grup' => '-']);
    }

    public function progres(): int
    {
        return config('spi.tahap_style.'.$this->tahap.'.p', 0);
    }

    public function dokumenLengkap(): bool
    {
        return $this->st_no && $this->pka_no && $this->prosedur()->exists();
    }

    // ---------- scope ----------
    public function scopeTahunIni(Builder $q): Builder
    {
        return $q->where('tahun', config('spi.tahun'));
    }

    /** Filter dari query string halaman PKAT: kat, tw, unit, jenis, q. */
    public function scopeFilter(Builder $q, array $f): Builder
    {
        return $q
            ->when(($f['kat'] ?? 'all') !== 'all', fn ($q) => $q->where('kategori', $f['kat']))
            ->when(($f['tw'] ?? 'all') !== 'all', fn ($q) => $q->where('triwulan', (int) $f['tw']))
            ->when(($f['unit'] ?? 'all') !== 'all', fn ($q) => $q->where('unit_code', $f['unit']))
            ->when(($f['jenis'] ?? 'all') !== 'all', fn ($q) => $q->where('sumber', $f['jenis']))
            ->when(! empty($f['q']), fn ($q) => $q->where(fn ($w) => $w->where('judul', 'like', '%'.$f['q'].'%')->orWhere('kode', 'like', '%'.$f['q'].'%')));
    }
}
