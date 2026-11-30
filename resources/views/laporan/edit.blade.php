@extends('layouts.app')

@section('title', 'Ubah '.$l->nomor)

@php $breadcrumbs = [['label' => 'Laporan', 'url' => route('laporan.index')], ['label' => $l->nomor, 'url' => route('laporan.show', $l)], ['label' => 'Ubah']]; @endphp

@section('content')
<div class="max-w-4xl">
    <x-page-header :title="'Ubah laporan '.$l->nomor" />
    @include('laporan._form', ['action' => route('laporan.update', $l), 'method' => 'PUT', 'submit' => 'Simpan perubahan'])
</div>
@endsection
