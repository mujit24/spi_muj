<?php

namespace App\Models\Spi;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Agenda kerja SPI (to-do list).
 * Progres = sub-tugas selesai / semua sub-tugas. Tugas otomatis "Selesai" saat semua sub-tugas dicentang.
 * Tanpa sub-tugas: progres diisi manual lewat "Update progres" (100% = selesai) atau tombol "Tandai selesai".
 */
class Tugas extends Model
{
    protected $table = 'spi_tugas';

    protected $fillable = ['judul', 'deskripsi', 'kategori', 'prioritas', 'tahap', 'urut', 'pic_id', 'penugasan_id', 'mulai', 'tenggat', 'ingatkan_hari', 'progres_manual', 'selesai_at', 'created_by'];

    protected $casts = ['mulai' => 'date', 'tenggat' => 'date', 'selesai_at' => 'datetime', 'ingatkan_hari' => 'integer', 'progres_manual' => 'integer'];

    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_id');
    }

    public function penugasan(): BelongsTo
    {
        return $this->belongsTo(Penugasan::class, 'penugasan_id');
    }

    public function sub(): HasMany
    {
        return $this->hasMany(TugasSub::class, 'tugas_id')->orderBy('urut')->orderBy('id');
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(TugasDokumen::class, 'tugas_id')->latest('id');
    }

    public function updates(): HasMany
    {
        return $this->hasMany(TugasUpdate::class, 'tugas_id')->latest('id');
    }

    /** Kolom papan: todo | progres | selesai */
    public const KOLOM_PAPAN = ['todo' => 'To Do', 'progres' => 'Dikerjakan', 'selesai' => 'Selesai'];

    public function kolomPapan(): string
    {
        return $this->selesai() ? 'selesai' : ($this->tahap === 'progres' ? 'progres' : 'todo');
    }

    /** Catat riwayat update progres (persentase saat ini + catatan). Progres > 0 di kolom To Do → pindah ke Dikerjakan. */
    public function catatUpdate(?int $userId, ?string $catatan): TugasUpdate
    {
        $this->unsetRelation('sub');
        if (! $this->selesai() && $this->tahap !== 'progres' && $this->progres() > 0) {
            $this->forceFill(['tahap' => 'progres'])->saveQuietly();
        }

        return $this->updates()->create(['user_id' => $userId, 'progres' => $this->progres(), 'catatan' => $catatan]);
    }

    public function scopeAktif(Builder $q): Builder
    {
        return $q->whereNull('selesai_at');
    }

    // ---------- progres & status ----------

    public function selesai(): bool
    {
        return $this->selesai_at !== null;
    }

    /** Persentase 0–100 dari sub-tugas yang sudah dicentang. */
    public function progres(): int
    {
        $sub = $this->sub;
        if ($sub->isEmpty()) {
            return $this->selesai() ? 100 : min(99, (int) $this->progres_manual);
        }

        return (int) round($sub->whereNotNull('selesai_at')->count() / $sub->count() * 100);
    }

    /** Sisa hari ke tenggat (negatif = terlambat). */
    public function sisaHari(): int
    {
        return (int) today()->diffInDays($this->tenggat, false);
    }

    /**
     * Status tampilan: [kode, label, kelas warna].
     * Selesai · Terlambat · Hari ini · Segera (dalam masa pengingat) · Berjalan · Belum mulai
     */
    public function status(): array
    {
        $sisa = $this->sisaHari();

        return match (true) {
            $this->selesai() => ['selesai', 'Selesai', 'bg-tertiary-container/40 text-tertiary'],
            $sisa < 0 => ['terlambat', 'Terlambat '.abs($sisa).' hari', 'bg-error-container/70 text-error'],
            $sisa === 0 => ['hari_ini', 'Tenggat hari ini', 'bg-error-container/50 text-error'],
            $sisa <= $this->ingatkan_hari => ['segera', 'H-'.$sisa, 'bg-primary-container/70 text-on-primary-fixed'],
            $this->mulai->isFuture() => ['belum', 'Belum mulai', 'bg-surface-container-high text-on-surface-variant'],
            default => ['berjalan', 'Berjalan · H-'.$sisa, 'bg-secondary-container/50 text-on-surface'],
        };
    }

    public function perluDiingat(): bool
    {
        return ! $this->selesai() && $this->sisaHari() <= $this->ingatkan_hari;
    }

    /** Tugas dengan sub-tugas: selesai otomatis bila semua sub-tugas dicentang, dibuka lagi bila ada yang dibatalkan. */
    public function sinkronSelesai(): void
    {
        $sub = $this->sub()->get();
        if ($sub->isEmpty()) {
            return;
        }
        $semua = $sub->every(fn ($s) => $s->selesai_at !== null);
        if ($semua && ! $this->selesai_at) {
            $this->selesai_at = now();
        } elseif (! $semua && $this->selesai_at) {
            $this->selesai_at = null;
        }
        $this->saveQuietly();
        $this->unsetRelation('sub');
    }

    /**
     * Daftar pengingat: tugas & sub-tugas belum selesai yang sudah masuk masa pengingat (H-n) atau terlambat.
     * Dipakai di sidebar (angka), dashboard, dan halaman Agenda Kerja.
     *
     * @return Collection<int, array{tugas: Tugas, sub: ?TugasSub, judul: string, tenggat: Carbon, sisa: int}>
     */
    public static function pengingat(): Collection
    {
        $hasil = collect();
        foreach (static::query()->aktif()->with(['sub', 'pic'])->get() as $t) {
            $tugasDiingat = $t->perluDiingat();
            if ($tugasDiingat) {
                $hasil->push(['tugas' => $t, 'sub' => null, 'judul' => $t->judul, 'tenggat' => $t->tenggat, 'sisa' => $t->sisaHari()]);
            }
            foreach ($t->sub as $s) {
                // sub-tugas dengan tenggat sendiri; yang tenggatnya sama dengan tugas tidak diulang
                if (! $s->selesai_at && $s->tenggat && $s->sisaHari() <= $t->ingatkan_hari
                    && ! ($tugasDiingat && $s->tenggat->isSameDay($t->tenggat))) {
                    $hasil->push(['tugas' => $t, 'sub' => $s, 'judul' => $s->judul, 'tenggat' => $s->tenggat, 'sisa' => $s->sisaHari()]);
                }
            }
        }

        return $hasil->sortBy(fn ($r) => $r['tenggat']->timestamp)->values();
    }

    /** Jumlah pengingat untuk angka di menu (dihitung sekali per request). */
    public static function jumlahPengingat(): int
    {
        $attr = request()->attributes;
        if (! $attr->has('spi.tugas.pengingat')) {
            $attr->set('spi.tugas.pengingat', static::pengingat()->count());
        }

        return $attr->get('spi.tugas.pengingat');
    }
}
