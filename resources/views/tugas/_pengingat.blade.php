{{-- Pengingat: tugas/sub-tugas yang masuk masa pengingat (H-n) atau terlambat. Data: $pengingat (Tugas::pengingat()) --}}
@use('App\Services\Spi\Fmt')

@if ($pengingat->isNotEmpty())
    <div class="rounded-3xl border border-primary-container bg-primary-container/15 p-space-md mb-space-md">
        <div class="flex items-center gap-2 mb-2">
            <x-icon name="notifications_active" class="text-[20px] text-on-primary-fixed" />
            <span class="text-title-sm font-bold">Pengingat ({{ $pengingat->count() }})</span>
            <span class="text-label-sm text-on-surface-variant">tugas yang mendekati atau melewati tenggat</span>
        </div>
        <div class="flex flex-wrap gap-2">
            @foreach ($pengingat as $r)
                <a href="{{ route('tugas.show', $r['tugas']) }}{{ $r['sub'] ? '#sub-tugas' : '' }}"
                   class="flex items-center gap-2 rounded-full pl-2 pr-3 py-1 text-body-sm bg-surface-container-lowest hover:bg-surface-container shadow-sm">
                    <span class="px-2 py-0.5 rounded-full text-label-sm font-bold {{ $r['sisa'] < 0 ? 'bg-error text-white' : ($r['sisa'] === 0 ? 'bg-error-container text-error' : 'bg-primary-container text-on-primary-fixed') }}">
                        {{ $r['sisa'] < 0 ? 'Lewat '.abs($r['sisa']).' hr' : ($r['sisa'] === 0 ? 'Hari ini' : 'H-'.$r['sisa']) }}
                    </span>
                    <span class="font-semibold">{{ \Illuminate\Support\Str::limit($r['judul'], 48) }}</span>
                    @if ($r['sub'])<span class="text-label-sm text-on-surface-variant">· sub dari {{ \Illuminate\Support\Str::limit($r['tugas']->judul, 30) }}</span>@endif
                    <span class="text-label-sm text-on-surface-variant">{{ Fmt::tgl($r['tenggat']) }}</span>
                </a>
            @endforeach
        </div>
    </div>
@endif
