{{--
    Laporan hasil pengawasan yang ditautkan ke kegiatan RKAT $k (nomor + tombol Lihat), plus penugasan yang masih berjalan.
    Tautan otomatis dari judul (RkatTautan), bisa diubah di form Laporan. $modeChip = true → satu baris chip (tab Realisasi).
--}}
@php
    $laps = $k->laporan;
    $jalan = $k->penugasan->filter(fn ($p) => $p->laporan->where('status', 'Terbit')->isEmpty() && $p->tahap !== 'BATAL');
@endphp
@if ($laps->isNotEmpty() || $jalan->isNotEmpty())
    @if (! empty($modeChip))
        <div class="flex flex-wrap items-center gap-1.5 mt-1">
            @foreach ($laps as $l)
                <span class="inline-flex items-center gap-1 pl-2 pr-1 py-0.5 rounded-full bg-surface-container-lowest border border-surface-container-high text-label-sm">
                    <a href="{{ route('laporan.show', $l) }}" class="font-bold hover:underline" data-tip="{{ $l->judul }}">{{ $l->nomor }}</a>
                    @if ($l->status !== 'Terbit')<span class="text-on-surface-variant">({{ $l->status }})</span>@endif
                    @if ($l->urlLihat())<a href="{{ $l->urlLihat() }}" target="_blank" rel="noopener" class="w-6 h-6 grid place-items-center rounded-full hover:bg-tertiary-container/40 text-tertiary" data-tip="Buka {{ $l->nomor }} di tab baru" aria-label="Lihat {{ $l->nomor }}"><x-icon name="description" class="text-[16px]" /></a>@endif
                </span>
            @endforeach
            @foreach ($jalan as $p)
                <a href="{{ route('penugasan.show', $p) }}" class="px-2 py-0.5 rounded-full bg-primary-container/40 text-label-sm hover:underline" data-tip="{{ $p->judul }}">{{ $p->kode }} · {{ config('spi.tahap.'.$p->tahap, $p->tahap) }}</a>
            @endforeach
        </div>
    @else
        <div class="mt-2 pt-2 border-t border-dashed border-surface-container-high space-y-1.5">
            <span class="block text-label-sm font-bold uppercase text-on-surface-variant">Laporan {{ $k->tahun }}</span>
            @foreach ($laps as $l)
                <div class="flex items-start gap-2">
                    <div class="min-w-0 flex-1">
                        <a href="{{ route('laporan.show', $l) }}" class="block text-label-sm font-bold break-all hover:underline">{{ $l->nomor }}</a>
                        <span class="block text-label-sm text-on-surface-variant">{{ \App\Services\Spi\Fmt::tgl($l->tanggal) }}{{ $l->status !== 'Terbit' ? ' · '.$l->status : '' }} · {{ \Illuminate\Support\Str::limit($l->judul, 70) }}</span>
                    </div>
                    <span class="shrink-0">@include('laporan._tombol_lihat', ['l' => $l, 'kecil' => true])</span>
                </div>
            @endforeach
            @foreach ($jalan as $p)
                <a href="{{ route('penugasan.show', $p) }}" class="flex items-center gap-1 text-label-sm hover:underline">
                    <x-icon name="pending" class="text-[14px]" />{{ $p->kode }} · {{ config('spi.tahap.'.$p->tahap, $p->tahap) }}
                </a>
            @endforeach
        </div>
    @endif
@endif
