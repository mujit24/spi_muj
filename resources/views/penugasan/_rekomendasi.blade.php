{{-- Temuan & rekomendasi milik penugasan. Tambah/ubah lewat modul tindak_lanjut (format Tindak Lanjut SPI). --}}
@use('App\Services\Spi\Fmt')
@php $spi = auth()->user()->role === 'SPI'; @endphp

@if (! $p->kat()['rekomendasi'])
    <div class="bg-primary-container/20 rounded-2xl p-3 text-body-sm">
        <x-icon name="forum" class="text-[18px]" /> Penugasan konsultasi tidak menghasilkan temuan. Saran dituangkan dalam <b>{{ $p->kat()['output'] }}</b>.
    </div>
@else
    <div class="flex items-center justify-between mb-2">
        <h4 class="text-title-sm">Temuan &amp; rekomendasi ({{ $p->rekomendasi->count() }})</h4>
        @if ($spi)
            <a href="{{ route('tindak-lanjut.create', ['penugasan' => $p->id, 'unit' => $p->unit_code]) }}" class="flex items-center gap-1 text-title-sm text-primary"><x-icon name="add" />Tambah</a>
        @endif
    </div>

    <div class="space-y-2">
        @forelse ($p->rekomendasi as $r)
            <a href="{{ route('tindak-lanjut.show', $r) }}" class="w-full text-left bg-surface-container-low hover:bg-surface-container rounded-2xl p-3 flex items-start justify-between gap-3">
                <div>
                    <div class="text-body-sm font-semibold">{{ $r->kode }} · {{ $r->judul() }}</div>
                    <div class="text-label-sm text-on-surface-variant mt-0.5">
                        Target {{ $r->waktu_pelaksanaan ?: Fmt::tgl($r->jatuh_tempo) }}{{ $r->risiko ? ' · risiko '.$r->risiko : '' }}
                        · {{ filled($r->realisasi) ? 'realisasi diisi' : (filled($r->tanggapan) ? 'sudah ditanggapi' : 'belum ditanggapi') }}
                    </div>
                </div>
                <x-badge-status :status="$r->status" />
            </a>
        @empty
            <p class="text-body-sm text-on-surface-variant">Belum ada temuan dicatat.</p>
        @endforelse
    </div>
@endif
