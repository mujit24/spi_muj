@extends('layouts.app')

@section('title', 'Tambah Laporan')

@php $breadcrumbs = [['label' => 'Laporan', 'url' => route('laporan.index')], ['label' => 'Tambah laporan']]; @endphp

@section('content')
<div class="max-w-4xl">
    <x-page-header title="Tambah Laporan" subtitle="Nomor laporan otomatis tercatat di Register Nomor SPI; penugasan sumber ditandai selesai" />
    @include('laporan._form', ['action' => route('laporan.store'), 'method' => 'POST', 'submit' => 'Simpan laporan'])
</div>
@endsection
