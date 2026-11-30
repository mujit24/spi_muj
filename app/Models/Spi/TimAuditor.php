<?php

namespace App\Models\Spi;

use Illuminate\Database\Eloquent\Model;

class TimAuditor extends Model
{
    protected $table = 'spi_tim';

    protected $fillable = ['kode', 'nik', 'nama', 'jabatan', 'is_kepala', 'aktif'];

    protected $casts = ['is_kepala' => 'boolean', 'aktif' => 'boolean'];

}
