{{-- Filter daftar PKAT (tab "PKAT & Laporan" RKAT): kategori (pil), triwulan, jenis, unit. Tahun & entitas dari filter RKAT ($f). --}}
@php
    $tetap = ['tahun' => $f['tahun'], 'entitas' => $f['entitas']];
    $q = fn (array $ubah) => route('rkat.pkat', array_merge($tetap, $filter, $ubah));
    $total = $ringkasPkat['penugasan'];
@endphp

<div class="flex flex-wrap gap-2 mb-space-md">
    <a href="{{ $q(['kat' => 'all']) }}" class="px-4 py-1.5 rounded-full text-[13px] font-semibold {{ $filter['kat'] === 'all' ? 'bg-inverse-surface text-inverse-on-surface' : 'bg-surface-container-high text-on-surface-variant' }}">Semua ({{ $total }})</a>
    @foreach (config('spi_kategori') as $k => $K)
        <a href="{{ $q(['kat' => $k]) }}" class="flex items-center gap-1 px-4 py-1.5 rounded-full text-[13px] font-semibold {{ $filter['kat'] === $k ? 'bg-inverse-surface text-inverse-on-surface' : 'bg-surface-container-high text-on-surface-variant hover:text-on-surface' }}">
            <x-icon :name="$K['icon']" class="text-[16px]" />{{ $K['short'] }} ({{ $perKategori[$k] ?? 0 }})
        </a>
    @endforeach
</div>

<form method="GET" action="{{ route('rkat.pkat') }}" class="flex flex-wrap items-center gap-2 mb-space-md">
    @foreach ($tetap + ['kat' => $filter['kat']] as $h => $v)<input type="hidden" name="{{ $h }}" value="{{ $v }}">@endforeach
    <span class="text-label-sm text-on-surface-variant">Triwulan:</span>
    <div class="inline-flex bg-surface-container-high p-1 rounded-full">
        @foreach (['all' => 'Semua', '1' => 'TW 1', '2' => 'TW 2', '3' => 'TW 3', '4' => 'TW 4'] as $tw => $l)
            <a href="{{ $q(['tw' => $tw]) }}" class="px-3 py-1 rounded-full text-label-sm {{ (string) $filter['tw'] === (string) $tw ? 'bg-inverse-surface text-inverse-on-surface' : 'text-on-surface-variant' }}">{{ $l }}</a>
        @endforeach
    </div>
    <input type="hidden" name="tw" value="{{ $filter['tw'] }}">
    <select name="jenis" data-autosubmit class="fld !w-auto !py-1.5 !text-[13px]">
        <option value="all">PKAT &amp; Non-PKAT</option>
        <option value="PKAT" @selected($filter['jenis'] === 'PKAT')>PKAT</option>
        <option value="Non-PKAT" @selected($filter['jenis'] === 'Non-PKAT')>Non-PKAT</option>
    </select>
    <select name="unit" data-autosubmit class="fld !w-auto !py-1.5 !text-[13px]">
        <option value="all">Semua unit</option>
        @foreach ($units as $u)
            <option value="{{ $u->code }}" @selected($filter['unit'] === $u->code)>{{ $u->code }} — {{ $u->name }}</option>
        @endforeach
    </select>
    <div class="relative">
        <input name="q" value="{{ $filter['q'] }}" class="fld !py-1.5 !text-[13px] !pr-9 w-56" placeholder="Cari judul / kode…">
        <x-icon name="search" class="text-[18px] absolute right-3 top-2 text-on-surface-variant" />
    </div>
    <span class="text-body-sm text-on-surface-variant ml-auto">{{ $list->count() }} penugasan</span>
</form>
