@extends('layouts.app')

@section('title', 'Tambah Akun')

@php $breadcrumbs = [['label' => 'Pengguna', 'url' => route('pengguna.index')], ['label' => 'Tambah akun']]; @endphp

@section('content')
<div class="max-w-3xl">
    <x-page-header title="Tambah Akun" subtitle="Akun auditee hanya melihat & mengisi tindak lanjut unitnya sendiri" />
    @include('pengguna._form', ['action' => route('pengguna.store'), 'method' => 'POST', 'submit' => 'Buat akun'])
</div>
@endsection
