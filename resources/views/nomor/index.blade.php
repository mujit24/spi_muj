@extends('layouts.app')

@section('title', 'Register Nomor SPI')

@section('content')
    <x-page-header accent="dark" title="Register Nomor SPI {{ config('spi.tahun') }}"
        subtitle="Satu urutan nomor untuk semua surat SPI. Nomor ST, PKA & laporan tercatat otomatis; surat lain dicatat di sini.">
        <x-slot:actions>
            <span class="self-center px-4 py-2 rounded-full bg-primary-container/40 text-title-sm">Nomor berikutnya: <b>{{ sprintf('%03d', $berikutnya) }}</b></span>
            @if (auth()->user()->role === 'SPI')
                <x-button icon="add" :href="route('nomor.create')">Catat nomor</x-button>
            @endif
        </x-slot:actions>
    </x-page-header>

    @include('nomor._filter')
    @include('nomor._table')
@endsection
