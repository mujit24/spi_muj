{{-- Jendela "Ubah" dari daftar tugas (tanpa pindah halaman). Variabel: $t, $pics, $penugasan. Error validasi → halaman Ubah. --}}
@php $id = 'u'.$t->id; @endphp

<x-modal :id="'ubah-'.$t->id" title="Ubah tugas" :subtitle="\Illuminate\Support\Str::limit($t->judul, 70)" icon="edit" size="lg">
    <form action="{{ route('tugas.update', $t) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-3 gap-space-md">
        @csrf @method('PUT')
        <input type="hidden" name="dari" value="daftar">

        <div class="sm:col-span-3">
            <label class="lbl" for="{{ $id }}_judul">Judul tugas</label>
            <input id="{{ $id }}_judul" name="judul" value="{{ $t->judul }}" class="fld" required maxlength="255">
        </div>
        <div>
            <label class="lbl" for="{{ $id }}_kategori">Kategori</label>
            <select id="{{ $id }}_kategori" name="kategori" class="fld">
                <option value="">—</option>
                @foreach (config('spi.tugas_kategori') as $k)<option @selected($t->kategori === $k)>{{ $k }}</option>@endforeach
            </select>
        </div>
        <div>
            <label class="lbl" for="{{ $id }}_prioritas">Prioritas</label>
            <select id="{{ $id }}_prioritas" name="prioritas" class="fld">
                @foreach (array_keys(config('spi.tugas_prioritas')) as $k)<option @selected($t->prioritas === $k)>{{ $k }}</option>@endforeach
            </select>
        </div>
        <div>
            <label class="lbl" for="{{ $id }}_pic">PIC</label>
            <select id="{{ $id }}_pic" name="pic_id" class="fld">
                <option value="">—</option>
                @foreach ($pics as $pid => $nama)<option value="{{ $pid }}" @selected($t->pic_id === $pid)>{{ $nama }}</option>@endforeach
            </select>
        </div>
        <div>
            <label class="lbl" for="{{ $id }}_mulai">Mulai</label>
            <input type="date" id="{{ $id }}_mulai" name="mulai" value="{{ $t->mulai->toDateString() }}" class="fld" required>
        </div>
        <div>
            <label class="lbl" for="{{ $id }}_tenggat">Tenggat</label>
            <input type="date" id="{{ $id }}_tenggat" name="tenggat" value="{{ $t->tenggat->toDateString() }}" class="fld" required>
        </div>
        <div>
            <label class="lbl" for="{{ $id }}_ingat">Pengingat (H-n)</label>
            <input type="number" id="{{ $id }}_ingat" name="ingatkan_hari" value="{{ $t->ingatkan_hari }}" min="0" max="60" class="fld" required>
        </div>
        <div class="sm:col-span-3">
            <label class="lbl" for="{{ $id }}_penugasan">Terkait penugasan (opsional)</label>
            <select id="{{ $id }}_penugasan" name="penugasan_id" class="fld">
                <option value="">—</option>
                @foreach ($penugasan as $p)
                    <option value="{{ $p->id }}" @selected($t->penugasan_id === $p->id)>{{ $p->st_no ?: $p->kode }} · {{ \Illuminate\Support\Str::limit($p->judul, 70) }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-3">
            <label class="lbl" for="{{ $id }}_desk">Keterangan</label>
            <textarea id="{{ $id }}_desk" name="deskripsi" class="fld !min-h-[60px]">{{ $t->deskripsi }}</textarea>
        </div>

        <div class="sm:col-span-3 flex flex-wrap justify-between items-center gap-2">
            <a href="{{ route('tugas.show', $t) }}#sub-tugas" class="text-title-sm text-primary underline">Kelola sub-tugas &amp; dokumen</a>
            <div class="flex gap-2">
                <x-button variant="ghost" data-modal-close>Batal</x-button>
                <x-button type="submit" variant="accent" icon="save">Simpan</x-button>
            </div>
        </div>
    </form>
</x-modal>
