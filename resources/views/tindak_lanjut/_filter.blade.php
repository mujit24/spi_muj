{{-- Kartu status + filter unit, pemeriksaan, lewat tempo, belum diisi, pencarian (GET) --}}
@php
    $q = fn (array $ubah) => route('tindak-lanjut.index', array_merge($filter, $ubah));
    $kartu = array_merge(['all' => ['l' => 'Semua']], config('spi.status_tl'));
@endphp

<div class="grid grid-cols-2 md:grid-cols-6 gap-2 mb-space-md">
    @foreach ($kartu as $kode => $s)
        @php $on = $filter['st'] === $kode; @endphp
        <a href="{{ $q(['st' => $kode]) }}" class="text-left rounded-2xl p-3 shadow-sm {{ $on ? 'bg-inverse-surface text-inverse-on-surface' : 'bg-surface-container-lowest hover:bg-surface-container-low' }}">
            <div class="text-label-sm uppercase truncate flex items-center gap-1 {{ $on ? 'text-inverse-on-surface/70' : 'text-on-surface-variant' }}">
                @if ($kode !== 'all')<span class="w-2 h-2 shrink-0 rounded-full {{ $s['d'] }}"></span>@endif{{ $s['l'] }}
            </div>
            <div class="text-headline-sm mt-0.5">{{ $kode === 'all' ? $total : ($hitung[$kode] ?? 0) }}</div>
        </a>
    @endforeach
</div>

<form method="GET" action="{{ route('tindak-lanjut.index') }}" class="flex flex-wrap gap-2 mb-space-md items-center">
    <input type="hidden" name="st" value="{{ $filter['st'] }}">
    @unless ($auditee)
        <select name="unit" data-autosubmit class="fld !w-auto !py-1.5 !text-[13px]">
            <option value="all">Semua unit</option>
            @foreach ($units->groupBy('type') as $grup => $us)
                <optgroup label="{{ $grup }}">
                    @foreach ($us as $u)
                        <option value="{{ $u->code }}" @selected($filter['unit'] === $u->code)>{{ $u->code }} — {{ $u->name }}</option>
                    @endforeach
                </optgroup>
            @endforeach
        </select>
    @endunless
    @if ($pemeriksaanList->isNotEmpty())
        <select name="pemeriksaan" data-autosubmit class="fld !w-auto max-w-xs !py-1.5 !text-[13px]">
            <option value="">Semua pemeriksaan</option>
            @foreach ($pemeriksaanList as $pm)
                <option value="{{ $pm }}" @selected($filter['pemeriksaan'] === $pm)>{{ $pm }}</option>
            @endforeach
        </select>
    @endif
    <a href="{{ $q(['st' => $filter['st'] === 'BELUM' ? 'all' : 'BELUM']) }}"
       class="inline-flex items-center gap-1 px-4 py-1.5 rounded-full text-[13px] font-semibold {{ $filter['st'] === 'BELUM' ? 'bg-inverse-surface text-inverse-on-surface' : 'bg-primary-container/40 text-on-primary-fixed' }}">
        <x-icon name="hourglass_empty" class="text-[16px]" /> Realisasi belum diisi ({{ $belumDiisi }})
    </a>
    <a href="{{ $q(['st' => $filter['st'] === 'OD' ? 'all' : 'OD']) }}"
       class="inline-flex items-center gap-1 px-4 py-1.5 rounded-full text-[13px] font-semibold {{ $filter['st'] === 'OD' ? 'bg-error text-white' : 'bg-error-container/60 text-error' }}">
        <x-icon name="notification_important" class="text-[16px]" /> Lewat jatuh tempo ({{ $lewatTempo }})
    </a>
    <div class="relative">
        <input name="q" value="{{ $filter['q'] }}" class="fld !py-1.5 !text-[13px] !pr-9 w-56" placeholder="Cari kondisi, rekomendasi…">
        <x-icon name="search" class="text-[18px] absolute right-3 top-2 text-on-surface-variant" />
    </div>
    <span class="text-body-sm text-on-surface-variant ml-auto">{{ $list->count() }} rekomendasi</span>
</form>
