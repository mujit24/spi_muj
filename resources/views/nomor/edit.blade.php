@extends('layouts.app')

@section('title', 'Ubah '.$n->nomor)

@php $breadcrumbs = [['label' => 'Register Nomor', 'url' => route('nomor.index')], ['label' => $n->nomor]]; @endphp

@section('content')
<div class="max-w-4xl">
    <x-page-header :title="'Ubah '.$n->nomor" />
    @include('nomor._form', ['action' => route('nomor.update', $n), 'method' => 'PUT', 'submit' => 'Simpan'])
</div>
@endsection
