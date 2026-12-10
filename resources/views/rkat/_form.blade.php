{{--
    Form kegiatan RKAT + baris rencana per entitas. Variabel: $k (Rkat, relasi baris), $action, $method, $submit.
    Bulan mulai/selesai kosong → ditebak dari teks waktu (Semester I = Jan–Jun, dst.).
--}}
@php
    $baris = old('baris', $k->baris->map(fn ($b) => $b->only(['id', 'entitas', 'auditee', 'pic', 'anggaran', 'anggaran_ket', 'durasi_hari', 'waktu', 'bulan_mulai', 'bulan_selesai', 'satuan', 'target', 'catatan']))->all());
@endphp

<form method="POST" action="{{ $action }}" class="space-y-space-md">
    @csrf
    @if ($method !== 'POST') @method($method) @endif

    <x-card padding="lg" title="Kegiatan">
        <div class="grid grid-cols-1 sm:grid-cols-6 gap-4">
            <x-field label="Tahun RKAT" name="tahun" type="number" :value="$k->tahun" wrap="sm:col-span-1" required />
            <x-field label="No" name="no" :value="$k->no" wrap="sm:col-span-1" placeholder="mis. 17" />
            <x-field label="Nama kegiatan" name="nama_kegiatan" :value="$k->nama_kegiatan" wrap="sm:col-span-4" required placeholder="mis. Reviu atas Laporan Keuangan" />
            <x-field label="Nama risiko" name="nama_risiko" :value="$k->nama_risiko" wrap="sm:col-span-2" placeholder="Operasional / Keuangan / Hukum / Strategic" list="rkat-risiko" />
            <x-field label="Tujuan kegiatan" name="tujuan" type="textarea" rows="2" :value="$k->tujuan" wrap="sm:col-span-4" />
            <x-field label="Output kegiatan" name="output" type="textarea" rows="2" :value="$k->output" wrap="sm:col-span-6" />
        </div>
        <datalist id="rkat-risiko">
            @foreach (['Operasional', 'Keuangan', 'Hukum, Keuangan, dan Operasional', 'Operasional dan Keuangan', 'Operasional dan Strategic'] as $r)<option value="{{ $r }}">@endforeach
        </datalist>
    </x-card>

    <x-card padding="lg" title="Rencana per entitas" subtitle="Satu baris untuk tiap entitas pelaksana: MUJ Holding (SPI MUJ), MUJI, ENM">
        @error('baris')<p class="err mb-3">{{ $message }}</p>@enderror
        <div id="rkat-baris" class="space-y-3">
            @foreach ($baris as $i => $b)
                @include('rkat._form_baris', ['i' => $i, 'b' => $b])
            @endforeach
        </div>
        <template id="rkat-baris-template">
            @include('rkat._form_baris', ['i' => '__i__', 'b' => ['entitas' => 'MUJI', 'pic' => 'SPI MUJI', 'target' => 1, 'satuan' => 'Kegiatan', 'anggaran_ket' => 'RKA MUJI']])
        </template>
        <x-button variant="secondary" icon="add" class="mt-3" data-tambah-rkat>Tambah baris entitas</x-button>
        <datalist id="rkat-waktu">
            @foreach (['Semester I', 'Semester II', 'Semester I dan Semester II', 'Sepanjang Tahun', 'Setiap Triwulan', 'Triwulan I', 'Triwulan II', 'Triwulan III', 'Triwulan IV', 'Desember'] as $w)<option value="{{ $w }}">@endforeach
        </datalist>
        <datalist id="rkat-satuan">
            @foreach (['Kegiatan', 'Kegiatan Bisnis', 'Entitas', 'Laporan', 'Dokumen', '% Berdasarkan Permintaan'] as $w)<option value="{{ $w }}">@endforeach
        </datalist>
    </x-card>

    <div class="flex flex-wrap items-center gap-2">
        <x-button type="submit" icon="save">{{ $submit }}</x-button>
        <x-button variant="ghost" :href="route('rkat.index', ['tahun' => $k->tahun])">Batal</x-button>
    </div>
</form>

@push('scripts')
<script>
(function () {
    const list = document.getElementById('rkat-baris'), tpl = document.getElementById('rkat-baris-template');
    if (!list || !tpl) return;
    let n = list.children.length + 100;
    const pic = @json(collect(config('spi.rkat_entitas'))->map(fn ($e) => $e[2]));

    document.addEventListener('click', function (e) {
        if (e.target.closest('[data-tambah-rkat]')) {
            const div = document.createElement('div');
            div.innerHTML = tpl.innerHTML.replaceAll('__i__', n++);
            list.appendChild(div.firstElementChild);
        }
        const hapus = e.target.closest('[data-hapus-rkat]');
        if (hapus && list.children.length > 1 && confirm('Hapus baris entitas ini? Realisasinya ikut terhapus saat disimpan.')) {
            hapus.closest('[data-rkat-baris]').remove();
        }
    });

    // ganti entitas → PIC & keterangan anggaran AP ikut menyesuaikan (bila belum diubah manual)
    list.addEventListener('change', function (e) {
        if (!e.target.matches('select[name$="[entitas]"]')) return;
        const row = e.target.closest('[data-rkat-baris]'), v = e.target.value;
        const p = row.querySelector('input[name$="[pic]"]');
        if (!p.value || Object.values(pic).includes(p.value)) p.value = pic[v] || '';
        const a = row.querySelector('input[name$="[anggaran_ket]"]');
        if (!a.value || /^RKA /.test(a.value)) a.value = v === 'HOLDING' ? '' : 'RKA ' + v;
    });

    // ketik waktu → isi bulan mulai/selesai otomatis
    const pola = @json(config('spi.rkat_waktu'));
    const bulan = ['januari','februari','maret','april','mei','juni','juli','agustus','september','oktober','november','desember'];
    list.addEventListener('change', function (e) {
        if (!e.target.matches('input[name$="[waktu]"]')) return;
        const w = e.target.value.toLowerCase(), row = e.target.closest('[data-rkat-baris]');
        let r = null;
        for (const k in pola) { if (w.includes(k)) { r = pola[k]; break; } }
        if (!r) { const i = bulan.findIndex(b => w.includes(b)); if (i >= 0) r = [i + 1, i + 1]; }
        if (!r) return;
        row.querySelector('select[name$="[bulan_mulai]"]').value = r[0];
        row.querySelector('select[name$="[bulan_selesai]"]').value = r[1];
    });
})();
</script>
@endpush
