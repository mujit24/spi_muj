{{--
    Tabel standar portal. Lebar kolom bisa ditarik di judul kolom (public/js/spi/app.js),
    tersimpan per halaman di browser. Klik dua kali garis penarik = reset.
    <x-datatable key="tl" :headers="['Kode', 'Judul', ['label' => 'Jumlah', 'class' => 'text-right', 'width' => 120]]" :empty="$list->isEmpty()">
        <tr>…</tr>
    </x-datatable>
    'width' (px) = lebar awal kolom (opsional).
--}}
@props(['headers' => [], 'empty' => false, 'emptyText' => 'Tidak ada data.', 'key' => null, 'resizable' => true])

<div {{ $attributes->merge(['class' => 'overflow-x-auto']) }}>
    <table class="w-full text-left" @if ($resizable) data-resizable @endif @if ($key) data-table-key="{{ $key }}" @endif>
        <thead>
            <tr class="bg-surface-container-low">
                @foreach ($headers as $i => $h)
                    @php $h = is_array($h) ? $h : ['label' => $h]; @endphp
                    <th class="py-3 px-4 text-label-sm uppercase text-on-surface-variant whitespace-nowrap {{ $h['class'] ?? '' }} {{ $i === 0 ? 'rounded-l-xl' : '' }} {{ $loop->last ? 'rounded-r-xl' : '' }}"
                        @isset($h['width']) data-width="{{ (int) $h['width'] }}" @endisset>{{ $h['label'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody class="divide-y divide-surface-container-high/60">
            @if ($empty)
                <tr><td colspan="{{ count($headers) }}" class="py-8 text-center text-body-sm text-on-surface-variant">{{ $emptyText }}</td></tr>
            @else
                {{ $slot }}
            @endif
        </tbody>
    </table>
</div>
