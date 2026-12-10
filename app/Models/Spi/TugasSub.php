<?php

namespace App\Models\Spi;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Sub-tugas (checklist). Mencentang/menghapus sub-tugas memperbarui status selesai tugas induknya. */
class TugasSub extends Model
{
    protected $table = 'spi_tugas_sub';

    protected $fillable = ['tugas_id', 'judul', 'tenggat', 'selesai_at', 'selesai_oleh', 'urut'];

    protected $casts = ['tenggat' => 'date', 'selesai_at' => 'datetime'];

    protected static function booted(): void
    {
        static::saved(fn (TugasSub $s) => $s->tugas?->sinkronSelesai());
        static::deleted(fn (TugasSub $s) => $s->tugas?->sinkronSelesai());
    }

    public function tugas(): BelongsTo
    {
        return $this->belongsTo(Tugas::class, 'tugas_id');
    }

    public function oleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'selesai_oleh');
    }

    public function sisaHari(): ?int
    {
        return $this->tenggat ? (int) today()->diffInDays($this->tenggat, false) : null;
    }
}
