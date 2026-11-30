{{-- Kolom yang diisi SPI: No, User, Pemeriksaan, Keterangan, Kondisi, Risiko, Rekomendasi --}}
@php
    $baris = [
        ['No. Laporan', $r->nomorLaporan()],
        ['Pemeriksaan', $r->namaPemeriksaan()],
        ['Keterangan', $r->keterangan],
        ['Kondisi', $r->temuan],
        ['Risiko', $r->uraian_risiko],
        ['Rekomendasi', $r->rekomendasi],
    ];
@endphp

<div class="rounded-2xl border border-surface-container-high overflow-hidden mb-space-md">
    <div class="bg-surface-container-low px-4 py-2 flex items-center justify-between">
        <span class="text-label-sm uppercase font-bold">Temuan &amp; rekomendasi SPI</span>
        <span class="text-label-sm text-on-surface-variant">No. {{ $r->no_urut ?? '–' }} · {{ $r->user_pic ?: $r->unit?->name }}</span>
    </div>
    <dl class="divide-y divide-surface-container-high">
        @foreach ($baris as [$k, $v])
            <div class="grid grid-cols-1 sm:grid-cols-[150px_1fr] gap-1 sm:gap-4 px-4 py-2.5">
                <dt class="text-label-sm uppercase text-on-surface-variant pt-0.5">{{ $k }}</dt>
                <dd class="text-body-sm {{ $k === 'Rekomendasi' ? 'font-semibold' : '' }}">
                    <span class="whitespace-pre-line">{{ $v ?: '–' }}</span>
                    @if ($k === 'No. Laporan' && $r->laporan)
                        <span class="inline-flex items-center gap-2 ml-2 align-middle">
                            @include('laporan._tombol_lihat', ['l' => $r->laporan, 'kecil' => true])
                            @if (auth()->user()->role !== 'AUDITEE')
                                <a href="{{ route('laporan.show', $r->laporan) }}" class="text-label-sm text-primary underline">detail laporan</a>
                            @endif
                        </span>
                    @endif
                </dd>
            </div>
        @endforeach
    </dl>
</div>
