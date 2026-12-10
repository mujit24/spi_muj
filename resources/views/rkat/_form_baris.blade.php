{{-- Satu baris rencana entitas di form RKAT. Variabel: $i (indeks / "__i__"), $b (array isian) --}}
@use('App\Services\Spi\Fmt')
@php
    $e = fn ($f) => $errors->first("baris.$i.$f");
    $v = fn ($f, $d = '') => $b[$f] ?? $d;
@endphp
<div class="rounded-2xl bg-surface-container-low p-3 grid grid-cols-2 md:grid-cols-6 xl:grid-cols-12 gap-2 items-start" data-rkat-baris>
    <input type="hidden" name="baris[{{ $i }}][id]" value="{{ $v('id') }}">
    <label class="xl:col-span-2"><span class="lbl">Entitas</span>
        <select name="baris[{{ $i }}][entitas]" class="fld">
            @foreach (config('spi.rkat_entitas') as $kode => $x)
                <option value="{{ $kode }}" @selected($v('entitas') === $kode)>{{ $x[0] }}</option>
            @endforeach
        </select>
    </label>
    <label class="md:col-span-2 xl:col-span-3"><span class="lbl">Auditee</span>
        <input name="baris[{{ $i }}][auditee]" value="{{ $v('auditee') }}" class="fld" placeholder="MUJ dan MUJ ONWJ">
    </label>
    <label class="xl:col-span-2"><span class="lbl">PIC</span>
        <input name="baris[{{ $i }}][pic]" value="{{ $v('pic') }}" class="fld">
    </label>
    <label class="xl:col-span-2"><span class="lbl">Anggaran (Rp)</span>
        <input type="number" min="0" name="baris[{{ $i }}][anggaran]" value="{{ $v('anggaran') }}" class="fld text-right" placeholder="kosong = RKA AP">
        @if ($e('anggaran'))<p class="err">{{ $e('anggaran') }}</p>@endif
    </label>
    <label class="xl:col-span-2"><span class="lbl">Ket. anggaran</span>
        <input name="baris[{{ $i }}][anggaran_ket]" value="{{ $v('anggaran_ket') }}" class="fld" placeholder="RKA MUJI">
    </label>
    <div class="col-span-2 md:col-span-6 xl:col-span-1 flex xl:justify-end xl:pt-6">
        <button type="button" data-hapus-rkat class="p-2 rounded-full hover:bg-error-container text-on-surface-variant hover:text-error" aria-label="Hapus baris" data-tip="Hapus baris"><x-icon name="delete" /></button>
    </div>

    <label class="md:col-span-2 xl:col-span-2"><span class="lbl">Waktu pelaksanaan</span>
        <input name="baris[{{ $i }}][waktu]" value="{{ $v('waktu') }}" class="fld" list="rkat-waktu" placeholder="Semester I">
    </label>
    <label class="xl:col-span-1"><span class="lbl">Mulai</span>
        <select name="baris[{{ $i }}][bulan_mulai]" class="fld !px-2">
            <option value="">otomatis</option>
            @foreach (Fmt::BULAN as $n => $bl)<option value="{{ $n + 1 }}" @selected((string) $v('bulan_mulai') === (string) ($n + 1))>{{ mb_substr($bl, 0, 3) }}</option>@endforeach
        </select>
    </label>
    <label class="xl:col-span-1"><span class="lbl">Selesai</span>
        <select name="baris[{{ $i }}][bulan_selesai]" class="fld !px-2">
            <option value="">otomatis</option>
            @foreach (Fmt::BULAN as $n => $bl)<option value="{{ $n + 1 }}" @selected((string) $v('bulan_selesai') === (string) ($n + 1))>{{ mb_substr($bl, 0, 3) }}</option>@endforeach
        </select>
    </label>
    <label class="xl:col-span-1"><span class="lbl">Durasi (HK)</span>
        <input type="number" min="0" name="baris[{{ $i }}][durasi_hari]" value="{{ $v('durasi_hari') }}" class="fld text-right">
    </label>
    <label class="xl:col-span-2"><span class="lbl">Satuan</span>
        <input name="baris[{{ $i }}][satuan]" value="{{ $v('satuan') }}" class="fld" list="rkat-satuan">
    </label>
    <label class="xl:col-span-1"><span class="lbl">Target</span>
        <input type="number" step="any" min="0" name="baris[{{ $i }}][target]" value="{{ $v('target', 1) }}" class="fld text-right" required>
        @if ($e('target'))<p class="err">{{ $e('target') }}</p>@endif
    </label>
    <label class="col-span-2 md:col-span-6 xl:col-span-4"><span class="lbl">Catatan (opsional)</span>
        <input name="baris[{{ $i }}][catatan]" value="{{ $v('catatan') }}" class="fld" placeholder="mis. Laporan Triwulan kepada SPI Holding">
    </label>
</div>
