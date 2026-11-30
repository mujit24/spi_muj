{{--
    SPI: tambah/ubah temuan & rekomendasi (kolom No s/d Rekomendasi pada sheet Tindak Lanjut).
    Variabel: $r, $units, $penugasan, $action, $method, $submit
--}}
@use('App\Services\Spi\Fmt')

<form action="{{ $action }}" method="POST" class="bg-surface-container-lowest rounded-3xl p-space-lg shadow-sm space-y-space-md">
    @csrf
    @if ($method !== 'POST') @method($method) @endif

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-space-md">
        <div class="sm:col-span-2">
            <label class="lbl" for="f_unit_code">Unit / auditee</label>
            <select id="f_unit_code" name="unit_code" class="fld {{ $errors->has('unit_code') ? 'is-invalid' : '' }}" required>
                <option value="">— pilih —</option>
                @foreach ($units->groupBy('type') as $grup => $us)
                    <optgroup label="{{ $grup }}">
                        @foreach ($us as $u)
                            <option value="{{ $u->code }}" @selected(old('unit_code', $r->unit_code) === $u->code)>{{ $u->name }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
            @error('unit_code')<p class="err">{{ $message }}</p>@enderror
        </div>
        <x-field label="No (urutan di sheet)" name="no_urut" type="number" min="1" :value="$r->no_urut" />
        <div class="sm:col-span-2">
            <label class="lbl" for="f_laporan_id">No. Laporan (dari menu Laporan)</label>
            <select id="f_laporan_id" name="laporan_id" class="fld">
                <option value="">— belum ada laporan —</option>
                @foreach ($laporan as $lp)
                    <option value="{{ $lp->id }}" @selected((string) old('laporan_id', $r->laporan_id) === (string) $lp->id)>{{ $lp->nomor }} · {{ \Illuminate\Support\Str::limit($lp->judul, 55) }}</option>
                @endforeach
            </select>
            @error('laporan_id')<p class="err">{{ $message }}</p>@enderror
        </div>
        <x-field label="User (PIC / bagian)" name="user_pic" :value="$r->user_pic" placeholder="mis. Div. SDM & Umum (Umum)" />
        <div>
            <label class="lbl" for="f_penugasan_id">Penugasan terkait (opsional)</label>
            <select id="f_penugasan_id" name="penugasan_id" class="fld">
                <option value="">— tidak terkait —</option>
                @foreach ($penugasan as $p)
                    <option value="{{ $p->id }}" @selected((string) old('penugasan_id', $r->penugasan_id) === (string) $p->id)>{{ $p->kode }} · {{ \Illuminate\Support\Str::limit($p->judul, 50) }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-md">
        <x-field label="Pemeriksaan" name="pemeriksaan" :value="$r->pemeriksaan" placeholder="mis. Evaluasi Sistem Pengendalian Internal" list="daftarPemeriksaan" />
        <x-field label="Keterangan" name="keterangan" :value="$r->keterangan" placeholder="Aspek/kriteria yang diperiksa" />
    </div>
    <datalist id="daftarPemeriksaan">
        @foreach (['Reviu Laporan Keuangan - Vouching', 'Reviu Laporan Keuangan - Catatan', 'Pemeriksaan Kas & Bank', 'Pemeriksaan Aset - Penghapusan Aset',
            'Evaluasi Sistem Pengendalian Internal', 'Evaluasi GCG : Komitmen', 'Evaluasi GCG : Kebijakan', 'Evaluasi GCG : Pengungkapan', 'Evaluasi Manajemen Risiko'] as $o)
            <option value="{{ $o }}">
        @endforeach
    </datalist>

    <x-field label="Kondisi" name="temuan" type="textarea" class="!min-h-[110px]" :value="$r->temuan" required
             help='Kalimat pertama dipakai sebagai judul singkat, mis. "Perhitungan BPJS atas Penangguhan Gaji. Pada penggajian …"' />
    <x-field label="Risiko" name="uraian_risiko" type="textarea" :value="$r->uraian_risiko" />
    <x-field label="Rekomendasi" name="rekomendasi" type="textarea" class="!min-h-[100px]" :value="$r->rekomendasi" required />

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-space-md">
        <x-field label="Level risiko (opsional)" name="risiko" type="select" :value="$r->risiko"
                 :options="['' => '— tidak ditentukan —'] + array_combine(config('spi.risiko'), config('spi.risiko'))" />
        <x-field label="Waktu pelaksanaan (awal)" name="waktu_pelaksanaan" :value="$r->waktu_pelaksanaan" placeholder="mis. Desember 2026" help="Boleh dikosongkan — diisi auditee." />
        <x-field label="Target selesai" name="jatuh_tempo" type="date" :value="$r->jatuh_tempo?->toDateString()" help="Kosong = dibaca dari waktu pelaksanaan." />
    </div>

    <div class="flex justify-end gap-2 pt-2">
        <x-button variant="ghost" :href="$r->exists ? route('tindak-lanjut.show', $r) : route('tindak-lanjut.index')">Batal</x-button>
        <x-button type="submit" variant="accent">{{ $submit }}</x-button>
    </div>
</form>
