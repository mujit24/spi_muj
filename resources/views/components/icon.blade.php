{{-- Ikon Material Symbols. Pakai: <x-icon name="add" class="text-[18px]" /> --}}
@props(['name'])
<span {{ $attributes->merge(['class' => 'material-symbols-outlined']) }} aria-hidden="true">{{ $name }}</span>
