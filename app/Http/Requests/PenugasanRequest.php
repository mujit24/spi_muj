<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi form penugasan (resources/views/penugasan/_form.blade.php).
 * Kolom ST/PKA boleh kosong — akan diisi otomatis oleh DokumenDefault.
 */
class PenugasanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'SPI';
    }

    /** Ubah textarea "satu per baris" menjadi array sebelum validasi. */
    protected function prepareForValidation(): void
    {
        $baris = fn ($s) => array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) $s))));

        $prosedur = [];
        foreach ((array) $this->input('prosedur', []) as $x) {
            if (trim($x['judul'] ?? '') === '') {
                continue;
            }
            $prosedur[] = [
                'judul' => trim($x['judul']),
                'uraian' => trim($x['uraian'] ?? ''),
                // format per baris: "langkah | dokumen bukti"
                'langkah' => array_map(function ($l) {
                    [$t, $d] = array_pad(explode('|', $l, 2), 2, '');

                    return ['t' => trim($t), 'd' => trim($d)];
                }, $baris($x['langkah'] ?? '')),
            ];
        }

        $this->merge([
            'pka_kriteria' => $baris($this->input('pka_kriteria')),
            'prosedur' => $prosedur,
            'anggota' => array_values((array) $this->input('anggota', [])),
            'det' => array_map(fn ($v) => is_string($v) ? trim($v) : $v, (array) $this->input('det', [])),
        ]);
    }

    public function rules(): array
    {
        return [
            'kat' => ['required', Rule::in(array_keys(config('spi.kategori')))],
            'sumber' => ['required', Rule::in(['PKAT', 'Non-PKAT'])],
            'judul' => ['required', 'string', 'max:500'],
            'unit' => ['required', 'exists:spi_units,code'],
            'tw' => ['required', 'integer', 'between:1,4'],
            'mulai' => ['required', 'date'],
            'selesai' => ['required', 'date', 'after_or_equal:mulai'],
            'ketua' => ['required', 'exists:spi_tim,kode'],
            'anggota' => ['array'],
            'anggota.*' => ['string', 'exists:spi_tim,kode'],
            'hp' => ['required', 'integer', 'min:1', 'max:9999'],
            'tahap' => ['required', Rule::in(array_keys(config('spi.tahap')))],
            'no_laporan' => ['nullable', 'string', 'max:100'],
            'det' => ['array'],
            'det.*' => ['nullable', 'string', 'max:5000'],

            'st_no' => ['nullable', 'string', 'max:100'],
            'st_tgl' => ['nullable', 'date'],
            'st_dasar' => ['nullable', 'string', 'max:5000'],
            'st_maksud' => ['nullable', 'string', 'max:3000'],
            'st_hari' => ['nullable', 'integer', 'min:1', 'max:365'],

            'pka_no' => ['nullable', 'string', 'max:100'],
            'pka_tgl' => ['nullable', 'date'],
            'pka_tpl' => ['nullable', Rule::in(config('spi.template_prosedur'))],
            'pka_lingkup' => ['nullable', 'string', 'max:2000'],
            'pka_tujuan' => ['nullable', 'string', 'max:3000'],
            'pka_kriteria' => ['array'],
            'pka_kriteria.*' => ['string', 'max:1000'],
            'pka_metode' => ['array'],
            'pka_metode.*' => [Rule::in(array_keys(config('spi.metode')))],

            'prosedur' => ['required', 'array', 'min:1', 'max:30'],
            'prosedur.*.judul' => ['required', 'string', 'max:300'],
            'prosedur.*.uraian' => ['nullable', 'string', 'max:2000'],
            'prosedur.*.langkah' => ['array', 'max:50'],
            'prosedur.*.langkah.*.t' => ['required', 'string', 'max:1000'],
            'prosedur.*.langkah.*.d' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'selesai.after_or_equal' => 'Tanggal selesai harus setelah tanggal mulai.',
            'prosedur.required' => 'Isi minimal satu prosedur audit.',
            'prosedur.min' => 'Isi minimal satu prosedur audit.',
        ];
    }

    public function attributes(): array
    {
        return ['judul' => 'judul penugasan', 'unit' => 'objek/auditee', 'ketua' => 'ketua tim', 'mulai' => 'rencana mulai', 'selesai' => 'rencana selesai'];
    }
}
