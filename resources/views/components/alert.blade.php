{{-- <x-alert type="success|error|warning|info" :dismissible="true">Pesan</x-alert> --}}
@props(['type' => 'info', 'dismissible' => true])

@php
    $types = [
        'success' => ['bg-tertiary-container/30 text-tertiary', 'check_circle'],
        'error' => ['bg-error-container text-error', 'error'],
        'warning' => ['bg-primary-container/40 text-on-primary-fixed', 'warning'],
        'info' => ['bg-surface-container-high text-on-surface', 'info'],
    ];
    [$cls, $icon] = $types[$type] ?? $types['info'];
@endphp

<div {{ $attributes->merge(['class' => "flex items-start gap-2 rounded-2xl px-4 py-3 mb-space-md text-body-sm font-semibold $cls".($dismissible ? ' alert-dismissible' : '')]) }} role="alert">
    <x-icon :name="$icon" class="text-[20px] shrink-0" />
    <div class="flex-1 min-w-0">{{ $slot }}</div>
    @if ($dismissible)
        <button type="button" data-dismiss class="shrink-0 opacity-70 hover:opacity-100"><x-icon name="close" class="text-[18px]" /></button>
    @endif
</div>
