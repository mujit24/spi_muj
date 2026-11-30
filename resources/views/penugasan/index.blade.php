@extends('layouts.app')

@section('title', 'PKAT '.config('spi.tahun'))

@section('content')
    <x-page-header :title="'Program Kerja Audit Tahunan '.config('spi.tahun')" subtitle="Penugasan PKAT dan tambahan di luar PKAT (ad-hoc, konsultasi)">
        <x-slot:actions>
            <x-button variant="secondary" icon="picture_as_pdf" :href="route('dokumen.pkat', 'pdf')">PKAT PDF</x-button>
            <x-button variant="success" icon="grid_on" :href="route('dokumen.pkat', 'xlsx')">PKAT Excel / GSheet</x-button>
            @if (auth()->user()->role === 'SPI')
                <x-button icon="add" :href="route('penugasan.create')">Penugasan baru</x-button>
            @endif
        </x-slot:actions>
    </x-page-header>

    @include('penugasan._filter')
    @include('penugasan._table')
@endsection
