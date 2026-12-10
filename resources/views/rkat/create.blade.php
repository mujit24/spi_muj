@extends('layouts.app')

@section('title', 'Tambah Kegiatan RKAT')

@php $breadcrumbs = [['label' => 'RKAT MUJ Group', 'url' => route('rkat.index', ['tahun' => $k->tahun])], ['label' => 'Tambah kegiatan']]; @endphp

@section('content')
<div class="max-w-6xl">
    <x-page-header :title="'Tambah Kegiatan RKAT '.$k->tahun" subtitle="Isi kegiatan, lalu rencana untuk tiap entitas (Holding / MUJI / ENM)" />
    @include('rkat._form', ['action' => route('rkat.store'), 'method' => 'POST', 'submit' => 'Simpan kegiatan'])
</div>
@endsection
