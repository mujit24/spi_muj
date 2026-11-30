{{-- Linimasa riwayat tindak lanjut satu rekomendasi --}}
@use('App\Services\Spi\Fmt')

<div class="border-l-2 border-surface-container-high ml-2 pl-5 space-y-3">
    @forelse ($histori as $h)
        <div class="relative">
            <span class="absolute -left-[27px] top-1 w-3 h-3 rounded-full bg-surface-container-lowest border-2 border-primary"></span>
            <div class="text-title-sm">{{ $h->aksi }}</div>
            <div class="text-label-sm text-on-surface-variant">{{ Fmt::tgl($h->tanggal) }} · {{ $h->oleh }}</div>
            @if ($h->catatan)<div class="text-body-sm whitespace-pre-line">{{ $h->catatan }}</div>@endif
            @if ($h->bukti)
                <div class="text-body-sm text-primary flex items-center gap-1">
                    <x-icon name="attach_file" class="text-[16px]" />
                    @if (filter_var($h->bukti, FILTER_VALIDATE_URL))
                        <a href="{{ $h->bukti }}" target="_blank" rel="noopener" class="underline break-all">{{ $h->bukti }}</a>
                    @else
                        {{ $h->bukti }}
                    @endif
                </div>
            @endif
        </div>
    @empty
        <p class="text-body-sm text-on-surface-variant">Belum ada riwayat.</p>
    @endforelse
</div>
