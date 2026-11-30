{{-- Laporan hasil dari surat tugas penugasan ini --}}
@use('App\Services\Spi\Fmt')

<div class="mb-space-md">
    <div class="flex items-center justify-between mb-2">
        <h4 class="text-title-sm">Laporan ({{ $p->laporan->count() }})</h4>
        @if (auth()->user()->role === 'SPI')
            <a href="{{ route('laporan.create', ['penugasan' => $p->id]) }}" class="flex items-center gap-1 text-title-sm text-primary"><x-icon name="add" />Tambah laporan</a>
        @endif
    </div>
    <div class="space-y-2">
        @forelse ($p->laporan as $l)
            <div data-href="{{ route('laporan.show', $l) }}" class="w-full cursor-pointer bg-surface-container-low hover:bg-surface-container rounded-2xl p-3 flex items-start justify-between gap-3">
                <div>
                    <div class="text-body-sm font-semibold">{{ $l->nomor }} · {{ $l->judul }}</div>
                    <div class="text-label-sm text-on-surface-variant mt-0.5">{{ $l->namaJenis() }} · {{ Fmt::tgl($l->tanggal) }}</div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    @include('laporan._tombol_lihat', ['l' => $l, 'kecil' => true])
                    <span class="px-2.5 py-1 rounded-full text-label-sm font-bold {{ $l->status === 'Terbit' ? 'bg-tertiary-container/30 text-tertiary' : 'bg-error-container/50 text-error' }}">{{ $l->status }}</span>
                </div>
            </div>
        @empty
            <p class="text-body-sm text-on-surface-variant">Belum ada laporan untuk surat tugas ini.</p>
        @endforelse
    </div>
</div>
