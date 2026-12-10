@extends('layouts.app')

@section('title', 'Tambah Tugas')

@php $breadcrumbs = [['label' => 'Agenda Kerja', 'url' => route('tugas.index')], ['label' => 'Tambah tugas']]; @endphp

@section('content')
<div class="max-w-4xl">
    <x-page-header title="Tambah Tugas" subtitle="Isi sub-tugas agar progres terhitung otomatis; link dokumen bisa ditambahkan setelah disimpan" />
    @include('tugas._form', ['action' => route('tugas.store'), 'method' => 'POST', 'submit' => 'Simpan tugas'])
</div>
@include('tugas.js')
@endsection
