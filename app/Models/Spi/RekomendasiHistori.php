<?php

namespace App\Models\Spi;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RekomendasiHistori extends Model
{
    protected $table = 'spi_rekomendasi_histori';

    protected $fillable = ['rekomendasi_id', 'tanggal', 'oleh', 'user_id', 'aksi', 'catatan', 'bukti'];

    protected $casts = ['tanggal' => 'date'];

    public function rekomendasi(): BelongsTo
    {
        return $this->belongsTo(Rekomendasi::class, 'rekomendasi_id');
    }
}
