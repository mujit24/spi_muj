<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** SPI: tambah/ubah baris temuan & rekomendasi (resources/views/tindak_lanjut/_form.blade.php). */
class TindakLanjutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'SPI';
    }

    public function rules(): array
    {
        return [
            'unit_code' => ['required', 'exists:spi_units,code'],
            'penugasan_id' => ['nullable', 'exists:spi_penugasan,id'],
            'no_urut' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'laporan_id' => ['nullable', 'exists:spi_laporan,id'],
            'no_laporan' => ['nullable', 'string', 'max:150'],
            'user_pic' => ['nullable', 'string', 'max:150'],
            'pemeriksaan' => ['nullable', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:3000'],
            'temuan' => ['required', 'string', 'max:10000'],
            'uraian_risiko' => ['nullable', 'string', 'max:5000'],
            'rekomendasi' => ['required', 'string', 'max:10000'],
            'risiko' => ['nullable', Rule::in(config('spi.risiko'))],
            'waktu_pelaksanaan' => ['nullable', 'string', 'max:255'],
            'jatuh_tempo' => ['nullable', 'date'],
        ];
    }

    public function attributes(): array
    {
        return ['unit_code' => 'unit/auditee', 'temuan' => 'kondisi', 'uraian_risiko' => 'risiko', 'jatuh_tempo' => 'target selesai'];
    }
}
