@extends('layouts.app')

@section('title', 'Matriks per Unit')

@section('content')
    <x-page-header title="Matriks Tindak Lanjut per Unit" subtitle="Divisi & anak perusahaan · siap untuk laporan ke Direksi / Komite Audit" />
    @include('matriks._table')
@endsection
