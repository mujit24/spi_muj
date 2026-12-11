@extends('layouts.app')
@use('App\Services\Spi\Fmt')

@section('title', 'Tindak Lanjut '.$r->kode)

@php
    $spi = auth()->user()->role === 'SPI';
    $breadcrumbs = [
        ['label' => auth()->user()->role === 'AUDITEE' ? 'Tindak Lanjut Saya' : 'Monitoring TL', 'url' => route('tindak-lanjut.index')],
        ['label' => $r->kode],
    ];
@endphp

@section('content')
<div class="max-w-4xl">
    <x-card>
        {{-- Judul --}}
        <div class="pb-space-md">
            <div class="text-label-sm uppercase text-on-surface-variant">{{ $r->kode }} · {{ $r->unit?->name }}{{ $r->penugasan ? ' · '.$r->penugasan->kode : '' }}</div>
            <h1 class="text-headline-sm">{{ $r->judul() }}</h1>
        </div>
        <div class="flex flex-wrap items-center gap-2 mb-space-md">
            <x-badge-status :status="$r->status" />
            @if ($r->risiko)<span class="px-3 py-1 rounded-full bg-surface-container-high text-label-sm font-bold">Risiko {{ $r->risiko }}</span>@endif
            @if ($r->lewatTempo())
                <span class="text-label-sm text-error font-bold">Terlewat {{ abs($r->sisaHari()) }} hari dari target {{ Fmt::tgl($r->jatuh_tempo) }}</span>
            @endif
        </div>

        @include('tindak_lanjut._detail_temuan')

        @if ($bisaIsi)
            @include('tindak_lanjut._form_tanggapan')
        @else
            @include('tindak_lanjut._detail_auditee')
        @endif
        @if ($bisaApprove)
            @include('tindak_lanjut._form_approval')
        @endif

        {{-- Catatan & verifikasi SPI --}}
        @if ($r->catatan_spi && ! $bisaVerifikasi)
            <div class="rounded-2xl bg-tertiary-container/20 p-3 mb-space-md">
                <div class="text-label-sm uppercase text-on-surface-variant mb-1">Catatan SPI</div>
                <p class="text-body-sm whitespace-pre-line">{{ $r->catatan_spi }}</p>
            </div>
        @endif
        @if ($bisaVerifikasi)
            @include('tindak_lanjut._form_verifikasi')
        @elseif ($spi && $r->status === 'APRV')
            <p class="text-body-sm text-on-surface-variant mb-space-md"><x-icon name="info" class="text-[16px]" /> Menunggu approval Admin {{ $r->unit?->name }}; verifikasi SPI tersedia setelah disetujui.</p>
        @elseif ($spi && ! $r->selesai())
            <p class="text-body-sm text-on-surface-variant mb-space-md"><x-icon name="info" class="text-[16px]" /> Verifikasi tersedia setelah auditee mengisi tanggapan/realisasi.</p>
        @endif

        <h4 class="text-title-sm mb-2">Riwayat</h4>
        @include('tindak_lanjut._riwayat', ['histori' => $r->histori])

        <div class="flex flex-wrap justify-between gap-2 mt-space-lg pt-space-md border-t border-surface-container-high">
            <x-button variant="ghost" icon="arrow_back" :href="route('tindak-lanjut.index')">Kembali</x-button>
            <div class="flex flex-wrap gap-2">
                @if ($r->penugasan && auth()->user()->role !== 'AUDITEE')
                    <x-button variant="secondary" icon="folder_open" :href="route('penugasan.show', $r->penugasan)">Lihat penugasan</x-button>
                @endif
                @if ($spi)
                    <x-button variant="secondary" icon="edit" :href="route('tindak-lanjut.edit', $r)">Ubah temuan</x-button>
                    <form action="{{ route('tindak-lanjut.destroy', $r) }}" method="POST" data-confirm="Hapus {{ $r->kode }} beserta riwayatnya?">
                        @csrf @method('DELETE')
                        <x-button type="submit" variant="danger" icon="delete">Hapus</x-button>
                    </form>
                @endif
            </div>
        </div>
    </x-card>
</div>
@endsection
