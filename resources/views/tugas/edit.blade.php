@extends('layouts.app')

@section('title', 'Ubah '.$t->judul)

@php $breadcrumbs = [['label' => 'Agenda Kerja', 'url' => route('tugas.index')], ['label' => $t->judul, 'url' => route('tugas.show', $t)], ['label' => 'Ubah']]; @endphp

@section('content')
<div class="max-w-4xl">
    <x-page-header :title="'Ubah tugas'" :subtitle="$t->judul" />
    @include('tugas._form', ['action' => route('tugas.update', $t), 'method' => 'PUT', 'submit' => 'Simpan'])
</div>
@endsection
