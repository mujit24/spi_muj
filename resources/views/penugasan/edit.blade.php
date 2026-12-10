@extends('layouts.app')

@section('title', 'Ubah '.$penugasan->kode)

@php
    $breadcrumbs = [
        ['label' => 'RKAT · PKAT '.config('spi.tahun'), 'url' => route('rkat.pkat', ['tahun' => config('spi.tahun')])],
        ['label' => $penugasan->kode, 'url' => route('penugasan.show', $penugasan)],
        ['label' => 'Ubah'],
    ];
@endphp

@section('content')
<div class="max-w-4xl">
    <div class="flex items-center gap-3 mb-space-md">
        <div class="w-11 h-11 rounded-2xl bg-primary-container text-on-primary-fixed grid place-items-center"><x-icon name="edit_note" class="text-[22px]" /></div>
        <div>
            <h2 class="text-headline-md">Ubah penugasan {{ $penugasan->kode }}</h2>
            <p class="text-body-sm text-on-surface-variant">Simpan lalu unduh ulang dokumen untuk mendapat versi terbaru</p>
        </div>
    </div>

    @include('penugasan._form', [
        'action' => route('penugasan.update', $penugasan),
        'method' => 'PUT',
        'submit' => 'Simpan & buat ulang dokumen',
    ])
</div>
@endsection

@include('penugasan.js')
