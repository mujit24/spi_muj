{{-- Daftar laporan. Klik baris → detail. --}}
@use('App\Services\Spi\Fmt')

<x-card padding="md">
    <x-datatable key="laporan" :empty="$list->isEmpty()" empty-text="Belum ada laporan." :headers="[
        ['label' => 'Nomor laporan', 'width' => 230],
        ['label' => 'Judul', 'width' => 340],
        ['label' => 'Tanggal', 'width' => 130],
        ['label' => 'Entitas', 'width' => 110],
        ['label' => 'Surat Tugas (penugasan)', 'width' => 280],
        ['label' => 'Temuan', 'width' => 90, 'class' => 'text-right'],
        ['label' => 'Status', 'width' => 120],
        ['label' => 'Dokumen', 'width' => 110],
    ]">
        @foreach ($list as $l)
            <tr data-href="{{ route('laporan.show', $l) }}" class="hover:bg-surface-container-low/60 cursor-pointer align-top">
                <td class="py-3 px-4">
                    <span class="text-[13px] font-bold block">{{ $l->nomor }}</span>
                    <span class="inline-block mt-1 px-2 py-0.5 rounded-full bg-primary-container/40 text-label-sm font-bold" data-tip="{{ $l->namaJenis() }}">{{ $l->jenis }}</span>
                </td>
                <td class="py-3 px-4 text-body-sm font-semibold">{{ $l->judul }}</td>
                <td class="py-3 px-4 text-body-sm">{{ Fmt::tgl($l->tanggal) }}</td>
                <td class="py-3 px-4 text-body-sm">{{ $l->entitas ?: '–' }}</td>
                <td class="py-3 px-4">
                    @if ($l->penugasan)
                        <span class="text-[13px] font-bold block">{{ $l->penugasan->st_no }}</span>
                        <span class="text-label-sm text-on-surface-variant line-clamp-2">{{ $l->penugasan->judul }}</span>
                    @else
                        <span class="text-label-sm text-on-surface-variant">Tidak terkait surat tugas 2026</span>
                    @endif
                </td>
                <td class="py-3 px-4 text-right text-body-sm font-bold">{{ $l->rekomendasi_count ?: '–' }}</td>
                <td class="py-3 px-4">
                    <span class="px-2.5 py-1 rounded-full text-label-sm font-bold {{ ['Terbit' => 'bg-tertiary-container/30 text-tertiary', 'Draft' => 'bg-surface-container-high', 'Tidak Dibuat' => 'bg-error-container/50 text-error'][$l->status] ?? '' }}">{{ $l->status }}</span>
                </td>
                <td class="py-3 px-4">@include('laporan._tombol_lihat', ['l' => $l, 'kecil' => true])</td>
            </tr>
        @endforeach
    </x-datatable>
</x-card>
