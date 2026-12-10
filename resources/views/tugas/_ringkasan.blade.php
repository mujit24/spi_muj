{{-- Kartu ringkasan agenda kerja. Data: $ringkas --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-space-md mb-space-md">
    @foreach ([
        ['Tugas aktif', $ringkas['aktif'], 'pending_actions', 'bg-surface-container-lowest'],
        ['Terlambat', $ringkas['terlambat'], 'running_with_errors', $ringkas['terlambat'] ? 'bg-error-container/50' : 'bg-surface-container-lowest'],
        ['Selesai', $ringkas['selesai'], 'task_alt', 'bg-surface-container-lowest'],
        ['Rata-rata progres tugas aktif', $ringkas['progres'].'%', 'donut_large', 'bg-inverse-surface text-inverse-on-surface'],
    ] as [$label, $nilai, $icon, $bg])
        <div class="{{ $bg }} rounded-3xl p-space-md shadow-sm flex items-center gap-3">
            <div class="w-11 h-11 rounded-2xl bg-primary-container text-on-primary-fixed grid place-items-center shrink-0"><x-icon :name="$icon" class="text-[22px]" /></div>
            <div>
                <div class="text-headline-sm leading-tight">{{ $nilai }}</div>
                <div class="text-label-sm opacity-75">{{ $label }}</div>
            </div>
        </div>
    @endforeach
</div>
