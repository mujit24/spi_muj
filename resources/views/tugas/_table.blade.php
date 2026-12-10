{{-- Daftar tugas. Klik baris → detail. Data: $list --}}
@use('App\Services\Spi\Fmt')
@php $spi = auth()->user()->role === 'SPI'; @endphp

<x-card padding="md">
    <x-datatable key="tugas" :empty="$list->isEmpty()" empty-text="Belum ada tugas pada filter ini." :headers="[
        ['label' => 'Tugas', 'width' => 380],
        ['label' => 'PIC', 'width' => 150],
        ['label' => 'Jadwal', 'width' => 190],
        ['label' => 'Progres', 'width' => 190],
        ['label' => 'Status', 'width' => 150],
        ['label' => 'Dokumen', 'width' => 90, 'class' => 'text-center'],
        ...($spi ? [['label' => 'Aksi', 'width' => 150, 'class' => 'text-center']] : []),
    ]">
        @foreach ($list as $t)
            @php [$kode, $label, $warna] = $t->status(); $pr = $t->progres(); @endphp
            <tr data-href="{{ route('tugas.show', $t) }}" class="hover:bg-surface-container-low/60 cursor-pointer align-top {{ $t->selesai() ? 'opacity-70' : '' }}">
                <td class="py-3 px-4">
                    <span class="text-title-sm block {{ $t->selesai() ? 'line-through' : '' }}">{{ $t->judul }}</span>
                    <div class="flex flex-wrap gap-1 mt-1">
                        <span class="px-2 py-0.5 rounded-full text-label-sm font-bold {{ config('spi.tugas_prioritas.'.$t->prioritas) }}">{{ $t->prioritas }}</span>
                        @if ($t->kategori)<span class="px-2 py-0.5 rounded-full text-label-sm bg-surface-container-high">{{ $t->kategori }}</span>@endif
                        @if ($t->penugasan)<span class="px-2 py-0.5 rounded-full text-label-sm bg-surface-container-high" data-tip="{{ $t->penugasan->judul }}">{{ $t->penugasan->st_no ?: $t->penugasan->kode }}</span>@endif
                    </div>
                </td>
                <td class="py-3 px-4 text-body-sm">{{ $t->pic?->name ?? '–' }}</td>
                <td class="py-3 px-4 text-body-sm">
                    {{ $t->mulai->isSameDay($t->tenggat) ? Fmt::tgl($t->tenggat) : Fmt::tgl($t->mulai).' – '.Fmt::tgl($t->tenggat) }}
                    <span class="block text-label-sm text-on-surface-variant">pengingat H-{{ $t->ingatkan_hari }}</span>
                </td>
                <td class="py-3 px-4">
                    <div class="flex items-center gap-2">
                        <div class="flex-1 bg-surface-container-high h-2 rounded-full overflow-hidden"><div class="h-full {{ $pr === 100 ? 'bg-tertiary' : 'bg-on-background' }}" style="width: {{ $pr }}%"></div></div>
                        <span class="text-label-sm font-bold w-9 text-right">{{ $pr }}%</span>
                    </div>
                    <span class="text-label-sm text-on-surface-variant">
                        {{ $t->sub->isEmpty() ? 'tanpa sub-tugas' : $t->sub->whereNotNull('selesai_at')->count().' / '.$t->sub->count().' sub-tugas' }}
                    </span>
                </td>
                <td class="py-3 px-4"><span class="px-2.5 py-1 rounded-full text-label-sm font-bold whitespace-nowrap {{ $warna }}">{{ $label }}</span></td>
                <td class="py-3 px-4 text-center text-body-sm font-bold">
                    @if ($t->dokumen_count)<span class="inline-flex items-center gap-1"><x-icon name="link" class="text-[16px]" />{{ $t->dokumen_count }}</span>@else – @endif
                </td>
                @if ($spi)
                    <td class="py-2.5 px-2">
                        <div class="flex items-center justify-center gap-1">
                            <button type="button" data-modal-open="progres-{{ $t->id }}" class="w-9 h-9 rounded-full grid place-items-center bg-primary-container/60 hover:bg-primary-container" data-tip="Update progres" aria-label="Update progres"><x-icon name="trending_up" class="text-[19px]" /></button>
                            <button type="button" data-modal-open="ubah-{{ $t->id }}" class="w-9 h-9 rounded-full grid place-items-center bg-surface-container-high hover:bg-surface-container-highest" data-tip="Ubah tugas" aria-label="Ubah tugas"><x-icon name="edit" class="text-[19px]" /></button>
                            <form action="{{ route('tugas.selesai', $t) }}" method="POST" @if (! $t->selesai() && $t->sub->whereNull('selesai_at')->isNotEmpty()) data-confirm="Tandai &quot;{{ $t->judul }}&quot; selesai? Semua sub-tugas ikut dicentang." @endif>
                                @csrf
                                <button type="submit" class="w-9 h-9 rounded-full grid place-items-center {{ $t->selesai() ? 'bg-tertiary text-white' : 'bg-tertiary-container/40 text-tertiary hover:bg-tertiary-container/70' }}"
                                        data-tip="{{ $t->selesai() ? 'Buka lagi' : 'Tandai selesai' }}" aria-label="{{ $t->selesai() ? 'Buka lagi' : 'Tandai selesai' }}"><x-icon :name="$t->selesai() ? 'undo' : 'task_alt'" class="text-[19px]" /></button>
                            </form>
                        </div>
                    </td>
                @endif
            </tr>
        @endforeach
    </x-datatable>
</x-card>

@if ($spi)
    @push('modals')
        @foreach ($list as $t)
            @include('tugas._modal_progres', ['t' => $t])
            @include('tugas._modal_ubah', ['t' => $t])
        @endforeach
    @endpush
@endif
