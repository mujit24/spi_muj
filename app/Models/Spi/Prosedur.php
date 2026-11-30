<?php

namespace App\Models\Spi;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Prosedur extends Model
{
    protected $table = 'spi_prosedur';

    protected $fillable = ['penugasan_id', 'urutan', 'judul', 'uraian', 'langkah'];

    protected $casts = ['langkah' => 'array'];

    public function penugasan(): BelongsTo
    {
        return $this->belongsTo(Penugasan::class, 'penugasan_id');
    }
}
