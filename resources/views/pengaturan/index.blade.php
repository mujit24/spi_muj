@extends('layouts.app')

@section('title', 'Pengaturan & Tim')

@section('content')
    <x-page-header accent="dark" title="Pengaturan & Tim" subtitle="Data di sini dipakai pada Surat Tugas, PKA dan KKP" />

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-space-md">
        <x-card title="Tim Satuan Pengawas Internal" subtitle="NIK dan jabatan tampil di tabel Surat Tugas">
            @include('pengaturan._tim_table')
            @include('pengaturan._tim_form')
        </x-card>

        <x-card title="Kop, penandatangan & penomoran">
            @include('pengaturan._form_kop')

            <div class="mt-space-lg text-label-sm uppercase text-on-surface-variant mb-1">Kategori penugasan &amp; template prosedur bawaan</div>
            <div class="space-y-1.5">
                @foreach (config('spi_kategori') as $K)
                    <div class="flex items-center justify-between gap-2 text-body-sm bg-surface-container-low rounded-xl px-3 py-2">
                        <span class="flex items-center gap-2"><x-icon :name="$K['icon']" />{{ $K['label'] }}</span>
                        <span class="text-on-surface-variant text-right">{{ config('spi_prosedur.'.$K['template'].'.nama') }}</span>
                    </div>
                @endforeach
            </div>
            <div class="mt-space-md text-body-sm text-on-surface-variant">
                <b class="text-on-surface">Hak akses:</b> SPI — input &amp; verifikasi semua unit · Pimpinan — lihat semua · Auditee — hanya unitnya.
            </div>
        </x-card>
    </div>
@endsection
