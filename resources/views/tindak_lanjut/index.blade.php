@extends('layouts.app')

@section('title', $auditee ? 'Tindak Lanjut Saya' : 'Monitoring Tindak Lanjut')

@php
    $spi = auth()->user()->role === 'SPI';
    $unitExport = $auditee ? null : ($filter['unit'] !== 'all' ? $filter['unit'] : 'all');
@endphp

@section('content')
    <x-page-header accent="dark"
        :title="$auditee ? 'Tindak Lanjut '.(auth()->user()->unit?->name ?? auth()->user()->unit_code) : 'Monitoring Tindak Lanjut (TLHP)'"
        :subtitle="$auditee
            ? 'Klik baris untuk mengisi Tanggapan, Rencana Aksi, Waktu Pelaksanaan, Realisasi, Bukti/Link dan Waktu Realisasi.'
            : 'Format Tindak Lanjut SPI · klik baris untuk detail, catatan & verifikasi SPI.'">
        <x-slot:actions>
            <x-button variant="success" icon="grid_on" :href="route('tindak-lanjut.export', $unitExport ? ['unit' => $unitExport] : [])">Unduh Excel / GSheet</x-button>
            @if ($spi)
                <x-button variant="secondary" icon="upload_file" data-modal-open="modalImport">Impor Excel</x-button>
                <x-button icon="add" :href="route('tindak-lanjut.create', $filter['unit'] !== 'all' ? ['unit' => $filter['unit']] : [])">Tambah temuan</x-button>
            @endif
        </x-slot:actions>
    </x-page-header>

    @if ($auditee && $belumDiisi)
        <x-alert type="warning" :dismissible="false">
            Ada <b>{{ $belumDiisi }} rekomendasi</b> yang realisasinya belum diisi. Mohon diperbarui beserta bukti/link realisasi.
        </x-alert>
    @endif

    @include('tindak_lanjut._filter')

    <x-card padding="md">
        @include('tindak_lanjut._table', ['list' => $list])
    </x-card>
@endsection

@if ($spi)
    @push('modals')
        @include('tindak_lanjut._modal_import')
    @endpush
@endif
