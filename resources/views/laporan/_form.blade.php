{{-- Form laporan. Variabel: $l, $penugasan, $units, $action, $method, $submit --}}
@php $berikut = \App\Models\Spi\NomorSpi::berikutnya(); $rom = \App\Services\Spi\Fmt::romawi(now()); @endphp

<form action="{{ $action }}" method="POST" class="bg-surface-container-lowest rounded-3xl p-space-lg shadow-sm grid grid-cols-1 sm:grid-cols-3 gap-space-md">
    @csrf
    @if ($method !== 'POST') @method($method) @endif

    <x-field wrap="sm:col-span-2" label="Nomor laporan" name="nomor" :value="$l->nomor" required
             :placeholder="sprintf('%03d', $berikut).'/LHA/SPI/MUJ/'.$rom.'/'.config('spi.tahun')"
             data-nomor-auto data-kat="#f_jenis" data-tgl="#f_tanggal" :data-urut="sprintf('%03d', $berikut)"
             :help="'Nomor berikutnya di register: '.sprintf('%03d', $berikut).' — kode & bulan romawi ikut jenis dan tanggal.'" />
    <x-field label="Jenis" name="jenis" type="select" :value="$l->jenis ?? 'LHA'"
             :options="collect(config('spi.jenis_laporan'))->map(fn ($v, $k) => $k.' — '.$v)->all()" />

    <x-field wrap="sm:col-span-3" label="Judul laporan" name="judul" :value="$l->judul" required placeholder="mis. LHA Pemeriksaan Kas dan Bank MUJ" />

    <div class="sm:col-span-2">
        <label class="lbl" for="f_penugasan_id">Surat Tugas / penugasan sumber</label>
        <select id="f_penugasan_id" name="penugasan_id" class="fld">
            <option value="">— tidak terkait surat tugas 2026 —</option>
            @foreach ($penugasan as $p)
                <option value="{{ $p->id }}" @selected((string) old('penugasan_id', $l->penugasan_id) === (string) $p->id)>{{ $p->st_no ?: $p->kode }} · {{ \Illuminate\Support\Str::limit($p->judul, 60) }}</option>
            @endforeach
        </select>
        @error('penugasan_id')<p class="err">{{ $message }}</p>@enderror
    </div>
    <x-field label="Tanggal" name="tanggal" type="date" :value="$l->tanggal?->toDateString()" />

    <x-field label="Entitas" name="entitas" :value="$l->entitas" placeholder="MUJ / MUJI / ENM / MUJ ONWJ" />
    <x-field label="Unit auditee (opsional)" name="unit_code" type="select" :value="$l->unit_code"
             :options="['' => '—'] + $units->pluck('name', 'code')->all()" />
    <x-field label="Status" name="status" type="select" :value="$l->status ?? 'Terbit'" :options="['Terbit' => 'Terbit', 'Draft' => 'Draft', 'Tidak Dibuat' => 'Tidak Dibuat']" />

    <div class="sm:col-span-3">
        <label class="lbl" for="f_rkat_id">Kegiatan RKAT yang direalisasikan</label>
        <select id="f_rkat_id" name="rkat_id" class="fld">
            <option value="">— otomatis (dari surat tugas / judul laporan) —</option>
            @foreach ($rkatList->groupBy('tahun') as $thn => $ks)
                <optgroup label="RKAT {{ $thn }}">
                    @foreach ($ks as $k)
                        <option value="{{ $k->id }}" @selected((string) old('rkat_id', $l->rkat_id) === (string) $k->id)>{{ $k->no }}. {{ $k->nama_kegiatan }}</option>
                    @endforeach
                </optgroup>
            @endforeach
        </select>
        <p class="text-label-sm text-on-surface-variant mt-1">Laporan tampil di kegiatan ini pada RKAT MUJ Group (rencana, realisasi, laporan bulanan).</p>
        @error('rkat_id')<p class="err">{{ $message }}</p>@enderror
    </div>

    <x-field wrap="sm:col-span-3" label="Link laporan (Google Drive)" name="link" type="url" :value="$l->link"
             placeholder="https://drive.google.com/file/d/…/view"
             help="Tempel link berkas laporan dari Google Drive (Bagikan → Salin link). Pastikan akses berkas dibuka untuk pengguna yang perlu melihat." />
    <x-field wrap="sm:col-span-3" label="Keterangan" name="keterangan" type="textarea" class="!min-h-[60px]" :value="$l->keterangan" />

    <div class="sm:col-span-3 flex justify-end gap-2">
        <x-button variant="ghost" :href="$l->exists ? route('laporan.show', $l) : route('laporan.index')">Batal</x-button>
        <x-button type="submit" variant="accent">{{ $submit }}</x-button>
    </div>
</form>
