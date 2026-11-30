@extends('layouts.app')

@section('title', 'Catat Nomor')

@php $breadcrumbs = [['label' => 'Register Nomor', 'url' => route('nomor.index')], ['label' => 'Catat nomor']]; @endphp

@section('content')
<div class="max-w-4xl">
    <x-page-header title="Catat Nomor Surat SPI" subtitle="Surat pemberitahuan, konfirmasi, nota dinas, dll." />
    @include('nomor._form', ['action' => route('nomor.store'), 'method' => 'POST', 'submit' => 'Catat'])
</div>
@endsection
