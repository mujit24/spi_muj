{{-- Badge tahapan penugasan: <x-badge-tahap :tahap="$p->tahap" :bar="true" /> --}}
@props(['tahap', 'bar' => false])
@php $s = config('spi.tahap_style.'.$tahap, ['p' => 0, 'c' => 'bg-surface-container-high', 'd' => 'bg-outline']); @endphp

<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full {{ $s['c'] }} text-label-sm font-bold whitespace-nowrap">
    <span class="w-2 h-2 rounded-full {{ $s['d'] }}"></span>{{ config('spi.tahap.'.$tahap, $tahap) }}
</span>
@if ($bar)
    <div class="w-24 bg-surface-container-high h-1.5 rounded-full mt-2 overflow-hidden"><div class="bg-on-background h-full" style="width: {{ $s['p'] }}%"></div></div>
@endif
