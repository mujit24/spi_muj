@extends('layouts.app')

@section('title', 'Ajukan Konsultasi')

@php $breadcrumbs = [['label' => 'Konsultasi', 'url' => route('konsultasi.index')], ['label' => 'Ajukan']]; @endphp

@section('content')
<div class="max-w-3xl">
    <x-page-header title="Ajukan Konsultasi ke SPI" subtitle="Permintaan masuk ke daftar penugasan SPI sebagai Konsultasi (Non-PKAT)" />
    <x-card>
        @include('konsultasi._form')
    </x-card>
</div>
@endsection
