{{-- Form register nomor. Variabel: $n, $penugasan, $berikutnya, $action, $method, $submit --}}
@php
    // nomor awal mengikuti kategori & tanggal; JS (data-nomor-auto) menyusun ulang saat keduanya diganti
    $tgl = $n->tanggal ?? today();
    $awal = sprintf('%03d', $berikutnya).'/'.($n->kategori ?: 'PEMB').'/SPI/MUJ/'.\App\Services\Spi\Fmt::romawi($tgl).'/'.$tgl->year;
@endphp

<form action="{{ $action }}" method="POST" class="bg-surface-container-lowest rounded-3xl p-space-lg shadow-sm grid grid-cols-1 sm:grid-cols-3 gap-space-md">
    @csrf
    @if ($method !== 'POST') @method($method) @endif

    <x-field wrap="sm:col-span-2" label="Nomor" name="nomor" :value="$n->nomor ?? $awal" required
             data-nomor-auto data-kat="#f_kategori" data-tgl="#f_tanggal" :data-urut="sprintf('%03d', $berikutnya)"
             :help="'Nomor berikutnya di register: '.sprintf('%03d', $berikutnya).' — kode & bulan romawi ikut kategori dan tanggal.'" />
    <x-field label="Kategori" name="kategori" type="select" :value="$n->kategori"
             :options="collect(config('spi.kategori_nomor'))->map(fn ($v, $k) => $k.' — '.$v)->all()" />
    <x-field label="Tanggal" name="tanggal" type="date" :value="$n->tanggal?->toDateString()" />
    <x-field label="Entitas" name="entitas" :value="$n->entitas" placeholder="MUJ / MUJI / ENM / MUJ ONWJ / KOMISARIS" />
    <x-field label="Status" name="status" :value="$n->status" placeholder="mis. Tidak Dibuat" />
    <x-field wrap="sm:col-span-3" label="Keterangan" name="keterangan" type="textarea" class="!min-h-[60px]" :value="$n->keterangan" />
    <div class="sm:col-span-3">
        <label class="lbl" for="f_penugasan_id">Penugasan terkait (opsional)</label>
        <select id="f_penugasan_id" name="penugasan_id" class="fld">
            <option value="">—</option>
            @foreach ($penugasan as $p)
                <option value="{{ $p->id }}" @selected((string) old('penugasan_id', $n->penugasan_id) === (string) $p->id)>{{ $p->st_no ?: $p->kode }} · {{ \Illuminate\Support\Str::limit($p->judul, 60) }}</option>
            @endforeach
        </select>
    </div>
    <p class="sm:col-span-3 text-body-sm text-on-surface-variant"><x-icon name="info" class="text-[16px]" /> Untuk ST/PKA gunakan Input Penugasan, untuk LHA/LHR/LHE gunakan menu Laporan — nomornya otomatis masuk register.</p>

    <div class="sm:col-span-3 flex justify-end gap-2">
        <x-button variant="ghost" :href="route('nomor.index')">Batal</x-button>
        <x-button type="submit" variant="accent">{{ $submit }}</x-button>
    </div>
</form>
