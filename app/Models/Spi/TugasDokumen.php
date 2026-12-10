<?php

namespace App\Models\Spi;

use App\Models\User;
use App\Services\Spi\Fmt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Dokumen tugas (laporan, notulen, BA, …) — disimpan sebagai link saja, tanpa upload berkas. */
class TugasDokumen extends Model
{
    protected $table = 'spi_tugas_dokumen';

    protected $fillable = ['tugas_id', 'jenis', 'judul', 'link', 'created_by'];

    protected static function booted(): void
    {
        static::saving(fn (TugasDokumen $d) => $d->link = Fmt::rapikanLink($d->link));
    }

    public function tugas(): BelongsTo
    {
        return $this->belongsTo(Tugas::class, 'tugas_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function ikon(): string
    {
        return match (true) {
            str_contains($this->link, 'docs.google.com/spreadsheets') => 'table_view',
            str_contains($this->link, 'docs.google.com/presentation') => 'slideshow',
            str_contains($this->link, 'drive.google.com/drive/folders') => 'folder',
            default => ['Notulen' => 'edit_note', 'Berita Acara' => 'gavel', 'Bahan Paparan' => 'slideshow', 'Surat / Memo' => 'mail'][$this->jenis] ?? 'description',
        };
    }
}
