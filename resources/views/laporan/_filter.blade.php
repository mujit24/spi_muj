{{-- Filter jenis laporan (pil) + pencarian --}}
@php $q = fn (array $ubah) => route('laporan.index', array_merge($filter, $ubah)); @endphp

<div class="flex flex-wrap items-center gap-2 mb-space-md">
    <a href="{{ $q(['jenis' => 'all']) }}" class="px-4 py-1.5 rounded-full text-[13px] font-semibold {{ $filter['jenis'] === 'all' ? 'bg-inverse-surface text-inverse-on-surface' : 'bg-surface-container-high text-on-surface-variant' }}">Semua ({{ $perJenis->sum() }})</a>
    @foreach (config('spi.jenis_laporan') as $k => $label)
        <a href="{{ $q(['jenis' => $k]) }}" data-tip="{{ $label }}" class="px-4 py-1.5 rounded-full text-[13px] font-semibold {{ $filter['jenis'] === $k ? 'bg-inverse-surface text-inverse-on-surface' : 'bg-surface-container-high text-on-surface-variant hover:text-on-surface' }}">{{ $k }} ({{ $perJenis[$k] ?? 0 }})</a>
    @endforeach
    <form method="GET" action="{{ route('laporan.index') }}" class="relative ml-auto">
        <input type="hidden" name="jenis" value="{{ $filter['jenis'] }}">
        <input name="q" value="{{ $filter['q'] }}" class="fld !py-1.5 !text-[13px] !pr-9 w-64" placeholder="Cari nomor / judul laporan…">
        <x-icon name="search" class="text-[18px] absolute right-3 top-2 text-on-surface-variant" />
    </form>
</div>
