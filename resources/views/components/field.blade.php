{{--
    Label + input + pesan error validasi.
    <x-field label="Judul penugasan" name="judul" :value="$p->judul" required />
    <x-field label="Tahapan" name="tahap" type="select" :options="['RENCANA' => 'Perencanaan']" :value="$p->tahap" />
    <x-field label="Uraian" name="uraian" type="textarea" />
    type: text, number, date, email, url, password, textarea, select · class wrapper: wrap="sm:col-span-2"
--}}
@props(['label' => null, 'name', 'type' => 'text', 'value' => null, 'options' => [], 'help' => null, 'wrap' => ''])

@php
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $val = old($key, $value);
    $invalid = $errors->has($key);
    $cls = 'fld'.($invalid ? ' is-invalid' : '');
@endphp

<div class="{{ $wrap }}">
    @if ($label)<label class="lbl" for="f_{{ $key }}">{{ $label }}</label>@endif

    @if ($type === 'textarea')
        <textarea id="f_{{ $key }}" name="{{ $name }}" {{ $attributes->merge(['class' => $cls]) }}>{{ $val }}</textarea>
    @elseif ($type === 'select')
        <select id="f_{{ $key }}" name="{{ $name }}" {{ $attributes->merge(['class' => $cls]) }}>
            @foreach ($options as $optVal => $optLabel)
                <option value="{{ $optVal }}" @selected((string) $val === (string) $optVal)>{{ $optLabel }}</option>
            @endforeach
        </select>
    @else
        <input id="f_{{ $key }}" type="{{ $type }}" name="{{ $name }}" value="{{ $val }}" {{ $attributes->merge(['class' => $cls]) }}>
    @endif

    @if ($help)<p class="text-label-sm text-on-surface-variant mt-1">{{ $help }}</p>@endif
    @error($key)<p class="err">{{ $message }}</p>@enderror
</div>
