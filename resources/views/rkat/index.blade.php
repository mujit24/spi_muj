{{--
    RKAT SPI MUJ Group — tiga tab dengan filter bersama (tahun, entitas, bulan):
      rencana   → rkat._rencana   (penyusunan RKAT, format sheet "PRINT FORMAT RKAT - PENUGASAN")
      realisasi → rkat._realisasi (isian realisasi per bulan)
      laporan   → rkat._laporan   (template laporan bulanan + narasi, unduh PDF/Excel)
      pkat      → rkat._pkat      (PKAT/penugasan tahun itu + nomor & link laporan; RkatPkatController)
    Data: RkatRekap::buat() + $f (filter) + $tab.
--}}
@extends('layouts.app')

@section('title', 'RKAT MUJ Group')

@php
    $spi = auth()->user()->role === 'SPI';
    $qs = ['tahun' => $f['tahun'], 'entitas' => $f['entitas'], 'bulan' => $f['bulan']];
    $rute = ['rencana' => 'rkat.index', 'realisasi' => 'rkat.realisasi', 'laporan' => 'rkat.laporan', 'pkat' => 'rkat.pkat'][$tab];
    // tautan dengan filter aktif: $q(['entitas' => 'ENM']) atau $q([], 'rkat.laporan')
    $q = fn (array $ubah, ?string $r = null) => route($r ?? $rute, array_merge($qs, $ubah));
@endphp

@section('content')
    <x-page-header :title="($tab === 'pkat' ? 'PKAT & Laporan SPI ' : 'RKAT SPI ').$labelEntitas.' '.$f['tahun']"
:subtitle="$tab === 'pkat' ? 'Penugasan PKAT & di luar PKAT (ad-hoc, konsultasi) beserta nomor & link laporan hasilnya' : 'Penyusunan RKAT Holding & Anak Perusahaan · realisasi bulanan · laporan bulanan pelaksanaan RKAT'">
        <x-slot:actions>
            @if ($tab === 'pkat')
                <x-button variant="secondary" icon="picture_as_pdf" :href="route('dokumen.pkat', ['format' => 'pdf', 'tahun' => $f['tahun']])">PKAT PDF</x-button>
                <x-button variant="success" icon="grid_on" :href="route('dokumen.pkat', ['format' => 'xlsx', 'tahun' => $f['tahun']])">PKAT Excel</x-button>
                @if ($spi)
                    <x-button icon="add" :href="route('penugasan.create')">Penugasan baru</x-button>
                @endif
            @elseif ($tab === 'laporan')
                <x-button variant="secondary" icon="picture_as_pdf" :href="route('rkat.laporan.unduh', ['format' => 'pdf'] + $qs)">Laporan PDF</x-button>
                <x-button variant="secondary" icon="table_view" :href="route('rkat.laporan.unduh', ['format' => 'xlsx'] + $qs)">Laporan Excel</x-button>
            @else
                <x-button variant="secondary" icon="picture_as_pdf" :href="route('rkat.unduh', ['format' => 'pdf'] + $qs)">RKAT PDF</x-button>
                <x-button variant="secondary" icon="table_view" :href="route('rkat.unduh', ['format' => 'xlsx'] + $qs)">RKAT Excel</x-button>
            @endif
            @if ($spi && $tab === 'rencana')
                <x-button icon="add" :href="route('rkat.create', $qs)">Tambah kegiatan</x-button>
            @endif
        </x-slot:actions>
    </x-page-header>

    @include('rkat._filter')
    @if ($tab !== 'pkat')
        @include('rkat._ringkasan')
    @endif
    @include('rkat._'.$tab)
@endsection
