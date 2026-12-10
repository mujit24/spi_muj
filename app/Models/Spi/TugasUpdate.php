<?php

namespace App\Models\Spi;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Riwayat update progres pekerjaan sebuah tugas (persentase saat itu + catatan). */
class TugasUpdate extends Model
{
    protected $table = 'spi_tugas_update';

    protected $fillable = ['tugas_id', 'user_id', 'progres', 'catatan'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
