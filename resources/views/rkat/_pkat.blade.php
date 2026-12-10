{{--
    Tab "PKAT & Laporan": penugasan tahun $f['tahun'] (PKAT & non-PKAT) beserta nomor & link laporan hasilnya.
    Data: RkatPkatController::index() → $list, $lain (laporan tanpa penugasan), $ringkasPkat, $filter, $perKategori, $units.
--}}
@use('App\Services\Spi\Fmt')
@php $r = $ringkasPkat; @endphp

<div class="grid grid-cols-2 lg:grid-cols-4 gap-space-md mb-space-md">
    @foreach ([
        ['Penugasan', $r['penugasan'], 'PKAT & non-PKAT '.$f['tahun'], 'event_note', 'bg-surface-container-lowest'],
        ['Selesai', $r['selesai'], ($r['penugasan'] - $r['selesai']).' belum selesai', 'task_alt', 'bg-surface-container-lowest'],
        ['Laporan', $r['laporan'], 'nomor laporan tercatat', 'description', 'bg-surface-container-lowest'],
        ['Ada link dokumen', $r['berlink'], ($r['laporan'] - $r['berlink']).' laporan belum ada link', 'link', 'bg-inverse-surface text-inverse-on-surface'],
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

@include('penugasan._filter')
@include('penugasan._table')

@if ($lain->isNotEmpty())
    <x-card padding="md" class="mt-space-md">
        <h3 class="text-title-sm font-bold mb-2">Laporan {{ $f['tahun'] }} di luar penugasan</h3>
        <x-datatable :headers="[['label' => 'Nomor', 'width' => 260], ['label' => 'Tanggal', 'width' => 120], 'Judul', ['label' => 'Entitas', 'width' => 140], ['label' => 'Link', 'width' => 100]]">
            @foreach ($lain as $l)
                <tr data-href="{{ route('laporan.show', $l) }}" class="hover:bg-surface-container-low/60 cursor-pointer align-top">
                    <td class="py-3 px-4 text-[13px] font-bold">{{ $l->nomor }}</td>
                    <td class="py-3 px-4 text-body-sm whitespace-nowrap">{{ Fmt::tgl($l->tanggal) }}</td>
                    <td class="py-3 px-4 text-body-sm">{{ $l->judul }}</td>
                    <td class="py-3 px-4 text-body-sm">{{ $l->entitas ?: '–' }}</td>
                    <td class="py-3 px-4">@include('laporan._tombol_lihat', ['l' => $l, 'kecil' => true])</td>
                </tr>
            @endforeach
        </x-datatable>
    </x-card>
@endif
