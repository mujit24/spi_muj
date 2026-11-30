@extends('layouts.app')

@section('title', 'Tambah Temuan')

@php $breadcrumbs = [['label' => 'Monitoring TL', 'url' => route('tindak-lanjut.index')], ['label' => 'Tambah temuan']]; @endphp

@section('content')
<div class="max-w-4xl">
    <x-page-header title="Tambah Temuan & Rekomendasi" subtitle="Baris baru pada format Tindak Lanjut SPI — muncul di menu Tindak Lanjut auditee untuk ditanggapi" />
    @include('tindak_lanjut._form', ['action' => route('tindak-lanjut.store'), 'method' => 'POST', 'submit' => 'Simpan & kirim ke auditee'])
</div>
@endsection
