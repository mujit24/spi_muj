{{-- Agenda kerja SPI: pengingat tenggat (data $pengingatTugas dari SidebarComposer) --}}
@use('App\Services\Spi\Fmt')

@if (! empty($pengingatTugas) && $pengingatTugas->isNotEmpty())
    <x-card class="mb-space-lg" padding="md">
        <div class="flex items-center justify-between gap-2 mb-space-sm">
            <div class="flex items-center gap-2"><span class="w-2.5 h-6 rounded-full bg-primary-container"></span><h3 class="text-headline-sm">Pengingat Agenda Kerja</h3></div>
            <a href="{{ route('tugas.index') }}" class="text-title-sm text-primary inline-flex items-center gap-1">Agenda kerja <x-icon name="chevron_right" /></a>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-2">
            @foreach ($pengingatTugas->take(6) as $r)
                @php $pr = $r['tugas']->progres(); @endphp
                <a href="{{ route('tugas.show', $r['tugas']) }}" class="p-3 rounded-2xl bg-surface-container-low hover:bg-surface-container flex gap-3 items-start">
                    <span class="shrink-0 px-2 py-0.5 rounded-full text-label-sm font-bold {{ $r['sisa'] < 0 ? 'bg-error text-white' : ($r['sisa'] === 0 ? 'bg-error-container text-error' : 'bg-primary-container text-on-primary-fixed') }}">
                        {{ $r['sisa'] < 0 ? 'Lewat '.abs($r['sisa']).' hr' : ($r['sisa'] === 0 ? 'Hari ini' : 'H-'.$r['sisa']) }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="text-title-sm truncate">{{ $r['judul'] }}</div>
                        <div class="text-label-sm text-on-surface-variant truncate">{{ $r['sub'] ? 'Sub dari '.$r['tugas']->judul.' · ' : '' }}tenggat {{ Fmt::tgl($r['tenggat']) }}{{ $r['tugas']->pic ? ' · '.$r['tugas']->pic->name : '' }}</div>
                        <div class="w-full bg-surface-container-high h-1.5 rounded-full mt-1.5 overflow-hidden"><div class="bg-on-background h-full" style="width: {{ $pr }}%"></div></div>
                    </div>
                </a>
            @endforeach
        </div>
    </x-card>
@endif
