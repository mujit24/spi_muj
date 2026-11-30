<?php

namespace App\Models\Spi;

use Illuminate\Database\Eloquent\Model;

class Unit extends Model
{
    protected $table = 'spi_units';
    protected $primaryKey = 'code';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = ['code', 'name', 'type', 'aktif'];

    protected $casts = ['aktif' => 'boolean'];

}
