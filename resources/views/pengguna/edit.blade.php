@extends('layouts.app')

@section('title', 'Ubah Akun')

@php $breadcrumbs = [['label' => 'Pengguna', 'url' => route('pengguna.index')], ['label' => $u->username]]; @endphp

@section('content')
<div class="max-w-3xl">
    <x-page-header :title="'Ubah akun '.$u->username" />
    @include('pengguna._form', ['action' => route('pengguna.update', $u), 'method' => 'PUT', 'submit' => 'Simpan'])
</div>
@endsection
