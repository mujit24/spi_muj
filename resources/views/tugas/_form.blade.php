{{-- Form tugas. Variabel: $t, $pics, $penugasan, $action, $method, $submit. Sub-tugas hanya diisi saat membuat baru. --}}
<form action="{{ $action }}" method="POST" class="bg-surface-container-lowest rounded-3xl p-space-lg shadow-sm grid grid-cols-1 sm:grid-cols-3 gap-space-md">
    @csrf
    @if ($method !== 'POST') @method($method) @endif

    <x-field wrap="sm:col-span-3" label="Judul tugas" name="judul" :value="$t->judul" required placeholder="mis. Pedoman & SOP SPI 2026" />

    <x-field label="Kategori" name="kategori" type="select" :value="$t->kategori"
             :options="['' => '—'] + array_combine(config('spi.tugas_kategori'), config('spi.tugas_kategori'))" />
    <x-field label="Prioritas" name="prioritas" type="select" :value="$t->prioritas"
             :options="array_combine(array_keys(config('spi.tugas_prioritas')), array_keys(config('spi.tugas_prioritas')))" />
    <x-field label="PIC" name="pic_id" type="select" :value="$t->pic_id" :options="['' => '—'] + $pics->all()" />

    <x-field label="Mulai" name="mulai" type="date" :value="$t->mulai?->toDateString()" required />
    <x-field label="Tenggat" name="tenggat" type="date" :value="$t->tenggat?->toDateString()" required />
    <x-field label="Pengingat (hari sebelum tenggat)" name="ingatkan_hari" type="number" min="0" max="60" :value="$t->ingatkan_hari"
             help="Tugas muncul di daftar pengingat mulai H-n. Isi 0 = hanya saat hari tenggat." />

    <div class="sm:col-span-3">
        <label class="lbl" for="f_penugasan_id">Terkait penugasan / Surat Tugas (opsional)</label>
        <select id="f_penugasan_id" name="penugasan_id" class="fld">
            <option value="">—</option>
            @foreach ($penugasan as $p)
                <option value="{{ $p->id }}" @selected((string) old('penugasan_id', $t->penugasan_id) === (string) $p->id)>{{ $p->st_no ?: $p->kode }} · {{ \Illuminate\Support\Str::limit($p->judul, 70) }}</option>
            @endforeach
        </select>
    </div>

    <x-field wrap="sm:col-span-3" label="Keterangan" name="deskripsi" type="textarea" class="!min-h-[70px]" :value="$t->deskripsi" placeholder="Catatan, ruang lingkup, pihak terkait…" />

    @if (! $t->exists)
        <div class="sm:col-span-3">
            <div class="flex items-center justify-between mb-2">
                <label class="lbl !mb-0">Sub-tugas</label>
                <span class="text-label-sm text-on-surface-variant">Progres tugas = sub-tugas dicentang ÷ semua sub-tugas</span>
            </div>
            <div id="sub-list" class="space-y-2">
                @foreach (old('sub', [['judul' => '', 'tenggat' => '']]) as $i => $s)
                    @include('tugas._sub_baris', ['i' => $i, 's' => $s])
                @endforeach
            </div>
            <template id="sub-template">@include('tugas._sub_baris', ['i' => '__i__', 's' => ['judul' => '', 'tenggat' => '']])</template>
            <x-button variant="secondary" size="sm" icon="add" class="mt-2" data-tambah-sub>Tambah sub-tugas</x-button>
        </div>
    @else
        <p class="sm:col-span-3 text-body-sm text-on-surface-variant"><x-icon name="info" class="text-[16px]" /> Sub-tugas dan link dokumen dikelola di halaman detail tugas.</p>
    @endif

    <div class="sm:col-span-3 flex justify-end gap-2">
        <x-button variant="ghost" :href="$t->exists ? route('tugas.show', $t) : route('tugas.index')">Batal</x-button>
        <x-button type="submit" variant="accent">{{ $submit }}</x-button>
    </div>
</form>
