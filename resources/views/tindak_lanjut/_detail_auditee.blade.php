{{-- Kolom tindak lanjut auditee (tampilan baca). Saat auditee boleh mengisi, dipakai _form_tanggapan. --}}
@use('App\Services\Spi\Fmt')
@php
    $bukti = $r->bukti_link;
    $baris = [
        ['Tanggapan Auditee', $r->tanggapan],
        ['Rencana Aksi', $r->rencana_aksi],
        ['Waktu Pelaksanaan', $r->waktu_pelaksanaan.($r->jatuh_tempo ? ' (target '.Fmt::tgl($r->jatuh_tempo).')' : '')],
        ['Realisasi Auditee', $r->realisasi],
        ['Waktu Realisasi', $r->waktu_realisasi ? Fmt::tglPanjang($r->waktu_realisasi) : null],
    ];
@endphp

<div class="rounded-2xl border border-primary-container overflow-hidden mb-space-md">
    <div class="bg-primary-container/30 px-4 py-2 flex items-center justify-between">
        <span class="text-label-sm uppercase font-bold">Tindak lanjut auditee</span>
        @if ($r->diperbarui_auditee_at)
            <span class="text-label-sm text-on-surface-variant">diperbarui {{ Fmt::tgl($r->diperbarui_auditee_at) }}</span>
        @endif
    </div>
    <dl class="divide-y divide-surface-container-high">
        @foreach ($baris as [$k, $v])
            <div class="grid grid-cols-1 sm:grid-cols-[150px_1fr] gap-1 sm:gap-4 px-4 py-2.5">
                <dt class="text-label-sm uppercase text-on-surface-variant pt-0.5">{{ $k }}</dt>
                <dd class="text-body-sm whitespace-pre-line">{{ trim((string) $v) ?: '–' }}</dd>
            </div>
        @endforeach
        <div class="grid grid-cols-1 sm:grid-cols-[150px_1fr] gap-1 sm:gap-4 px-4 py-2.5">
            <dt class="text-label-sm uppercase text-on-surface-variant pt-0.5">Bukti/Link Realisasi</dt>
            <dd class="text-body-sm break-all">
                @forelse (preg_split('/[\s,]+/', (string) $bukti, -1, PREG_SPLIT_NO_EMPTY) as $b)
                    @if (filter_var($b, FILTER_VALIDATE_URL))
                        <a href="{{ $b }}" target="_blank" rel="noopener" class="text-primary underline block">{{ $b }}</a>
                    @else
                        <span class="block">{{ $b }}</span>
                    @endif
                @empty
                    –
                @endforelse
            </dd>
        </div>
    </dl>
</div>
