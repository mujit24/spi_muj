{{-- Satu kartu di papan (kanban). Variabel: $t (sub, pic, dokumen_count dimuat), $spi --}}
@use('App\Services\Spi\Fmt')
@php
    [$kode, $label, $warna] = $t->status();
    $pr = $t->progres();
    $subSisa = $t->sub->whereNull('selesai_at')->count();
    $inisial = $t->pic ? collect(explode(' ', $t->pic->name))->take(2)->map(fn ($k) => mb_substr($k, 0, 1))->implode('') : null;
@endphp

<div class="kartu-tugas group bg-surface-container-lowest rounded-2xl p-3 shadow-sm border border-surface-container-high hover:shadow-md hover:border-outline/40 {{ $spi ? 'cursor-grab active:cursor-grabbing' : 'cursor-pointer' }}"
     data-id="{{ $t->id }}" data-sub-sisa="{{ $subSisa }}" data-judul="{{ $t->judul }}" data-href="{{ route('tugas.show', $t) }}">
    <div class="flex items-start gap-2">
        <span class="text-title-sm flex-1 leading-snug {{ $t->selesai() ? 'line-through text-on-surface-variant' : '' }}">{{ $t->judul }}</span>
        @if ($spi)
            <button type="button" data-modal-open="progres-{{ $t->id }}" class="w-7 h-7 shrink-0 rounded-full grid place-items-center opacity-0 group-hover:opacity-100 focus:opacity-100 bg-primary-container/60 hover:bg-primary-container"
                    data-tip="Update progres" aria-label="Update progres"><x-icon name="trending_up" class="text-[16px]" /></button>
        @endif
    </div>

    <div class="flex flex-wrap gap-1 mt-1.5">
        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ config('spi.tugas_prioritas.'.$t->prioritas) }}">{{ $t->prioritas }}</span>
        @if ($t->kategori)<span class="px-2 py-0.5 rounded-full text-[11px] bg-surface-container-high">{{ $t->kategori }}</span>@endif
    </div>

    <div class="flex items-center gap-2 mt-2.5">
        <div class="flex-1 bg-surface-container-high h-1.5 rounded-full overflow-hidden"><div class="h-full {{ $pr === 100 ? 'bg-tertiary' : 'bg-on-background' }}" style="width: {{ $pr }}%"></div></div>
        <span class="text-[11px] font-bold w-8 text-right">{{ $pr }}%</span>
    </div>

    <div class="flex items-center gap-2 mt-2 text-[11px] text-on-surface-variant">
        <span class="px-2 py-0.5 rounded-full font-bold whitespace-nowrap {{ $warna }}" data-tip="Tenggat {{ Fmt::tgl($t->tenggat) }}">
            <x-icon name="event" class="text-[12px]" /> {{ $t->selesai() ? Fmt::tgl($t->tenggat) : $label }}
        </span>
        @if ($t->sub->isNotEmpty())
            <span class="inline-flex items-center gap-0.5" data-tip="Sub-tugas selesai"><x-icon name="checklist" class="text-[14px]" />{{ $t->sub->count() - $subSisa }}/{{ $t->sub->count() }}</span>
        @endif
        @if ($t->dokumen_count)
            <span class="inline-flex items-center gap-0.5" data-tip="Link dokumen"><x-icon name="link" class="text-[14px]" />{{ $t->dokumen_count }}</span>
        @endif
        @if ($inisial)
            <span class="ml-auto w-6 h-6 rounded-full bg-primary text-on-primary grid place-items-center text-[10px] font-bold" data-tip="PIC: {{ $t->pic->name }}">{{ $inisial }}</span>
        @endif
    </div>
</div>
