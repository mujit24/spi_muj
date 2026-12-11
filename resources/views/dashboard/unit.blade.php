{{--
    Dashboard auditee (DashboardController::unit): tindak lanjut divisi (MUJ Holding) / seluruh anak perusahaan.
    User: yang perlu diisi/dilengkapi · Admin: antrean approval sebelum diteruskan ke SPI.
--}}
@extends('layouts.app')
@use('App\Services\Spi\Fmt')

@section('title', 'Dashboard')

@php
    $admin = $user->peran_unit === 'ADMIN';
    $ap = $user->unit?->type === 'Anak Perusahaan';
    $st = config('spi.status_tl');
    $antrean = $admin ? $menungguApproval : $perluIsi;
@endphp

@section('content')
    <x-page-header :title="'Tindak Lanjut '.($user->unit?->name ?? '')"
                   :subtitle="($ap ? 'Seluruh divisi/bagian '.$user->unit?->name : 'Divisi di MUJ Holding').' · '.$user->name.' · '.($admin ? 'Admin (approval)' : 'User (pengisi tindak lanjut)')">
        <x-slot:actions>
            <x-button variant="secondary" icon="grid_on" :href="route('tindak-lanjut.export')">Unduh Excel</x-button>
            <x-button icon="fact_check" :href="route('tindak-lanjut.index')">Buka tindak lanjut</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-2 lg:grid-cols-5 gap-space-md mb-space-md">
        <div class="col-span-2 lg:col-span-1 bg-inverse-surface text-inverse-on-surface rounded-3xl p-space-md shadow-sm">
            <div class="text-label-sm uppercase opacity-80">Penyelesaian TL</div>
            <div class="text-display-lg leading-none mt-1">{{ $pctSesuai }}%</div>
            <div class="h-2 rounded-full bg-inverse-on-surface/20 mt-3 overflow-hidden"><div class="h-full bg-primary-container" style="width: {{ $pctSesuai }}%"></div></div>
            <div class="text-label-sm opacity-80 mt-2">{{ $status['S'] }} sesuai dari {{ $rs->count() - $status['TPTD'] }} rekomendasi</div>
        </div>
        @foreach ([
            ['Total rekomendasi', $rs->count(), 'list_alt', null],
            [$admin ? 'Menunggu approval Anda' : 'Perlu diisi / dilengkapi', $antrean->count(), $admin ? 'approval' : 'edit_note', $admin ? 'APRV' : 'BTL'],
            ['Menunggu verifikasi SPI', $status['VERIF'], 'hourglass_top', 'VERIF'],
            ['Lewat jatuh tempo', $lewatTempo->count(), 'event_busy', 'OD'],
        ] as [$l, $n, $ic, $kode])
            <a href="{{ route('tindak-lanjut.index', $kode ? ['st' => $kode] : []) }}" class="bg-surface-container-lowest rounded-3xl p-space-md shadow-sm hover:ring-1 ring-on-background/20 {{ $kode === 'OD' && $n ? 'bg-error-container/30' : '' }}">
                <x-icon :name="$ic" class="text-[22px] {{ $kode === 'OD' && $n ? 'text-error' : '' }}" />
                <div class="text-headline-sm mt-1">{{ $n }}</div>
                <div class="text-label-sm text-on-surface-variant">{{ $l }}</div>
            </a>
        @endforeach
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-[minmax(0,1fr)_380px] gap-space-md items-start">
        <x-card padding="md">
            <h3 class="text-title-md font-bold mb-1">{{ $admin ? 'Menunggu approval Anda' : 'Perlu diisi / dilengkapi' }}</h3>
            <p class="text-body-sm text-on-surface-variant mb-3">
                @if ($admin)
                    Isian User yang perlu Anda periksa. Setujui agar diteruskan ke SPI, atau kembalikan dengan catatan.
                @else
                    Isi tanggapan, rencana aksi, dan realisasi beserta buktinya, lalu ajukan{{ $adaAdmin ? ' ke Admin unit untuk approval sebelum diteruskan ke SPI' : ' ke SPI untuk verifikasi' }}.
                @endif
            </p>
            @forelse ($antrean->take(10) as $r)
                <a href="{{ route('tindak-lanjut.show', $r) }}" class="flex items-start gap-3 py-3 border-t border-surface-container-high first:border-t-0 hover:bg-surface-container-low/60 -mx-2 px-2 rounded-xl">
                    <span class="text-label-sm font-mono font-bold w-12 shrink-0 pt-0.5">{{ $r->kode }}</span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-body-sm font-semibold">{{ $r->judul() }}</span>
                        <span class="block text-label-sm text-on-surface-variant">{{ $r->namaPemeriksaan() }}{{ $r->nomorLaporan() ? ' · '.$r->nomorLaporan() : '' }}</span>
                    </span>
                    <span class="shrink-0 text-right">
                        <x-badge-status :status="$r->status" />
                        @if ($r->jatuh_tempo)<span class="block text-label-sm mt-1 {{ $r->lewatTempo() ? 'text-error font-bold' : 'text-on-surface-variant' }}">target {{ Fmt::tgl($r->jatuh_tempo) }}</span>@endif
                    </span>
                </a>
            @empty
                <p class="text-body-sm text-on-surface-variant py-4 text-center">Tidak ada.</p>
            @endforelse
            @if ($antrean->count() > 10)
                <a href="{{ route('tindak-lanjut.index', ['st' => $admin ? 'APRV' : 'BTL']) }}" class="block mt-2 text-body-sm font-bold underline">Lihat semua ({{ $antrean->count() }})</a>
            @endif
        </x-card>

        <div class="space-y-space-md">
            <x-card padding="md">
                <h3 class="text-title-md font-bold mb-3">Status tindak lanjut</h3>
                @foreach ($st as $kode => $s)
                    @php $n = $status[$kode] ?? 0; $pct = $rs->count() ? round($n / $rs->count() * 100) : 0; @endphp
                    <a href="{{ route('tindak-lanjut.index', ['st' => $kode]) }}" class="block mb-2 hover:opacity-80">
                        <div class="flex justify-between text-body-sm"><span>{{ $s['l'] }}</span><b>{{ $n }}</b></div>
                        <div class="h-2 rounded-full bg-surface-container-high overflow-hidden mt-1"><div class="h-full" style="width: {{ $pct }}%; background: {{ $s['hex'] }}"></div></div>
                    </a>
                @endforeach
            </x-card>
            <x-card padding="md">
                <h3 class="text-title-md font-bold mb-3">Per pemeriksaan</h3>
                @forelse ($perPemeriksaan as $nama => $x)
                    <div class="mb-3">
                        <div class="flex justify-between gap-2 text-body-sm"><span class="min-w-0">{{ $nama }}</span><b class="shrink-0">{{ $x['sesuai'] }}/{{ $x['total'] }}</b></div>
                        @if ($x['nomor'])<div class="text-label-sm text-on-surface-variant">{{ $x['nomor'] }}</div>@endif
                        <div class="h-1.5 rounded-full bg-surface-container-high overflow-hidden mt-1"><div class="h-full bg-tertiary" style="width: {{ $x['total'] ? round($x['sesuai'] / $x['total'] * 100) : 0 }}%"></div></div>
                    </div>
                @empty
                    <p class="text-body-sm text-on-surface-variant">Belum ada rekomendasi untuk unit ini.</p>
                @endforelse
            </x-card>
        </div>
    </div>
@endsection
