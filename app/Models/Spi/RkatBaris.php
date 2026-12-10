<?php

namespace App\Models\Spi;

use App\Services\Spi\Fmt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Rencana satu kegiatan RKAT untuk satu entitas + realisasi bulanannya.
 *
 * Satuan "%" (mis. "% Berdasarkan Permintaan"): realisasi diisi sebagai posisi capaian (%) s.d. bulan itu,
 * jadi realisasi kumulatif = isian terakhir. Satuan lain (Kegiatan, Entitas, …): realisasi per bulan dijumlahkan.
 */
class RkatBaris extends Model
{
    protected $table = 'spi_rkat_baris';

    protected $fillable = ['rkat_id', 'entitas', 'auditee', 'pic', 'anggaran', 'anggaran_ket', 'durasi_hari', 'waktu',
        'bulan_mulai', 'bulan_selesai', 'satuan', 'target', 'catatan', 'urut'];

    protected function casts(): array
    {
        return ['target' => 'float', 'anggaran' => 'integer', 'durasi_hari' => 'integer', 'bulan_mulai' => 'integer', 'bulan_selesai' => 'integer'];
    }

    public function rkat(): BelongsTo
    {
        return $this->belongsTo(Rkat::class, 'rkat_id');
    }

    public function realisasi(): HasMany
    {
        return $this->hasMany(RkatRealisasi::class, 'baris_id')->orderBy('bulan');
    }

    /** Tebak bulan mulai-selesai dari teks waktu ("Semester I", "Desember", …). */
    public static function bulanDariWaktu(?string $waktu): array
    {
        $w = mb_strtolower(trim((string) $waktu));
        foreach (config('spi.rkat_waktu') as $pola => $rentang) {
            if (str_contains($w, $pola)) {
                return $rentang;
            }
        }
        foreach (Fmt::BULAN as $i => $b) {
            if (str_contains($w, mb_strtolower($b))) {
                return [$i + 1, $i + 1];
            }
        }

        return [1, 12];
    }

    public function persen(): bool
    {
        return str_starts_with(trim((string) $this->satuan), '%');
    }

    public function direncanakan(int $bulan): bool
    {
        return $bulan >= $this->bulan_mulai && $bulan <= $this->bulan_selesai;
    }

    /** Isian realisasi bulan tertentu (atau null). */
    public function isian(int $bulan): ?RkatRealisasi
    {
        return $this->realisasi->firstWhere('bulan', $bulan);
    }

    /** Realisasi kumulatif s.d. bulan. */
    public function realisasiSampai(int $bulan): float
    {
        $r = $this->realisasi->where('bulan', '<=', $bulan);

        return (float) ($this->persen() ? ($r->sortBy('bulan')->last()?->jumlah ?? 0) : $r->sum('jumlah'));
    }

    /**
     * Target kumulatif yang seharusnya tercapai s.d. bulan (rencana).
     * Dibagi rata sepanjang rentang bulan dan dibulatkan ke bawah: 4 kegiatan "Setiap Triwulan" → 1 di Maret, 2 di Juni, …
     */
    public function targetSampai(int $bulan): float
    {
        if ($this->persen()) {
            return $bulan >= $this->bulan_mulai ? $this->target : 0;
        }
        if ($bulan < $this->bulan_mulai) {
            return 0;
        }
        if ($bulan >= $this->bulan_selesai) {
            return $this->target;
        }
        $span = $this->bulan_selesai - $this->bulan_mulai + 1;

        return floor(($bulan - $this->bulan_mulai + 1) * $this->target / $span);
    }

    /** Capaian s.d. bulan terhadap target tahunan (%), maks. 100. */
    public function capaian(int $bulan): int
    {
        if ($this->target <= 0) {
            return 0;
        }

        return (int) min(100, round($this->realisasiSampai($bulan) / $this->target * 100));
    }

    /** Biaya realisasi s.d. bulan. */
    public function biayaSampai(int $bulan): int
    {
        return (int) $this->realisasi->where('bulan', '<=', $bulan)->sum('biaya');
    }

    /** Status s.d. bulan: SELESAI bila target tercapai, selain itu status isian terakhir (bawaan BELUM; ada realisasi → BERJALAN). */
    public function statusSampai(int $bulan): string
    {
        if ($this->target > 0 && $this->realisasiSampai($bulan) >= $this->target) {
            return 'SELESAI';
        }
        $akhir = $this->realisasi->where('bulan', '<=', $bulan)->sortBy('bulan')->last();
        $s = $akhir?->status ?? 'BELUM';

        return $s === 'BELUM' && $this->realisasiSampai($bulan) > 0 ? 'BERJALAN' : $s;
    }

    /** Tertinggal dari jadwal: realisasi < target kumulatif rencana. Satuan % (berdasarkan permintaan) tidak dinilai. */
    public function tertinggal(int $bulan): bool
    {
        return ! $this->persen() && $this->realisasiSampai($bulan) < $this->targetSampai($bulan);
    }

    public function anggaranTeks(): string
    {
        return $this->anggaran ? number_format($this->anggaran, 0, ',', '.') : (string) $this->anggaran_ket;
    }

    public static function angka(float|int|null $n): string
    {
        $n = (float) $n;

        return fmod($n, 1) == 0 ? number_format($n, 0, ',', '.') : rtrim(rtrim(number_format($n, 2, ',', '.'), '0'), ',');
    }
}
