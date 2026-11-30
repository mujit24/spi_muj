{{-- Modal unduhan dokumen per pemeriksaan: Surat Tugas, PKA (PDF/Excel), KKP (Excel) --}}
@use('App\Services\Spi\Fmt')
@php
    $docs = [
        ['st', 'Surat Tugas', 'description', ['pdf', 'xlsx'], 'Format surat tugas SPI MUJ: dasar penugasan, tabel tim (NIK, nama, jabatan), jangka waktu hari kerja, blok tanda tangan.'],
        ['pka', 'Program Kerja Audit', 'assignment', ['pdf', 'xlsx'], 'Konsep PKA: identitas kegiatan, kriteria, prosedur audit 1.x dengan Reff KKP, metode audit 2.x, persetujuan Kepala SPI.'],
        ['kkp', 'Kertas Kerja Pemeriksaan', 'table_view', ['xlsx'], 'Excel/Google Sheets: Indeks, DPD, satu sheet per KKP (langkah, bukti, kriteria, kondisi, sebab, akibat, kesimpulan) dan Ringkasan Temuan.'],
    ];
    $url = fn ($k, $f) => $k === 'kkp' ? route('dokumen.kkp', $p) : route('dokumen.'.$k, [$p, $f]);
@endphp

<x-modal id="modalDokumen" size="md" :icon="session('bukaDokumen') ? 'task_alt' : 'folder_open'" :open="(bool) session('bukaDokumen')"
         :subtitle="(session('bukaDokumen') ? 'Penugasan terdaftar' : 'Dokumen penugasan').' · '.$p->kode" :title="$p->judul">
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-1 text-body-sm mb-space-md">
        @foreach ([
            ['No. Surat Tugas', $p->st_no ?: '–'], ['No. PKA', $p->pka_no ?: '–'],
            ['Tim', $p->timLengkap()->pluck('nama')->implode(', ') ?: '–'],
            ['Jangka waktu', ($p->st_hari ?: '–').' hari kerja · '.Fmt::tglPanjang($p->mulai).' s.d. '.Fmt::tglPanjang($p->selesai)],
        ] as [$k, $v])
            <div class="flex justify-between gap-3 border-b border-surface-container-high py-1.5"><span class="text-on-surface-variant">{{ $k }}</span><b class="text-right">{{ $v }}</b></div>
        @endforeach
    </div>

    <div class="space-y-2">
        @foreach ($docs as [$k, $label, $icon, $formats, $desc])
            <div class="flex items-center gap-3 bg-surface-container-low rounded-2xl p-3">
                <div class="w-10 h-10 rounded-xl bg-surface-container-highest grid place-items-center shrink-0"><x-icon :name="$icon" class="text-[20px]" /></div>
                <div class="flex-1 min-w-0"><div class="text-title-sm">{{ $label }}</div><div class="text-body-sm text-on-surface-variant">{{ $desc }}</div></div>
                <div class="shrink-0 flex flex-col sm:flex-row gap-1.5">
                    @foreach ($formats as $f)
                        <x-button size="sm" :variant="$f === 'pdf' ? 'primary' : 'success'" :icon="$f === 'pdf' ? 'picture_as_pdf' : 'grid_on'" :href="$url($k, $f)">{{ $f === 'pdf' ? 'PDF' : 'Excel / GSheet' }}</x-button>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    <p class="text-body-sm text-on-surface-variant mt-space-md">
        <x-icon name="info" class="text-[16px]" /> Tanda tangan dibubuhkan setelah dicetak/TTE. Isi dokumen mengikuti data penugasan — ubah lewat <b>Edit penugasan</b> lalu unduh ulang.
        File Excel bisa dibuka langsung di Google Sheets (unggah ke Drive → Buka dengan Google Spreadsheet).
    </p>
</x-modal>
