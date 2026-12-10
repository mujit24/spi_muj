<?php

namespace App\Models\Spi;

use App\Services\Spi\Fmt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Realisasi satu baris RKAT pada satu bulan. */
class RkatRealisasi extends Model
{
    protected $table = 'spi_rkat_realisasi';

    protected $fillable = ['baris_id', 'bulan', 'jumlah', 'biaya', 'status', 'keterangan', 'link', 'updated_by'];

    protected function casts(): array
    {
        return ['jumlah' => 'float', 'biaya' => 'integer', 'bulan' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saving(fn (self $r) => $r->link = Fmt::rapikanLink($r->link));
    }

    public function baris(): BelongsTo
    {
        return $this->belongsTo(RkatBaris::class, 'baris_id');
    }
}
