@extends('layouts.app')
@use('App\Services\Spi\Fmt')

@section('title', $p->kode)

@php
    $K = $p->kat();
    $spi = auth()->user()->role === 'SPI';
    $breadcrumbs = [['label' => 'RKAT · PKAT '.config('spi.tahun'), 'url' => route('rkat.pkat', ['tahun' => config('spi.tahun')])], ['label' => $p->kode]];
@endphp

@section('content')
<div class="max-w-4xl">
    <x-card>
        {{-- Judul --}}
        <div class="flex items-start gap-3 pb-space-md">
            <div class="w-11 h-11 rounded-2xl bg-primary-container text-on-primary-fixed grid place-items-center shrink-0"><x-icon :name="$K['icon']" class="text-[22px]" /></div>
            <div>
                <div class="text-label-sm uppercase text-on-surface-variant">{{ $p->kode }} · {{ $K['label'] }} · {{ $p->sumber }}</div>
                <h1 class="text-headline-sm">{{ $p->judul }}</h1>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2 mb-space-md">
            <x-badge-tahap :tahap="$p->tahap" />
            <span class="text-body-sm text-on-surface-variant">{{ $p->unit?->name }} · TW {{ $p->triwulan }}</span>
        </div>

        {{-- Ringkasan --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-2 text-body-sm mb-space-md">
            @foreach ([
                ['Surat tugas', $p->st_no ?: '–'], ['PKA', $p->pka_no ?: '–'], ['Rencana', Fmt::tgl($p->mulai).' – '.Fmt::tgl($p->selesai)],
                ['Ketua tim', $p->ketua?->nama ?? '–'], ['Anggota', $p->anggota->reject(fn ($a) => $a->id === $p->ketua_id)->pluck('nama')->implode(', ') ?: '–'],
                ['Anggaran HP', $p->hp.' hari-orang'], ['Laporan', $p->no_laporan ?: 'Belum terbit'],
            ] as [$k, $v])
                <div class="flex justify-between gap-3 border-b border-surface-container-high py-1.5"><span class="text-on-surface-variant">{{ $k }}</span><b class="text-right">{{ $v }}</b></div>
            @endforeach
        </div>

        {{-- Isian khusus kategori --}}
        <div class="bg-surface-container-low rounded-2xl p-space-md mb-space-md">
            <div class="text-label-sm uppercase text-on-surface-variant mb-2">Isian khusus {{ $K['short'] }}</div>
            <div class="space-y-2 text-body-sm">
                @foreach ($K['fields'] as $f)
                    <div><span class="text-on-surface-variant">{{ $f['label'] }}:</span> <b>{{ ($p->detail[$f['key']] ?? '') ?: '–' }}</b></div>
                @endforeach
            </div>
        </div>

        {{-- Prosedur PKA --}}
        <details class="bg-surface-container-low rounded-2xl p-space-md mb-space-md">
            <summary class="cursor-pointer text-label-sm uppercase text-on-surface-variant">Prosedur audit PKA ({{ $p->prosedur->count() }}) · {{ $p->pka_no ?: 'No. PKA belum diisi' }}</summary>
            <ol class="mt-2 space-y-2 text-body-sm">
                @foreach ($p->prosedur as $x)
                    <li><b>1.{{ $x->urutan }} {{ $x->judul }}</b> <span class="text-on-surface-variant">— {{ $x->uraian }} · KKP {{ $x->urutan }} ({{ count($x->langkah ?? []) }} langkah)</span></li>
                @endforeach
            </ol>
        </details>

        @include('penugasan._laporan')
        @include('penugasan._rekomendasi')

        {{-- Aksi --}}
        <div class="flex flex-wrap justify-end gap-2 mt-space-lg pt-space-md border-t border-surface-container-high">
            @if ($spi)
                <form action="{{ route('penugasan.tahap', $p) }}" method="POST" class="flex gap-2">
                    @csrf @method('PATCH')
                    <select name="tahap" class="fld !w-auto !py-2">
                        @foreach (config('spi.tahap') as $t => $l)
                            <option value="{{ $t }}" @selected($p->tahap === $t)>{{ $l }}</option>
                        @endforeach
                    </select>
                    <x-button type="submit" variant="secondary" size="sm">Ubah tahapan</x-button>
                </form>
                <x-button variant="secondary" icon="edit" :href="route('penugasan.edit', $p)">Edit penugasan</x-button>
                <x-button variant="danger" icon="delete" data-modal-open="modalHapus">Hapus</x-button>
            @endif
            <x-button icon="folder_open" data-modal-open="modalDokumen">Dokumen (ST · PKA · KKP)</x-button>
        </div>
    </x-card>
</div>
@endsection

@push('modals')
    @include('penugasan._modal_dokumen')
    @if ($spi)
        @include('penugasan._modal_hapus')
    @endif
@endpush

@push('scripts')
<script>
    // tombol "Tambah" rekomendasi: tampilkan/sembunyikan form
    document.querySelectorAll('[data-toggle-target]').forEach(b => b.addEventListener('click', () => {
        document.getElementById(b.dataset.toggleTarget).classList.toggle('hidden');
    }));
</script>
@endpush
