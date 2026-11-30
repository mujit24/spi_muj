{{-- Filter kategori nomor + pencarian --}}
@php $q = fn (array $ubah) => route('nomor.index', array_merge($filter, $ubah)); @endphp

<div class="flex flex-wrap items-center gap-2 mb-space-md">
    <a href="{{ $q(['kategori' => 'all']) }}" class="px-4 py-1.5 rounded-full text-[13px] font-semibold {{ $filter['kategori'] === 'all' ? 'bg-inverse-surface text-inverse-on-surface' : 'bg-surface-container-high text-on-surface-variant' }}">Semua ({{ $perKategori->sum() }})</a>
    @foreach (config('spi.kategori_nomor') as $k => $label)
        @if (($perKategori[$k] ?? 0) > 0)
            <a href="{{ $q(['kategori' => $k]) }}" data-tip="{{ $label }}" class="px-4 py-1.5 rounded-full text-[13px] font-semibold {{ $filter['kategori'] === $k ? 'bg-inverse-surface text-inverse-on-surface' : 'bg-surface-container-high text-on-surface-variant hover:text-on-surface' }}">{{ $k }} ({{ $perKategori[$k] }})</a>
        @endif
    @endforeach
    <form method="GET" action="{{ route('nomor.index') }}" class="relative ml-auto">
        <input type="hidden" name="kategori" value="{{ $filter['kategori'] }}">
        <input name="q" value="{{ $filter['q'] }}" class="fld !py-1.5 !text-[13px] !pr-9 w-64" placeholder="Cari nomor / keterangan / entitas…">
        <x-icon name="search" class="text-[18px] absolute right-3 top-2 text-on-surface-variant" />
    </form>
</div>
