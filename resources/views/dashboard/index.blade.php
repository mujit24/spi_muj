@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @include('dashboard._sambutan')
    @include('dashboard._ringkasan')
    @include('dashboard._agenda')

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-space-lg">
        {{-- Penugasan triwulan berjalan --}}
        <x-card class="xl:col-span-4" :title="'Penugasan TW '.$twNow.' berjalan'" :subtitle="'Triwulan '.$twNow.' '.config('spi.tahun').' · semua kategori'">
            <div class="space-y-2">
                @forelse ($berjalan->values() as $i => $p)
                    <a href="{{ route('penugasan.show', $p) }}" class="w-full text-left p-space-md rounded-2xl flex gap-3 {{ $i === 0 ? 'bg-inverse-surface text-inverse-on-surface' : 'bg-surface-container-low hover:bg-surface-container' }}">
                        <div class="w-10 h-10 rounded-xl {{ $i === 0 ? 'bg-primary-container text-on-primary-fixed' : 'bg-surface-container-highest' }} grid place-items-center shrink-0"><x-icon :name="$p->kat()['icon']" class="text-[20px]" /></div>
                        <div class="min-w-0 flex-1">
                            <div class="text-title-sm truncate">{{ $p->judul }}</div>
                            <div class="text-body-sm {{ $i === 0 ? 'text-inverse-on-surface/70' : 'text-on-surface-variant' }}">{{ $p->unit?->name }} · {{ config('spi.tahap.'.$p->tahap) }}</div>
                            <div class="w-full {{ $i === 0 ? 'bg-white/15' : 'bg-surface-container-high' }} h-1.5 rounded-full mt-2 overflow-hidden"><div class="{{ $i === 0 ? 'bg-primary-container' : 'bg-on-background' }} h-full" style="width: {{ $p->progres() }}%"></div></div>
                        </div>
                    </a>
                @empty
                    <p class="text-body-sm text-on-surface-variant">Tidak ada penugasan di triwulan ini.</p>
                @endforelse
            </div>
        </x-card>

        {{-- Rekomendasi paling mendesak --}}
        <x-card class="xl:col-span-8">
            <div class="flex items-center gap-2"><span class="w-2.5 h-6 rounded-full bg-inverse-surface"></span><h3 class="text-headline-sm">Peringatan Jatuh Tempo Tindak Lanjut</h3></div>
            <p class="text-body-sm text-on-surface-variant ml-4 mb-space-md">Rekomendasi belum selesai, diurutkan dari yang paling mendesak</p>
            @include('tindak_lanjut._table', ['list' => $mendesak, 'tableKey' => 'tl-dashboard'])
            <a href="{{ route('tindak-lanjut.index') }}" class="inline-flex mt-3 text-title-sm text-primary items-center gap-1">Lihat semua <x-icon name="chevron_right" /></a>
        </x-card>
    </div>
@endsection
