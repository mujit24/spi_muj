<?php

namespace App\Models\Spi;

use Illuminate\Database\Eloquent\Model;

/** Narasi laporan bulanan pelaksanaan RKAT per entitas (GROUP / HOLDING / MUJI / ENM). */
class RkatLaporan extends Model
{
    protected $table = 'spi_rkat_laporan';

    protected $fillable = ['tahun', 'bulan', 'entitas', 'pengantar', 'kendala', 'rencana', 'ttd_nama', 'ttd_jabatan'];
}
