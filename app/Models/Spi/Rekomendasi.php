<?php

namespace App\Models\Spi;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu baris Tindak Lanjut SPI (format Google Sheets "TINDAK LANJUT SPI 26").
 *
 *  Kolom sheet            → atribut
 *  No                     → no_urut
 *  No. Laporan            → laporan_id (tabel spi_laporan) / no_laporan (teks cadangan)
 *  User                   → user_pic (unit utama: unit_code)
 *  Pemeriksaan            → pemeriksaan
 *  Keterangan             → keterangan
 *  Kondisi                → temuan
 *  Risiko                 → uraian_risiko   (level Tinggi/Sedang/Rendah: risiko, opsional)
 *  Rekomendasi            → rekomendasi
 *  Tanggapan Auditee      → tanggapan        ┐
 *  Rencana Aksi           → rencana_aksi     │
 *  Waktu Pelaksanaan      → waktu_pelaksanaan│ diisi auditee
 *  Realisasi Auditee      → realisasi        │
 *  Bukti/Link Realisasi   → bukti_link       │
 *  Waktu Realisasi        → waktu_realisasi  ┘
 *  Catatan SPI            → catatan_spi      ┐ diisi SPI
 *  Verifikasi SPI         → status           ┘
 */
class Rekomendasi extends Model
{
    protected $table = 'spi_rekomendasi';

    protected $fillable = [
        'kode', 'no_urut', 'no_laporan', 'penugasan_id', 'laporan_id', 'unit_code', 'user_pic', 'pemeriksaan', 'keterangan',
        'temuan', 'uraian_risiko', 'rekomendasi', 'risiko', 'jatuh_tempo',
        'tanggapan', 'rencana_aksi', 'waktu_pelaksanaan', 'realisasi', 'bukti_link', 'waktu_realisasi',
        'catatan_spi', 'status', 'created_by', 'diperbarui_auditee_at', 'sidik',
    ];

    protected $casts = [
        'jatuh_tempo' => 'date',
        'waktu_realisasi' => 'date',
        'diperbarui_auditee_at' => 'datetime',
    ];

    public const SELESAI = ['S', 'TPTD'];

    /** Kolom yang boleh diubah auditee. */
    public const KOLOM_AUDITEE = ['tanggapan', 'rencana_aksi', 'waktu_pelaksanaan', 'realisasi', 'bukti_link', 'waktu_realisasi'];

    protected static function booted(): void
    {
        static::saving(function (Rekomendasi $r) {
            $r->sidik = self::hitungSidik($r->unit_code, $r->temuan, $r->rekomendasi);
        });
    }

    public static function hitungSidik(?string $unit, ?string $kondisi, ?string $rekomendasi): string
    {
        $norm = fn ($s) => mb_strtolower(preg_replace('/\s+/u', ' ', trim((string) $s)));

        return sha1($unit.'|'.$norm($kondisi).'|'.$norm($rekomendasi));
    }

    public function getRouteKeyName(): string
    {
        return 'kode';
    }

    public function penugasan(): BelongsTo
    {
        return $this->belongsTo(Penugasan::class, 'penugasan_id');
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(Laporan::class, 'laporan_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_code', 'code');
    }

    public function histori(): HasMany
    {
        return $this->hasMany(RekomendasiHistori::class, 'rekomendasi_id')->orderBy('tanggal')->orderBy('id');
    }

    public function selesai(): bool
    {
        return in_array($this->status, self::SELESAI, true);
    }

    public function lewatTempo(): bool
    {
        return ! $this->selesai() && $this->jatuh_tempo && $this->jatuh_tempo->lt(today());
    }

    public function sisaHari(): ?int
    {
        return $this->jatuh_tempo ? (int) today()->diffInDays($this->jatuh_tempo, false) : null;
    }

    /** Judul singkat temuan = kalimat pertama kondisi (sheet memakai pola "Judul. Uraian…"). */
    public function judul(): string
    {
        // lewati baris kosong & baris berisi nama file lampiran ("IK Performance Appraisal.pdf")
        $baris = array_values(array_filter(array_map('trim', preg_split('/\n/u', (string) $this->temuan)),
            fn ($l) => $l !== '' && ! preg_match('/\.(pdf|xlsx?|docx?|pptx?)\s*$/iu', $l)));
        $t = $baris[0] ?? trim((string) $this->temuan);
        $pertama = preg_split('/(?<=\.)\s/u', $t, 2)[0] ?? $t;

        return mb_strlen($pertama) > 120 ? mb_substr($pertama, 0, 117).'…' : rtrim($pertama, '.');
    }

    /** No. laporan: dari kolom sendiri, atau nomor laporan penugasan terkait. */
    public function nomorLaporan(): ?string
    {
        return $this->laporan?->nomor ?: ($this->no_laporan ?: $this->penugasan?->no_laporan);
    }

    /** Nama pemeriksaan: dari kolom pemeriksaan, atau judul penugasan bila dicatat dari aplikasi. */
    public function namaPemeriksaan(): string
    {
        return $this->pemeriksaan ?: ($this->penugasan?->judul ?? '-');
    }

    /** Auditee sudah mengisi tanggapan/realisasi? */
    public function sudahDitanggapi(): bool
    {
        return filled($this->tanggapan) || filled($this->realisasi);
    }

    // ---------- scope ----------
    /** Auditee hanya melihat rekomendasi unitnya. */
    public function scopeTerlihatOleh(Builder $q, $user): Builder
    {
        return $user->role === 'AUDITEE' ? $q->where('unit_code', $user->unit_code) : $q;
    }

    public function scopeLewatTempo(Builder $q): Builder
    {
        return $q->whereNotIn('status', self::SELESAI)->whereNotNull('jatuh_tempo')->whereDate('jatuh_tempo', '<', today());
    }

    public static function kodeBaru(): string
    {
        $n = (int) static::query()->pluck('kode')->map(fn ($k) => (int) substr($k, 1))->max();

        return 'R'.str_pad((string) ($n + 1), 3, '0', STR_PAD_LEFT);
    }
}
