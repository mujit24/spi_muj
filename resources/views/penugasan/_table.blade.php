{{-- Tabel daftar penugasan PKAT. Klik baris → detail. --}}
@use('App\Services\Spi\Fmt')

<x-card padding="md">
    <x-datatable :headers="['Kode', 'Kategori', 'Penugasan & objek', 'TW', 'Rencana', 'Ketua tim', 'Tahapan']" :empty="$list->isEmpty()" empty-text="Tidak ada penugasan untuk filter ini.">
        @foreach ($list as $p)
            <tr data-href="{{ route('penugasan.show', $p) }}" class="hover:bg-surface-container-low/60 cursor-pointer">
                <td class="py-3 px-4">
                    <span class="text-[13px] font-bold block whitespace-nowrap">{{ $p->kode }}</span>
                    <span class="text-label-sm {{ $p->sumber === 'PKAT' ? 'text-on-surface-variant' : 'text-primary' }}">{{ $p->sumber }}</span>
                </td>
                <td class="py-3 px-4">
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-surface-container-high text-label-sm whitespace-nowrap"><x-icon :name="$p->kat()['icon']" class="text-[14px]" />{{ $p->kat()['short'] }}</span>
                </td>
                <td class="py-3 px-4">
                    <p class="text-body-sm font-semibold">{{ $p->judul }}</p>
                    <span class="text-label-sm text-on-surface-variant">{{ $p->unit?->name }}</span>
                </td>
                <td class="py-3 px-4 text-body-sm">TW {{ $p->triwulan }}</td>
                <td class="py-3 px-4 text-body-sm whitespace-nowrap">{{ Fmt::tgl($p->mulai) }}<br><span class="text-on-surface-variant">s.d. {{ Fmt::tgl($p->selesai) }}</span></td>
                <td class="py-3 px-4 text-body-sm">{{ $p->ketua?->nama ?? '-' }}</td>
                <td class="py-3 px-4"><x-badge-tahap :tahap="$p->tahap" :bar="true" /></td>
            </tr>
        @endforeach
    </x-datatable>
</x-card>
