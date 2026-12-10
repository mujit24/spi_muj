@extends('layouts.app')

@section('title', 'Agenda Kerja')

@section('content')
    <x-page-header title="Agenda Kerja SPI" subtitle="To-do list tim · sub-tugas & progres otomatis · Gantt chart · pengingat tenggat · link dokumen">
        <x-slot:actions>
            <x-button variant="secondary" icon="notifications_active" data-minta-notif data-tip="Tampilkan pengingat sebagai notifikasi di browser ini">Notifikasi browser</x-button>
            @if (auth()->user()->role === 'SPI')
                <x-button icon="add" :href="route('tugas.create')">Tambah tugas</x-button>
            @endif
        </x-slot:actions>
    </x-page-header>

    @include('tugas._ringkasan')
    @include('tugas._pengingat')
    @include('tugas._filter')

    @if ($filter['tampilan'] === 'gantt')
        @include('tugas._gantt')
    @elseif ($filter['tampilan'] === 'kalender')
        @include('tugas._kalender')
    @elseif ($filter['tampilan'] === 'papan')
        @include('tugas._papan')
    @else
        @include('tugas._table')
    @endif
@endsection
