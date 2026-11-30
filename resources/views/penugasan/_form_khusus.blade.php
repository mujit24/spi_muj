{{--
    Bagian 3 — isian khusus per kategori (config/spi_kategori.php → fields).
    Semua kategori dirender; yang tidak aktif disembunyikan & input-nya di-disable (tidak terkirim).
    Pergantian kategori diatur di penugasan/js.blade.php.
--}}
@php $detail = old('det', $penugasan->detail ?? []); @endphp

@foreach (config('spi_kategori') as $k => $K)
    @php $aktif = $k === $kat; @endphp
    <div data-kat-box="{{ $k }}" class="{{ $aktif ? '' : 'hidden' }} grid grid-cols-1 sm:grid-cols-2 gap-space-md bg-surface-container-low/60 rounded-2xl p-space-md">
        @foreach ($K['fields'] as $f)
            @php $v = $aktif ? ($detail[$f['key']] ?? '') : ''; @endphp
            @if ($f['type'] === 'ta')
                <div class="sm:col-span-2">
                    <label class="lbl">{{ $f['label'] }}</label>
                    <textarea class="fld" name="det[{{ $f['key'] }}]" @disabled(! $aktif)>{{ $v }}</textarea>
                </div>
            @elseif ($f['type'] === 'sel')
                <div>
                    <label class="lbl">{{ $f['label'] }}</label>
                    <select class="fld" name="det[{{ $f['key'] }}]" @disabled(! $aktif)>
                        @foreach ($f['options'] as $o)
                            <option @selected($v === $o)>{{ $o }}</option>
                        @endforeach
                    </select>
                </div>
            @else
                <div>
                    <label class="lbl">{{ $f['label'] }}</label>
                    <input class="fld" type="{{ $f['type'] === 'date' ? 'date' : 'text' }}" name="det[{{ $f['key'] }}]" value="{{ $v }}" placeholder="{{ $f['placeholder'] }}" @disabled(! $aktif)>
                </div>
            @endif
        @endforeach
    </div>
@endforeach
