{{-- Tabel daftar penugasan PKAT + nomor & link laporan hasilnya. Klik baris → detail. --}}
@use('App\Services\Spi\Fmt')

<x-card padding="md">
    <x-datatable :headers="[['label' => 'Kode', 'width' => 140], ['label' => 'Penugasan & objek', 'width' => 280], ['label' => 'Nomor & link laporan', 'width' => 270], ['label' => 'TW', 'width' => 60], ['label' => 'Rencana', 'width' => 120], ['label' => 'Ketua tim', 'width' => 120], ['label' => 'Tahapan', 'width' => 120]]" :empty="$list->isEmpty()" empty-text="Tidak ada penugasan untuk filter ini.">
        @foreach ($list as $p)
            <tr data-href="{{ route('penugasan.show', $p) }}" class="hover:bg-surface-container-low/60 cursor-pointer">
                <td class="py-3 px-4">
                    <span class="text-[13px] font-bold block whitespace-nowrap">{{ $p->kode }}</span>
                    <span class="text-label-sm {{ $p->sumber === 'PKAT' ? 'text-on-surface-variant' : 'text-primary' }}">{{ $p->sumber }}</span>
                </td>
                <td class="py-3 px-4">
                    <p class="text-body-sm font-semibold">{{ $p->judul }}</p>
                    <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded-full bg-surface-container-high text-label-sm whitespace-nowrap"><x-icon :name="$p->kat()['icon']" class="text-[14px]" />{{ $p->kat()['short'] }}</span>
                    <span class="text-label-sm text-on-surface-variant">{{ $p->unit?->name }}</span>
                </td>
                <td class="py-3 px-4">
                    @forelse ($p->laporan as $l)
                        <div class="flex items-center gap-2 {{ $loop->last ? '' : 'mb-2' }}">
                            <div class="min-w-0 flex-1">
                                <span class="text-[12px] font-bold block break-all">{{ $l->nomor }}</span>
                                <span class="text-label-sm text-on-surface-variant">{{ $l->jenis }} · {{ Fmt::tgl($l->tanggal) }}{{ $l->status && $l->status !== 'Terbit' ? ' · '.$l->status : '' }}</span>
                            </div>
                            @include('laporan._tombol_lihat', ['l' => $l, 'kecil' => true])
                        </div>
                    @empty
                        @if ($p->no_laporan)
                            <span class="text-[12px] font-bold">{{ $p->no_laporan }}</span>
                        @else
                            <span class="text-label-sm text-on-surface-variant">Belum ada laporan</span>
                        @endif
                    @endforelse
                </td>
                <td class="py-3 px-4 text-body-sm">TW {{ $p->triwulan }}</td>
                <td class="py-3 px-4 text-body-sm whitespace-nowrap">{{ Fmt::tgl($p->mulai) }}<br><span class="text-on-surface-variant">s.d. {{ Fmt::tgl($p->selesai) }}</span></td>
                <td class="py-3 px-4 text-body-sm">{{ $p->ketua?->nama ?? '-' }}</td>
                <td class="py-3 px-4"><x-badge-tahap :tahap="$p->tahap" :bar="true" /></td>
            </tr>
        @endforeach
    </x-datatable>
</x-card>
