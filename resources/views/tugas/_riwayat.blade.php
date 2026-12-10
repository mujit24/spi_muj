{{-- Riwayat update progres pekerjaan. Variabel: $t (updates.user dimuat) --}}
@use('App\Services\Spi\Fmt')

<x-card id="riwayat" :title="'Riwayat progres ('.$t->updates->count().')'" padding="md">
    @forelse ($t->updates as $u)
        <div class="flex gap-3 pb-3 relative">
            <div class="flex flex-col items-center shrink-0">
                <span class="w-10 h-10 rounded-full grid place-items-center text-label-sm font-bold {{ $u->progres >= 100 ? 'bg-tertiary text-white' : 'bg-surface-container-high' }}">{{ $u->progres }}%</span>
                @unless ($loop->last)<span class="w-0.5 flex-1 bg-surface-container-high mt-1"></span>@endunless
            </div>
            <div class="min-w-0 pt-1">
                <div class="text-label-sm text-on-surface-variant">{{ Fmt::tgl($u->created_at) }} {{ $u->created_at->format('H:i') }}{{ $u->user ? ' · '.$u->user->name : '' }}</div>
                @if ($u->catatan)<p class="text-body-sm whitespace-pre-line">{{ $u->catatan }}</p>@else<p class="text-body-sm text-on-surface-variant">Progres diperbarui.</p>@endif
            </div>
        </div>
    @empty
        <p class="text-body-sm text-on-surface-variant">Belum ada update. Pakai tombol "Update progres" untuk mencatat perkembangan pekerjaan.</p>
    @endforelse
</x-card>
