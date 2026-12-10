@extends('layouts.app')

@section('title', 'Ubah Kegiatan RKAT')

@php $breadcrumbs = [['label' => 'RKAT MUJ Group', 'url' => route('rkat.index', ['tahun' => $k->tahun])], ['label' => 'Ubah kegiatan']]; @endphp

@section('content')
<div class="max-w-6xl">
    <x-page-header :title="'Ubah: '.$k->nama_kegiatan" :subtitle="'RKAT '.$k->tahun.' · baris entitas yang dihapus ikut menghapus realisasinya'">
        <x-slot:actions>
            <form method="POST" action="{{ route('rkat.destroy', $k) }}">
                @csrf @method('DELETE')
                <x-button type="submit" variant="danger" icon="delete" data-confirm="Hapus kegiatan &quot;{{ $k->nama_kegiatan }}&quot; beserta seluruh rencana & realisasinya?">Hapus kegiatan</x-button>
            </form>
        </x-slot:actions>
    </x-page-header>
    @include('rkat._form', ['action' => route('rkat.update', $k), 'method' => 'PUT', 'submit' => 'Simpan perubahan'])
</div>
@endsection
