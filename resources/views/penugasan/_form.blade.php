{{--
    Form penugasan — dipakai create.blade.php & edit.blade.php.
    Variabel: $action, $method, $submit, $penugasan, $st, $pka, $units, $tim, $cfg
    Kolom Surat Tugas/PKA boleh dikosongkan → diisi otomatis di server (App\Services\Spi\DokumenDefault).
--}}
@php
    $kat = old('kat', $penugasan->kategori ?: 'AO');
    $K = config('spi_kategori.'.$kat);
    $anggota = old('anggota', $penugasan->exists ? $penugasan->anggota->pluck('kode')->all() : []);
    $ketua = old('ketua', $penugasan->ketua?->kode ?? $tim->first()?->kode);
    $kriteria = old('pka_kriteria', $pka['kriteria'] ?? []);
    $metode = old('pka_metode', $pka['metode'] ?? []);
    $tglInput = fn ($d) => $d instanceof \Carbon\CarbonInterface ? $d->toDateString() : $d;
@endphp

<form id="formPenugasan" action="{{ $action }}" method="POST" class="bg-surface-container-lowest rounded-3xl p-space-lg shadow-sm space-y-space-lg">
    @csrf
    @if ($method !== 'POST') @method($method) @endif

    {{-- 1 · Kategori --}}
    <div>
        <label class="lbl">1 · Kategori penugasan</label>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
            @foreach (config('spi_kategori') as $k => $Kx)
                <label data-kat-card class="flex flex-col p-3 rounded-2xl cursor-pointer transition-colors {{ $k === $kat ? 'bg-inverse-surface text-inverse-on-surface' : 'bg-surface-container-low hover:bg-surface-container' }}">
                    <input type="radio" name="kat" value="{{ $k }}" class="sr-only" @checked($k === $kat)>
                    <x-icon :name="$Kx['icon']" class="text-[20px] mb-1" />
                    <span class="text-title-sm">{{ $Kx['short'] }}</span>
                    <span class="text-label-sm opacity-75">{{ $Kx['grup'] }}</span>
                </label>
            @endforeach
        </div>
        <p id="outNote" class="text-body-sm text-on-surface-variant mt-2">
            <x-icon name="description" class="text-[16px]" /> Output: <b data-out>{{ $K['output'] }}</b>
            <span data-rek>{{ $K['rekomendasi'] ? '· menghasilkan temuan & rekomendasi yang dipantau tindak lanjutnya' : '· tidak menghasilkan temuan; dicatat sebagai saran/memo' }}</span>
        </p>
    </div>

    {{-- 2 · Data umum --}}
    <div>
        <label class="lbl">2 · Data umum penugasan</label>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-md">
            <x-field label="Sumber penugasan" name="sumber" type="select" :value="$penugasan->sumber"
                     :options="['PKAT' => 'PKAT '.config('spi.tahun').' (terencana)', 'Non-PKAT' => 'Non-PKAT (tambahan / ad-hoc)']" />
            <x-field label="Triwulan" name="tw" type="select" :value="$penugasan->triwulan"
                     :options="[1 => 'TW 1 '.config('spi.tahun'), 2 => 'TW 2 '.config('spi.tahun'), 3 => 'TW 3 '.config('spi.tahun'), 4 => 'TW 4 '.config('spi.tahun')]" />
            <x-field wrap="sm:col-span-2" label="Judul penugasan" name="judul" :value="$penugasan->judul" required
                     placeholder="mis. Pemeriksaan Bisnis PT MUJ Energi Indonesia dengan PT XYZ Tahun {{ config('spi.tahun') }}" />
            <div>
                <label class="lbl" for="f_unit">Objek / auditee</label>
                <select id="f_unit" name="unit" class="fld {{ $errors->has('unit') ? 'is-invalid' : '' }}">
                    @foreach ($units->groupBy('type') as $grup => $us)
                        <optgroup label="{{ $grup }}">
                            @foreach ($us as $u)
                                <option value="{{ $u->code }}" @selected(old('unit', $penugasan->unit_code) === $u->code)>{{ $u->name }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                @error('unit')<p class="err">{{ $message }}</p>@enderror
            </div>
            <x-field label="Anggaran hari-orang (HP)" name="hp" type="number" min="1" :value="$penugasan->hp" />
            <x-field label="Rencana mulai" name="mulai" type="date" :value="$tglInput($penugasan->mulai)" required />
            <x-field label="Rencana selesai" name="selesai" type="date" :value="$tglInput($penugasan->selesai)" required />
            <x-field label="Ketua tim (penyusun PKA)" name="ketua" type="select" :value="$ketua" :options="$tim->pluck('nama', 'kode')->all()" />
            <div>
                <label class="lbl">Anggota tim</label>
                <div class="flex flex-wrap gap-2">
                    @foreach ($tim as $t)
                        <label class="flex items-center gap-1.5 bg-surface-container-low rounded-full px-3 py-1.5 text-body-sm cursor-pointer">
                            <input type="checkbox" name="anggota[]" value="{{ $t->kode }}" @checked(in_array($t->kode, $anggota, true)) class="accent-[#323128]">{{ $t->nama }}
                        </label>
                    @endforeach
                </div>
                <p class="text-label-sm text-on-surface-variant mt-1">NIK &amp; jabatan diambil dari Pengaturan &amp; Tim</p>
            </div>
        </div>
    </div>

    {{-- 3 · Isian khusus kategori --}}
    <div>
        <label class="lbl" id="specLbl">3 · Isian khusus — {{ $K['label'] }}</label>
        @include('penugasan._form_khusus')
    </div>

    {{-- 4 · Surat Tugas --}}
    <div>
        <div class="flex items-center justify-between mb-1">
            <label class="lbl !mb-0">4 · Surat Tugas</label>
            <button type="button" id="autoFill" class="flex items-center gap-1 text-label-sm text-primary font-bold"><x-icon name="autorenew" class="text-[16px]" /> Isi ulang otomatis dari data di atas</button>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-md bg-surface-container-low/60 rounded-2xl p-space-md">
            <x-field label="Nomor surat tugas" name="st_no" :value="$st['no'] ?? ''" />
            <x-field label="Tanggal surat tugas" name="st_tgl" type="date" :value="$st['tgl'] ?? ''" />
            <x-field wrap="sm:col-span-2" label="Dasar penugasan (paragraf pembuka)" name="st_dasar" type="textarea" :value="$st['dasar'] ?? ''"
                     placeholder="Menindaklanjuti disposisi Direktur … / Berdasarkan PKAT SPI …" help='Otomatis diakhiri ", dengan ini menugaskan kepada:" lalu tabel tim' />
            <x-field wrap="sm:col-span-2" label='Maksud penugasan — "Untuk melakukan …"' name="st_maksud" type="textarea" class="!min-h-[60px]" :value="$st['maksud'] ?? ''" />
            <x-field label="Jumlah hari kerja" name="st_hari" type="number" min="1" :value="$st['hari'] ?? ''" help="Dihitung Senin–Jumat; sesuaikan jika ada libur" />
            <div>
                <label class="lbl">Penandatangan</label>
                <input class="fld" disabled value="{{ $cfg['ttdNama'] }} — {{ $cfg['ttdJabatan'] }}">
            </div>
        </div>
    </div>

    {{-- 5 · Program Kerja Audit --}}
    <div>
        <label class="lbl">5 · Program Kerja Audit (konsep)</label>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-md bg-surface-container-low/60 rounded-2xl p-space-md">
            <x-field label="No. PKA" name="pka_no" :value="$pka['no'] ?? ''" />
            <x-field label="Tanggal PKA (disusun/disetujui)" name="pka_tgl" type="date" :value="$pka['tgl'] ?? ''" />
            <x-field wrap="sm:col-span-2" label="Ruang lingkup kegiatan" name="pka_lingkup" :value="$pka['lingkup'] ?? ''" />
            <x-field wrap="sm:col-span-2" label="Tujuan kegiatan" name="pka_tujuan" type="textarea" class="!min-h-[60px]" :value="$pka['tujuan'] ?? ''" />
            <x-field wrap="sm:col-span-2" label="Kriteria kegiatan (satu per baris)" name="pka_kriteria" type="textarea" class="!min-h-[70px]"
                     :value="is_array($kriteria) ? implode(PHP_EOL, $kriteria) : $kriteria" />
            <div class="sm:col-span-2">
                <label class="lbl">Metode audit</label>
                <div class="flex flex-wrap gap-2">
                    @foreach (array_keys(config('spi.metode')) as $m)
                        <label class="flex items-center gap-1.5 bg-surface-container-lowest rounded-full px-3 py-1.5 text-body-sm cursor-pointer">
                            <input type="checkbox" name="pka_metode[]" value="{{ $m }}" @checked(in_array($m, $metode, true)) class="accent-[#323128]">{{ $m }}
                        </label>
                    @endforeach
                </div>
            </div>
            <div class="sm:col-span-2 flex flex-wrap items-end gap-2 pt-2 border-t border-surface-container-high">
                <div class="flex-1 min-w-[220px]">
                    <label class="lbl" for="tplSel">Template prosedur (bank prosedur)</label>
                    <select class="fld" id="tplSel" name="pka_tpl">
                        @foreach (config('spi_prosedur') as $k => $T)
                            <option value="{{ $k }}" @selected(old('pka_tpl', $pka['tpl'] ?? $K['template']) === $k)>{{ $T['nama'] }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="button" id="tplApply" class="px-4 py-2.5 rounded-full bg-surface-container-high text-title-sm">Terapkan template</button>
            </div>
            <div class="sm:col-span-2">
                <label class="lbl">Uraian / prosedur audit → menjadi butir 1.x PKA dan sheet KKP</label>
                @include('penugasan._form_prosedur')
            </div>
        </div>
    </div>

    {{-- 6 · Status --}}
    <div>
        <label class="lbl">6 · Status</label>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-md">
            <x-field label="Tahapan" name="tahap" type="select" :value="$penugasan->tahap"
                     :options="collect(config('spi.tahap'))->reject(fn ($l, $t) => $t === 'DIAJUKAN' && $penugasan->tahap !== 'DIAJUKAN')->all()" />
            <x-field label="Nomor laporan (jika sudah terbit)" name="no_laporan" :value="$penugasan->no_laporan" placeholder="LHA-xx/SPI/{{ config('spi.tahun') }}" />
        </div>
    </div>

    <div class="flex justify-end gap-2 pt-2">
        <x-button variant="ghost" :href="$penugasan->exists ? route('penugasan.show', $penugasan) : route('penugasan.index')">Batal</x-button>
        <x-button type="submit" variant="accent">{{ $submit }}</x-button>
    </div>
</form>
