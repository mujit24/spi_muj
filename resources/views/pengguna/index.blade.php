@extends('layouts.app')

@section('title', 'Pengguna')

@section('content')
    <x-page-header accent="dark" title="Pengguna" subtitle="Akun SPI, Pimpinan, dan Auditee (User & Admin per divisi/anak perusahaan) · verifikasi pendaftaran">
        <x-slot:actions>
            <x-button icon="person_add" :href="route('pengguna.create')">Tambah akun</x-button>
        </x-slot:actions>
    </x-page-header>
    @include('pengguna._menunggu')
    @include('pengguna._table')
@endsection
