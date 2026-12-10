@extends('layouts.app')
@use('App\Services\Spi\Fmt')

@section('title', $t->judul)

@php
    $spi = auth()->user()->role === 'SPI';
    [$kode, $label, $warna] = $t->status();
    $pr = $t->progres();
    $breadcrumbs = [['label' => 'Agenda Kerja', 'url' => route('tugas.index')], ['label' => \Illuminate\Support\Str::limit($t->judul, 50)]];
@endphp

@section('content')
<div class="grid grid-cols-1 xl:grid-cols-3 gap-space-md max-w-7xl">
    <div class="xl:col-span-2 space-y-space-md">
        <x-card>
            <div class="flex items-start gap-3 pb-space-md">
                <div class="w-11 h-11 rounded-2xl bg-primary-container text-on-primary-fixed grid place-items-center shrink-0"><x-icon :name="$t->selesai() ? 'task_alt' : 'pending_actions'" class="text-[22px]" /></div>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap gap-1 mb-1">
                        <span class="px-2.5 py-0.5 rounded-full text-label-sm font-bold {{ $warna }}">{{ $label }}</span>
                        <span class="px-2.5 py-0.5 rounded-full text-label-sm font-bold {{ config('spi.tugas_prioritas.'.$t->prioritas) }}">Prioritas {{ $t->prioritas }}</span>
                        @if ($t->kategori)<span class="px-2.5 py-0.5 rounded-full text-label-sm bg-surface-container-high">{{ $t->kategori }}</span>@endif
                    </div>
                    <h1 class="text-headline-sm {{ $t->selesai() ? 'line-through opacity-70' : '' }}">{{ $t->judul }}</h1>
                </div>
            </div>

            {{-- progres --}}
            <div class="rounded-2xl bg-surface-container-low p-space-md mb-space-md">
                <div class="flex items-end justify-between mb-2">
                    <span class="text-label-sm uppercase text-on-surface-variant">Progres</span>
                    <span class="text-headline-sm leading-none">{{ $pr }}%</span>
                </div>
                <div class="w-full bg-surface-container-high h-3 rounded-full overflow-hidden"><div class="h-full transition-all {{ $pr === 100 ? 'bg-tertiary' : 'bg-on-background' }}" style="width: {{ $pr }}%"></div></div>
                <p class="text-label-sm text-on-surface-variant mt-1.5">
                    @if ($t->sub->isEmpty())
                        Tanpa sub-tugas — progres diisi lewat tombol "Update progres", atau tambahkan sub-tugas di bawah agar terhitung otomatis.
                    @else
                        {{ $t->sub->whereNotNull('selesai_at')->count() }} dari {{ $t->sub->count() }} sub-tugas selesai. Tugas otomatis selesai saat semua sub-tugas dicentang.
                    @endif
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-2 text-body-sm mb-space-md">
                @foreach ([
                    ['Mulai', Fmt::tglPanjang($t->mulai)], ['Tenggat', Fmt::tglPanjang($t->tenggat)],
                    ['PIC', $t->pic?->name ?? '–'], ['Pengingat', 'mulai H-'.$t->ingatkan_hari.' ('.Fmt::tgl($t->tenggat->copy()->subDays($t->ingatkan_hari)).')'],
                    ['Penugasan', $t->penugasan ? ($t->penugasan->st_no ?: $t->penugasan->kode) : '–'], ['Selesai', $t->selesai_at ? Fmt::tgl($t->selesai_at) : '–'],
                ] as [$k, $v])
                    <div class="flex justify-between gap-3 border-b border-surface-container-high py-1.5"><span class="text-on-surface-variant">{{ $k }}</span><b class="text-right">{{ $v }}</b></div>
                @endforeach
            </div>
            @if ($t->deskripsi)<p class="text-body-sm whitespace-pre-line mb-space-md">{{ $t->deskripsi }}</p>@endif

            <div class="flex flex-wrap justify-end gap-2 pt-space-md border-t border-surface-container-high">
                @if ($t->penugasan)
                    <x-button variant="secondary" icon="folder_open" :href="route('penugasan.show', $t->penugasan)">Lihat penugasan</x-button>
                @endif
                @if ($spi)
                    <x-button variant="accent" icon="trending_up" data-modal-open="progres-{{ $t->id }}">Update progres</x-button>
                    <form action="{{ route('tugas.selesai', $t) }}" method="POST" @if (! $t->selesai() && $t->sub->whereNull('selesai_at')->isNotEmpty()) data-confirm="Tandai selesai? Semua sub-tugas yang belum dicentang ikut ditandai selesai." @endif>
                        @csrf
                        <x-button type="submit" :variant="$t->selesai() ? 'secondary' : 'success'" :icon="$t->selesai() ? 'undo' : 'task_alt'">{{ $t->selesai() ? 'Buka lagi' : 'Tandai selesai' }}</x-button>
                    </form>
                    <x-button variant="secondary" icon="edit" :href="route('tugas.edit', $t)">Ubah</x-button>
                    <form action="{{ route('tugas.destroy', $t) }}" method="POST" data-confirm="Hapus tugas &quot;{{ $t->judul }}&quot; beserta sub-tugas dan link dokumennya?">
                        @csrf @method('DELETE')
                        <x-button type="submit" variant="danger" icon="delete">Hapus</x-button>
                    </form>
                @endif
            </div>
        </x-card>

        @include('tugas._sub')
    </div>

    <div class="space-y-space-md">
        @include('tugas._dokumen')
        @include('tugas._riwayat')
    </div>
</div>
@if ($spi)
    @push('modals')
        @include('tugas._modal_progres', ['t' => $t])
    @endpush
@endif
@endsection
