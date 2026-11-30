@extends('layouts.app')

@section('title', 'Ubah '.$r->kode)

@php
    $breadcrumbs = [
        ['label' => 'Monitoring TL', 'url' => route('tindak-lanjut.index')],
        ['label' => $r->kode, 'url' => route('tindak-lanjut.show', $r)],
        ['label' => 'Ubah'],
    ];
@endphp

@section('content')
<div class="max-w-4xl">
    <x-page-header :title="'Ubah temuan '.$r->kode" subtitle="Isian tindak lanjut auditee tidak berubah" />
    @include('tindak_lanjut._form', ['action' => route('tindak-lanjut.update', $r), 'method' => 'PUT', 'submit' => 'Simpan perubahan'])
</div>
@endsection
