{{--
    Judul halaman + tombol aksi di kanan.
    <x-page-header title="PKAT 2026" subtitle="…" accent="primary"> <x-slot:actions>…</x-slot:actions> </x-page-header>
--}}
@props(['title', 'subtitle' => null, 'accent' => 'primary'])

@php $bar = $accent === 'dark' ? 'bg-inverse-surface' : 'bg-primary-container'; @endphp

<div class="flex flex-col md:flex-row md:items-end justify-between gap-3 mb-space-md">
    <div>
        <div class="flex items-center gap-2"><span class="w-2.5 h-6 rounded-full {{ $bar }}"></span><h2 class="text-headline-md">{{ $title }}</h2></div>
        @if ($subtitle)
            <p class="text-body-sm text-on-surface-variant ml-4">{{ $subtitle }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="self-start flex flex-wrap gap-2">{{ $actions }}</div>
    @endisset
</div>
