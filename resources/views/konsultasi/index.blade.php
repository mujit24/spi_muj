@extends('layouts.app')
@use('App\Services\Spi\Fmt')

@section('title', 'Konsultasi')

@section('content')
<div class="max-w-3xl">
    <x-page-header title="Konsultasi ke SPI" subtitle="Riwayat permintaan konsultasi unit Anda">
        <x-slot:actions>
            <x-button icon="add" :href="route('konsultasi.create')">Ajukan konsultasi</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-2">
        @forelse ($list as $p)
            <div class="bg-surface-container-lowest rounded-2xl p-3 shadow-sm flex items-center justify-between gap-3">
                <div>
                    <div class="text-title-sm">{{ $p->judul }}</div>
                    <div class="text-label-sm text-on-surface-variant">{{ $p->kode }} · diajukan {{ Fmt::tgl($p->mulai) }} · target {{ Fmt::tgl($p->selesai) }}</div>
                </div>
                <x-badge-tahap :tahap="$p->tahap" />
            </div>
        @empty
            <x-card><p class="text-body-sm text-on-surface-variant">Belum ada permintaan konsultasi.</p></x-card>
        @endforelse
    </div>
</div>
@endsection
