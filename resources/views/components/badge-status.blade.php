{{-- Badge status tindak lanjut: <x-badge-status :status="$r->status" /> --}}
@props(['status'])
@php $s = config('spi.status_tl.'.$status, ['l' => $status, 'c' => 'bg-surface-container-high', 'd' => 'bg-outline']); @endphp

<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full {{ $s['c'] }} text-label-sm font-bold whitespace-nowrap">
    <span class="w-2 h-2 rounded-full {{ $s['d'] }}"></span>{{ $s['l'] }}
</span>
