{{-- <x-card title="Judul" subtitle="Keterangan" padding="lg">…</x-card> · padding: sm, md, lg --}}
@props(['title' => null, 'subtitle' => null, 'padding' => 'lg'])

@php
    $pad = ['sm' => 'p-space-sm', 'md' => 'p-space-md', 'lg' => 'p-space-lg'][$padding] ?? 'p-space-lg';
@endphp

<div {{ $attributes->merge(['class' => "bg-surface-container-lowest rounded-3xl shadow-sm $pad"]) }}>
    @if ($title)
        <div class="mb-space-md">
            <h3 class="text-headline-sm">{{ $title }}</h3>
            @if ($subtitle)
                <p class="text-body-sm text-on-surface-variant">{{ $subtitle }}</p>
            @endif
        </div>
    @endif
    {{ $slot }}
</div>
