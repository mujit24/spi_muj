{{-- SPI: unggah file Tindak Lanjut dari Google Sheets (.xlsx) per divisi --}}
<x-modal id="modalImport" size="md" icon="upload_file" title="Impor Tindak Lanjut dari Excel / Google Sheets" subtitle="Format TINDAK LANJUT SPI">
    <form action="{{ route('tindak-lanjut.import') }}" method="POST" enctype="multipart/form-data" class="space-y-space-md">
        @csrf
        <ol class="list-decimal ml-5 text-body-sm text-on-surface-variant space-y-1">
            <li>Buka sheet divisi di Google Sheets → <b>File → Download → Microsoft Excel (.xlsx)</b>.</li>
            <li>Pilih unit/divisi pemilik sheet tersebut, lalu unggah filenya.</li>
            <li>Kolom dibaca dari baris judul: No, User, Pemeriksaaan, Keterangan, Kondisi, Risiko, Rekomendasi, Tanggapan Auditee, Rencana Aksi, Waktu Pelaksanaan, Realisasi Auditee, Bukti/Link Realisasi, Waktu Realisasi, Catatan SPI, Verifikasi SPI.</li>
            <li>Aman diunggah ulang: baris yang sama (kondisi + rekomendasi) diperbarui, tidak dobel. Isian auditee di aplikasi tidak ditimpa.</li>
        </ol>
        <x-field label="Unit / divisi" name="unit_code" type="select" :value="$filter['unit'] !== 'all' ? $filter['unit'] : null"
                 :options="$units->pluck('name', 'code')->all()" required />
        <x-field label="Laporan sumber (opsional)" name="laporan_id" type="select"
                 :options="['' => '— tidak dipilih —'] + $laporanList->mapWithKeys(fn ($l) => [$l->id => $l->nomor.' · '.\Illuminate\Support\Str::limit($l->judul, 50)])->all()"
                 help="Semua baris dari file ini dihubungkan ke laporan tersebut." />
        <div>
            <label class="lbl" for="f_file">File .xlsx</label>
            <input id="f_file" type="file" name="file" accept=".xlsx,.xls" required class="text-body-sm">
            @error('file')<p class="err">{{ $message }}</p>@enderror
        </div>
        <div class="flex justify-end gap-2">
            <x-button variant="ghost" data-modal-close>Batal</x-button>
            <x-button type="submit" icon="upload">Impor</x-button>
        </div>
    </form>
</x-modal>
