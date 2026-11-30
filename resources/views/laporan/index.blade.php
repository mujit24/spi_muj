@extends('layouts.app')

@section('title', 'Laporan')

@section('content')
    <x-page-header title="Laporan Hasil Pengawasan {{ config('spi.tahun') }}" subtitle="LHA · LHR · LHE · laporan pengujian — terhubung ke Surat Tugas dan temuan tindak lanjutnya">
        <x-slot:actions>
            @if (auth()->user()->role === 'SPI')
                <x-button icon="add" :href="route('laporan.create')">Tambah laporan</x-button>
            @endif
        </x-slot:actions>
    </x-page-header>

    @include('laporan._filter')
    @include('laporan._table')
@endsection
