{{--
    Tabel tindak lanjut. Dipakai di tindak_lanjut/index, dashboard/index & laporan/show.
    Urutan kolom mengikuti sheet TL: … Tanggapan/Rencana Aksi · Target · Realisasi Auditee · Bukti/Link · Waktu Realisasi · Verifikasi SPI
    Lebar kolom bisa ditarik; detail lengkap ada di tindak_lanjut/show dan file Excel unduhan.
--}}
@use('App\Services\Spi\Fmt')

<x-datatable :key="$tableKey ?? 'tl'" :empty="$list->isEmpty()" :headers="[
    ['label' => 'No / Kode', 'width' => 110],
    ['label' => 'No. Laporan · pemeriksaan & kondisi', 'width' => 320],
    ['label' => 'Rekomendasi', 'width' => 300],
    ['label' => 'Tanggapan & rencana aksi', 'width' => 300],
    ['label' => 'Target', 'width' => 140],
    ['label' => 'Realisasi auditee', 'width' => 300],
    ['label' => 'Bukti / link realisasi', 'width' => 220],
    ['label' => 'Waktu realisasi', 'width' => 140],
    ['label' => 'Verifikasi SPI', 'width' => 170],
]">
    @foreach ($list as $r)
        @php
            $od = $r->lewatTempo();
            $sisa = $r->sisaHari();
            $bukti = preg_split('/[\s,]+/', (string) $r->bukti_link, -1, PREG_SPLIT_NO_EMPTY);
            // realisasi sesudah target = terlambat
            $telat = $r->waktu_realisasi && $r->jatuh_tempo && $r->waktu_realisasi->gt($r->jatuh_tempo);
        @endphp
        <tr data-href="{{ route('tindak-lanjut.show', $r) }}" class="hover:bg-surface-container-low/60 cursor-pointer align-top">
            {{-- No / kode --}}
            <td class="py-3 px-4">
                <span class="text-headline-sm block leading-none">{{ $r->no_urut ?? '–' }}</span>
                <span class="text-label-sm text-on-surface-variant block mt-1">{{ $r->kode }}</span>
                <span class="inline-block mt-1 px-2 py-0.5 rounded-full bg-surface-container-high text-label-sm">{{ $r->unit?->code ?? $r->unit_code }}</span>
            </td>

            {{-- No. laporan · pemeriksaan & kondisi --}}
            <td class="py-3 px-4">
                @if ($r->nomorLaporan())<span class="inline-block mb-0.5 px-2 py-0.5 rounded-full bg-primary-container/40 text-label-sm font-bold">{{ $r->nomorLaporan() }}</span>@endif
                <span class="text-label-sm uppercase text-on-surface-variant line-clamp-1">{{ $r->namaPemeriksaan() }}</span>
                <p class="text-body-sm font-semibold line-clamp-2">{{ $r->judul() }}</p>
                @if ($r->user_pic)<span class="text-label-sm text-on-surface-variant">{{ $r->user_pic }}</span>@endif
            </td>

            {{-- Rekomendasi --}}
            <td class="py-3 px-4"><p class="text-body-sm line-clamp-4">{{ $r->rekomendasi }}</p></td>

            {{-- Tanggapan & rencana aksi --}}
            <td class="py-3 px-4">
                @if (filled($r->tanggapan) || filled($r->rencana_aksi))
                    @if ($r->tanggapan)<p class="text-body-sm line-clamp-3">{{ $r->tanggapan }}</p>@endif
                    @if ($r->rencana_aksi)
                        <p class="text-label-sm text-on-surface-variant line-clamp-2 mt-1"><b>Rencana aksi:</b> {{ $r->rencana_aksi }}</p>
                    @endif
                @else
                    <span class="inline-flex items-center gap-1 text-label-sm font-bold text-error"><x-icon name="hourglass_empty" class="text-[16px]" />Belum ditanggapi</span>
                @endif
            </td>

            {{-- Target (waktu pelaksanaan) --}}
            <td class="py-3 px-4">
                <span class="text-body-sm block {{ $od ? 'text-error font-bold' : '' }}">{{ $r->waktu_pelaksanaan ?: ($r->jatuh_tempo ? Fmt::tgl($r->jatuh_tempo) : '–') }}</span>
                @if ($r->selesai())
                    <span class="text-label-sm text-tertiary">Selesai</span>
                @elseif ($od)
                    <span class="text-label-sm text-error font-bold">Terlewat {{ abs($sisa) }} hari</span>
                @elseif ($sisa !== null)
                    <span class="text-label-sm {{ $sisa <= 14 ? 'text-primary font-bold' : 'text-on-surface-variant' }}">{{ $sisa }} hari lagi</span>
                @endif
            </td>

            {{-- Realisasi auditee --}}
            <td class="py-3 px-4">
                @if (filled($r->realisasi))
                    <p class="text-body-sm line-clamp-4">{{ $r->realisasi }}</p>
                @else
                    <span class="text-label-sm font-bold text-error">Belum diisi</span>
                @endif
            </td>

            {{-- Bukti / link realisasi (link bisa diklik langsung) --}}
            <td class="py-3 px-4">
                @forelse ($bukti as $b)
                    @if (filter_var($b, FILTER_VALIDATE_URL))
                        <a href="{{ $b }}" target="_blank" rel="noopener" class="flex items-center gap-1 text-body-sm text-primary underline break-all" data-tip="{{ $b }}">
                            <x-icon name="open_in_new" class="text-[14px] shrink-0" />{{ \Illuminate\Support\Str::limit(preg_replace('#^https?://(www\.)?#', '', $b), 34) }}
                        </a>
                    @else
                        <span class="block text-body-sm break-all">{{ $b }}</span>
                    @endif
                @empty
                    <span class="text-label-sm text-on-surface-variant">–</span>
                @endforelse
            </td>

            {{-- Waktu realisasi (penyelesaian) --}}
            <td class="py-3 px-4">
                @if ($r->waktu_realisasi)
                    <span class="text-body-sm block {{ $telat ? 'text-error font-bold' : 'text-tertiary font-semibold' }}">{{ Fmt::tgl($r->waktu_realisasi) }}</span>
                    @if ($telat)
                        <span class="text-label-sm text-error">lewat target {{ (int) $r->jatuh_tempo->diffInDays($r->waktu_realisasi) }} hari</span>
                    @elseif ($r->jatuh_tempo)
                        <span class="text-label-sm text-tertiary">tepat waktu</span>
                    @endif
                @else
                    <span class="text-label-sm text-on-surface-variant">–</span>
                @endif
            </td>

            {{-- Verifikasi SPI --}}
            <td class="py-3 px-4">
                <x-badge-status :status="$r->status" />
                @if ($r->catatan_spi)<p class="text-label-sm text-on-surface-variant line-clamp-2 mt-1">{{ $r->catatan_spi }}</p>@endif
            </td>
        </tr>
    @endforeach
</x-datatable>
