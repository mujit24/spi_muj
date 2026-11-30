{{--
    <x-button>Simpan</x-button>
    <x-button variant="accent" icon="add" href="{{ route('penugasan.create') }}">Penugasan baru</x-button>
    variant: primary (gelap), accent (kuning), secondary, success, danger, ghost · size: sm, md
--}}
@props(['type' => 'button', 'variant' => 'primary', 'size' => 'md', 'icon' => null, 'href' => null])

@php
    $variants = [
        'primary' => 'bg-inverse-surface text-inverse-on-surface hover:bg-on-background',
        'accent' => 'bg-primary-container text-on-primary-fixed hover:bg-primary hover:text-on-primary font-bold shadow-md',
        'secondary' => 'bg-surface-container-high text-on-surface hover:bg-surface-container-highest',
        'success' => 'bg-tertiary-container/40 text-tertiary hover:bg-tertiary-container/60',
        'danger' => 'bg-error-container text-error hover:bg-error hover:text-white',
        'ghost' => 'text-on-surface-variant hover:bg-surface-container',
    ];
    $sizes = ['sm' => 'px-3.5 py-1.5 text-[13px]', 'md' => 'px-5 py-2.5 text-title-sm'];
    $classes = 'inline-flex items-center justify-center gap-1 rounded-full font-semibold whitespace-nowrap transition-colors disabled:opacity-50 '
        .($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<x-icon :name="$icon" class="text-[18px]" />@endif{{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<x-icon :name="$icon" class="text-[18px]" />@endif{{ $slot }}
    </button>
@endif
