@extends('layouts.app')
@use('App\Services\Spi\Fmt')

@section('title', $l->nomor)

@php
    $spi = auth()->user()->role === 'SPI';
    $p = $l->penugasan;
    $breadcrumbs = [['label' => 'Laporan', 'url' => route('laporan.index')], ['label' => $l->nomor]];
@endphp

@section('content')
<div class="max-w-5xl space-y-space-md">
    <x-card>
        <div class="flex items-start gap-3 pb-space-md">
            <div class="w-11 h-11 rounded-2xl bg-primary-container text-on-primary-fixed grid place-items-center shrink-0"><x-icon name="description" class="text-[22px]" /></div>
            <div>
                <div class="text-label-sm uppercase text-on-surface-variant">{{ $l->nomor }} · {{ $l->namaJenis() }}</div>
                <h1 class="text-headline-sm">{{ $l->judul }}</h1>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-2 text-body-sm mb-space-md">
            @foreach ([
                ['Tanggal', Fmt::tglPanjang($l->tanggal) ?: '–'], ['Status', $l->status],
                ['Entitas', $l->entitas ?: '–'], ['Unit auditee', $l->unit?->name ?? '–'],
                ['Surat Tugas', $p?->st_no ?? '–'], ['PKA', $p?->pka_no ?? '–'],
            ] as [$k, $v])
                <div class="flex justify-between gap-3 border-b border-surface-container-high py-1.5"><span class="text-on-surface-variant">{{ $k }}</span><b class="text-right">{{ $v }}</b></div>
            @endforeach
        </div>
        <div class="flex items-center gap-2 text-body-sm mb-space-md">
            <x-icon name="{{ $l->link ? 'link' : 'link_off' }}" class="text-[18px] text-on-surface-variant" />
            @if ($l->link)
                <a href="{{ $l->urlLihat() }}" target="_blank" rel="noopener" class="text-primary underline break-all">{{ $l->urlLihat() }}</a>
            @else
                <span class="text-on-surface-variant">Link laporan belum diisi{{ auth()->user()->role === 'SPI' ? ' — isi lewat tombol Ubah.' : '.' }}</span>
            @endif
        </div>
        @if ($l->keterangan)<p class="text-body-sm whitespace-pre-line mb-space-md">{{ $l->keterangan }}</p>@endif

        <div class="flex flex-wrap justify-end gap-2 pt-space-md border-t border-surface-container-high">
            @include('laporan._tombol_lihat', ['l' => $l])
            @if ($p)
                <x-button variant="secondary" icon="folder_open" :href="route('penugasan.show', $p)">Lihat penugasan / surat tugas</x-button>
            @endif
            @if ($spi)
                <x-button variant="secondary" icon="add" :href="route('tindak-lanjut.create', ['laporan' => $l->id])">Tambah temuan</x-button>
                <x-button variant="secondary" icon="edit" :href="route('laporan.edit', $l)">Ubah</x-button>
                <form action="{{ route('laporan.destroy', $l) }}" method="POST" data-confirm="Hapus laporan {{ $l->nomor }}? Temuan tetap ada, hanya tidak lagi terhubung.">
                    @csrf @method('DELETE')
                    <x-button type="submit" variant="danger" icon="delete">Hapus</x-button>
                </form>
            @endif
        </div>
    </x-card>

    <x-card :title="'Temuan & tindak lanjut ('.$l->rekomendasi->count().')'" padding="md">
        @include('tindak_lanjut._table', ['list' => $l->rekomendasi, 'tableKey' => 'tl-laporan'])
    </x-card>
</div>
@endsection
