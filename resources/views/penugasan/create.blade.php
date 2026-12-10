@extends('layouts.app')

@section('title', 'Input Penugasan')

@php
    $breadcrumbs = [['label' => 'RKAT · PKAT '.config('spi.tahun'), 'url' => route('rkat.pkat', ['tahun' => config('spi.tahun')])], ['label' => 'Input penugasan']];
@endphp

@section('content')
<div class="max-w-4xl">
    <div class="flex items-center gap-3 mb-space-md">
        <div class="w-11 h-11 rounded-2xl bg-primary-container text-on-primary-fixed grid place-items-center"><x-icon name="add_moderator" class="text-[22px]" /></div>
        <div>
            <h2 class="text-headline-md">Input Penugasan Pengawasan</h2>
            <p class="text-body-sm text-on-surface-variant">Setelah disimpan, Surat Tugas (PDF/Excel), Program Kerja Audit (PDF/Excel) dan Kertas Kerja (Excel) langsung siap diunduh</p>
        </div>
    </div>

    @include('penugasan._form', [
        'action' => route('penugasan.store'),
        'method' => 'POST',
        'submit' => 'Terbitkan & daftarkan penugasan',
    ])
</div>
@endsection

@include('penugasan.js')
