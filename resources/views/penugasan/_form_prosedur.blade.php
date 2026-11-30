{{--
    Editor prosedur audit (butir 1.x PKA = sheet KKP).
    Nama input: prosedur[i][judul|uraian|langkah]; langkah = satu per baris "langkah | dokumen bukti".
    Tambah/hapus/naikkan baris & penomoran ulang: penugasan/js.blade.php
--}}
@php
    $sumber = old('prosedur', $pka['prosedur'] ?? []);
    $teks = fn ($l) => is_array($l) ? collect($l)->map(fn ($x) => trim(($x['t'] ?? '').(! empty($x['d']) ? ' | '.$x['d'] : '')))->implode("\n") : (string) $l;
@endphp

<div id="prosedurList" class="space-y-2">
    @foreach (array_values($sumber) as $i => $x)
        @include('penugasan._prosedur_row', ['i' => $i, 'x' => ['judul' => $x['judul'] ?? '', 'uraian' => $x['uraian'] ?? '', 'langkah' => $teks($x['langkah'] ?? '')]])
    @endforeach
</div>

<template id="prosedurTemplate">
    @include('penugasan._prosedur_row', ['i' => '__I__', 'x' => ['judul' => '', 'uraian' => '', 'langkah' => '']])
</template>

<button type="button" id="prosedurAdd" class="mt-2 flex items-center gap-1 text-title-sm text-primary"><x-icon name="add" /> Tambah prosedur</button>
@error('prosedur')<p class="err">{{ $message }}</p>@enderror
