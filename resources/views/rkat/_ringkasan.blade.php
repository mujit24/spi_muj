{{-- Kartu capaian (filter aktif) + kartu per entitas saat melihat MUJ Group. Data: $ringkas, $perEntitas --}}
@use('App\Models\Spi\Rkat')
@php $r = $ringkas; @endphp

<div class="grid grid-cols-2 lg:grid-cols-5 gap-space-md mb-space-md">
    @foreach ([
        ['Rencana kegiatan', $r['jumlah'], $r['kegiatan'].' jenis kegiatan', 'account_tree', 'bg-surface-container-lowest'],
        ['Selesai', $r['selesai'], 'target tahunan tercapai', 'task_alt', 'bg-surface-container-lowest'],
        ['Berjalan', $r['berjalan'], ($r['belum'] + $r['tunda']).' belum mulai / ditunda', 'autorenew', 'bg-surface-container-lowest'],
        ['Tertinggal jadwal', $r['tertinggal'], 'di bawah target s.d. '.\App\Services\Spi\Fmt::BULAN[$bulan - 1], 'running_with_errors', $r['tertinggal'] ? 'bg-error-container/50' : 'bg-surface-container-lowest'],
        ['Capaian rata-rata', $r['capaian'].'%', 'terhadap target tahunan', 'donut_large', 'bg-inverse-surface text-inverse-on-surface'],
    ] as [$label, $nilai, $ket, $icon, $bg])
        <div class="{{ $bg }} rounded-3xl p-space-md shadow-sm flex items-center gap-3">
            <div class="w-11 h-11 rounded-2xl bg-primary-container text-on-primary-fixed grid place-items-center shrink-0"><x-icon :name="$icon" class="text-[22px]" /></div>
            <div class="min-w-0">
                <div class="text-headline-sm leading-tight">{{ $nilai }}</div>
                <div class="text-label-sm font-semibold">{{ $label }}</div>
                <div class="text-label-sm opacity-70 truncate">{{ $ket }}</div>
            </div>
        </div>
    @endforeach
</div>

@if ($entitas === 'GROUP' && count($perEntitas) > 1)
    <div class="grid grid-cols-1 md:grid-cols-3 gap-space-md mb-space-md">
        @foreach ($perEntitas as $e => $x)
            <a href="{{ $q(['entitas' => $e]) }}" class="bg-surface-container-lowest rounded-3xl p-space-md shadow-sm hover:ring-2 ring-primary-container block">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-title-md font-bold">{{ Rkat::labelEntitas($e) }}</div>
                        <div class="text-label-sm text-on-surface-variant">{{ $x['jumlah'] }} rencana · {{ $x['selesai'] }} selesai · {{ $x['berjalan'] }} berjalan{{ $x['tertinggal'] ? ' · '.$x['tertinggal'].' tertinggal' : '' }}</div>
                    </div>
                    <div class="text-headline-sm">{{ $x['capaian'] }}%</div>
                </div>
                <div class="mt-3 bg-surface-container-high h-2 rounded-full overflow-hidden"><div class="h-full {{ $x['capaian'] >= 100 ? 'bg-tertiary' : 'bg-on-background' }}" style="width: {{ $x['capaian'] }}%"></div></div>
                <div class="mt-2 text-label-sm text-on-surface-variant">
                    {{ $x['anggaran'] ? 'Anggaran Rp '.number_format($x['anggaran'], 0, ',', '.') : 'Anggaran dalam RKA '.Rkat::labelEntitas($e) }} · {{ $x['hari'] }} hari kerja
                </div>
            </a>
        @endforeach
    </div>
@endif
