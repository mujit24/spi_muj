{{-- Banner sambutan + progres per kategori --}}
@use('App\Services\Spi\Fmt')
@php
    $plan = $pk->where('sumber', 'PKAT');
    $tambahan = $pk->where('sumber', '!=', 'PKAT');
    $jam = now()->hour;
    $salam = $jam < 11 ? 'Selamat Pagi' : ($jam < 15 ? 'Selamat Siang' : ($jam < 18 ? 'Selamat Sore' : 'Selamat Malam'));
@endphp

<div class="relative bg-gradient-to-r from-surface-container-low via-surface-container to-primary-fixed/20 rounded-3xl p-space-lg mb-space-lg shadow-sm">
    <div class="flex flex-col xl:flex-row items-start xl:items-center justify-between gap-space-lg">
        <div class="max-w-2xl">
            <div class="flex flex-wrap items-center gap-2 mb-1">
                <span class="px-3 py-1 rounded-full bg-primary-container text-on-primary-fixed text-label-sm uppercase tracking-wider font-bold">Portal SPI • PKAT {{ config('spi.tahun') }}</span>
                <span class="text-on-surface-variant text-[13px] font-semibold flex items-center gap-1"><x-icon name="calendar_today" class="text-[16px]" />{{ Fmt::hariTanggal() }}</span>
            </div>
            <h1 class="text-display-lg tracking-tight mb-1">{{ $salam }}, {{ auth()->user()->name }}</h1>
            <p class="text-on-surface-variant leading-relaxed">
                Realisasi PKAT {{ config('spi.tahun') }} <b class="text-on-surface">{{ $plan->where('tahap', 'SELESAI')->count() }} dari {{ $plan->count() }}</b> penugasan,
                ditambah <b class="text-on-surface">{{ $tambahan->count() }} penugasan non-PKAT</b> (ad-hoc &amp; konsultasi).
                Ada <b class="text-on-surface">{{ $status['VERIF'] }} tindak lanjut</b> menunggu verifikasi SPI dan <b class="text-error">{{ $lewatTempo->count() }}</b> lewat jatuh tempo.
            </p>
        </div>
        @if (auth()->user()->role === 'SPI')
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('penugasan.create') }}" class="flex items-center gap-1 bg-inverse-surface hover:bg-on-background text-inverse-on-surface px-6 py-3 rounded-full text-title-sm shadow-md"><x-icon name="add_task" class="text-[20px]" /> Input Penugasan Baru</a>
                <a href="{{ route('tindak-lanjut.index', ['st' => 'VERIF']) }}" class="flex items-center gap-1 bg-surface-container-lowest text-on-surface-variant hover:text-on-surface px-5 py-3 rounded-full text-title-sm shadow-sm"><x-icon name="verified" class="text-[20px]" /> Antrean Verifikasi</a>
            </div>
        @endif
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 xl:grid-cols-7 gap-space-md mt-space-lg">
        @foreach (config('spi_kategori') as $k => $K)
            @php
                $a = $pk->where('kategori', $k);
                $d = $a->where('tahap', 'SELESAI')->count();
                $w = $a->count() ? $d / $a->count() * 100 : 0;
            @endphp
            <a href="{{ route('penugasan.index', ['kat' => $k]) }}" class="bg-surface-container-lowest/80 backdrop-blur-sm rounded-2xl p-space-md shadow-sm hover:bg-surface-container-lowest" data-tip="{{ $K['label'] }}: {{ $d }} selesai dari {{ $a->count() }}">
                <div class="flex items-center justify-between mb-1 gap-1"><span class="text-label-sm uppercase text-on-surface-variant truncate">{{ $K['short'] }}</span><span class="text-label-sm font-bold">{{ $d }}/{{ $a->count() }}</span></div>
                <div class="w-full bg-surface-container-high h-2 rounded-full overflow-hidden"><div class="bg-on-background h-full rounded-full" style="width: {{ $w }}%"></div></div>
            </a>
        @endforeach
    </div>
</div>
