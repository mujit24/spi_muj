{{-- Tabel matriks TL per unit, dikelompokkan Divisi / Anak Perusahaan. Klik baris → Monitoring TL unit tsb. --}}
@php
    $st = config('spi.status_tl');
    $tot = fn ($f) => $rows->sum($f);
    $totBasis = $tot('n') - $rows->sum(fn ($r) => $r->c['TPTD']);
    $headers = array_merge(
        ['Unit', ['label' => 'Penugasan', 'class' => 'text-right'], ['label' => 'Rekomendasi', 'class' => 'text-right']],
        array_map(fn ($s) => ['label' => $s['l'], 'class' => 'text-right'], array_values($st)),
        ['% Sesuai', ['label' => 'Lewat tempo', 'class' => 'text-right']]
    );
@endphp

<x-card padding="md">
    <x-datatable :headers="$headers">
        @foreach ($rows->groupBy(fn ($r) => $r->unit->type) as $grup => $list)
            <tr><td colspan="{{ count($headers) }}" class="pt-4 pb-1 px-4 text-label-sm uppercase text-primary">{{ $grup }}</td></tr>
            @foreach ($list as $r)
                <tr data-href="{{ route('tindak-lanjut.index', ['unit' => $r->unit->code]) }}" class="hover:bg-surface-container-low/60 cursor-pointer">
                    <td class="py-3 px-4 text-body-sm font-semibold">{{ $r->unit->name }}</td>
                    <td class="py-3 px-3 text-right text-body-sm">{{ $r->pk }}</td>
                    <td class="py-3 px-3 text-right text-body-sm font-bold">{{ $r->n }}</td>
                    @foreach ($kodeStatus as $s)
                        <td class="py-3 px-3 text-right text-body-sm">{{ $r->c[$s] }}</td>
                    @endforeach
                    <td class="py-3 px-3">
                        @if ($r->pct === null)
                            <span class="text-on-surface-variant">–</span>
                        @else
                            <div class="flex items-center gap-2"><div class="flex-1 bg-surface-container-high h-1.5 rounded-full overflow-hidden"><div class="bg-tertiary h-full" style="width: {{ $r->pct }}%"></div></div><b class="text-body-sm">{{ $r->pct }}%</b></div>
                        @endif
                    </td>
                    <td class="py-3 px-4 text-right text-body-sm {{ $r->od ? 'text-error font-bold' : '' }}">{{ $r->od }}</td>
                </tr>
            @endforeach
        @endforeach
        <tr class="bg-surface-container-low">
            <td class="py-3 px-4 font-bold rounded-l-xl">Total</td>
            <td class="py-3 px-3 text-right font-bold">{{ $tot('pk') }}</td>
            <td class="py-3 px-3 text-right font-bold">{{ $tot('n') }}</td>
            @foreach ($kodeStatus as $s)
                <td class="py-3 px-3 text-right font-bold">{{ $rows->sum(fn ($r) => $r->c[$s]) }}</td>
            @endforeach
            <td class="py-3 px-3 font-bold">{{ $totBasis ? round($rows->sum(fn ($r) => $r->c['S']) / $totBasis * 100).'%' : '–' }}</td>
            <td class="py-3 px-4 text-right font-bold text-error rounded-r-xl">{{ $tot('od') }}</td>
        </tr>
    </x-datatable>
</x-card>
