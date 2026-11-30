{{--
    <x-modal id="modalDokumen" title="Dokumen" size="lg" :open="false"> isi <x-slot:footer>…</x-slot:footer> </x-modal>
    Buka: <button data-modal-open="modalDokumen">  · Tutup: data-modal-close / klik latar / Esc  (public/js/spi/app.js)
--}}
@props(['id', 'title' => null, 'subtitle' => null, 'size' => 'md', 'icon' => null, 'open' => false])

@php
    $w = ['sm' => 'max-w-md', 'md' => 'max-w-2xl', 'lg' => 'max-w-4xl'][$size] ?? 'max-w-2xl';
@endphp

<div id="{{ $id }}" data-modal class="{{ $open ? '' : 'hidden' }} fixed inset-0 z-[60] bg-inverse-surface/40 backdrop-blur-sm flex items-start justify-center p-4 overflow-auto">
    <div class="bg-surface-container-lowest rounded-3xl w-full {{ $w }} p-space-lg shadow-xl my-6">
        <div class="flex items-start justify-between gap-3 pb-space-md">
            <div class="flex gap-3">
                @if ($icon)
                    <div class="w-11 h-11 rounded-2xl bg-primary-container text-on-primary-fixed grid place-items-center shrink-0"><x-icon :name="$icon" class="text-[22px]" /></div>
                @endif
                <div>
                    @if ($subtitle)<div class="text-label-sm uppercase text-on-surface-variant">{{ $subtitle }}</div>@endif
                    @if ($title)<h3 class="text-headline-sm">{{ $title }}</h3>@endif
                </div>
            </div>
            <button type="button" data-modal-close class="p-2 rounded-full hover:bg-surface-container"><x-icon name="close" /></button>
        </div>

        {{ $slot }}

        @isset($footer)
            <div class="flex flex-wrap justify-end gap-2 mt-space-lg pt-space-md border-t border-surface-container-high">{{ $footer }}</div>
        @endisset
    </div>
</div>
