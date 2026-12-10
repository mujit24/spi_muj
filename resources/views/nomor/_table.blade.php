{{-- Tabel register nomor (format sheet "8. Nomor SPI": No · Tanggal · Entitas · Kategori · Keterangan · Status)
     + kolom Dokumen: link laporan (dari menu Laporan) untuk nomor laporan. Data: $list, $laporan (keyBy nomor). --}}
@use('App\Services\Spi\Fmt')
@php $spi = auth()->user()->role === 'SPI'; @endphp

<x-card padding="md">
    <x-datatable key="nomor" :empty="$list->isEmpty()" empty-text="Register masih kosong." :headers="array_merge([
        ['label' => 'Nomor', 'width' => 250],
        ['label' => 'Dokumen', 'width' => 100],
        ['label' => 'Tanggal', 'width' => 130],
        ['label' => 'Entitas', 'width' => 120],
        ['label' => 'Kategori', 'width' => 110],
        ['label' => 'Keterangan', 'width' => 380],
        ['label' => 'Penugasan', 'width' => 200],
        ['label' => 'Status', 'width' => 120],
    ], $spi ? [['label' => '', 'width' => 90]] : [])">
        @foreach ($list as $n)
            <tr class="hover:bg-surface-container-low/60 align-top">
                <td class="py-3 px-4 text-[13px] font-bold">{{ $n->nomor }}</td>
                <td class="py-3 px-4">
                    @if ($l = $laporan[$n->nomor] ?? null)
                        @include('laporan._tombol_lihat', ['l' => $l, 'kecil' => true])
                    @else
                        <span class="text-label-sm text-on-surface-variant">–</span>
                    @endif
                </td>
                <td class="py-3 px-4 text-body-sm">{{ Fmt::tgl($n->tanggal) }}</td>
                <td class="py-3 px-4 text-body-sm">{{ $n->entitas ?: '–' }}</td>
                <td class="py-3 px-4"><span class="px-2 py-0.5 rounded-full bg-surface-container-high text-label-sm font-bold" data-tip="{{ config('spi.kategori_nomor.'.$n->kategori, $n->kategori) }}">{{ $n->kategori }}</span></td>
                <td class="py-3 px-4 text-body-sm">{{ $n->keterangan }}</td>

                <td class="py-3 px-4 text-body-sm">
                    @if ($n->penugasan)
                        <a href="{{ route('penugasan.show', $n->penugasan) }}" class="text-primary underline">{{ $n->penugasan->kode }}</a>
                    @else – @endif
                </td>
                <td class="py-3 px-4 text-body-sm {{ $n->status ? 'text-error font-semibold' : '' }}">{{ $n->status ?: '–' }}</td>
                @if ($spi)
                    <td class="py-3 px-4 text-right whitespace-nowrap">
                        <a href="{{ route('nomor.edit', $n) }}" class="p-1.5 rounded-full hover:bg-surface-container inline-flex" data-tip="Ubah"><x-icon name="edit" class="text-[18px]" /></a>
                        <form action="{{ route('nomor.destroy', $n) }}" method="POST" class="inline" data-confirm="Hapus {{ $n->nomor }} dari register?">
                            @csrf @method('DELETE')
                            <button class="p-1.5 rounded-full hover:bg-error-container text-error inline-flex" data-tip="Hapus"><x-icon name="delete" class="text-[18px]" /></button>
                        </form>
                    </td>
                @endif
            </tr>
        @endforeach
    </x-datatable>
</x-card>
