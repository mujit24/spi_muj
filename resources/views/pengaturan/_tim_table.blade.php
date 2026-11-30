{{-- Daftar anggota Tim SPI --}}
<div class="space-y-2">
    @foreach ($tim as $t)
        <div class="flex items-center justify-between gap-2 bg-surface-container-low rounded-2xl p-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-9 h-9 rounded-full bg-primary-container grid place-items-center font-bold shrink-0">{{ mb_substr($t->nama, 0, 1) }}</div>
                <div class="min-w-0">
                    <div class="text-title-sm truncate">{{ $t->nama }}</div>
                    <div class="text-label-sm text-on-surface-variant">NIK {{ $t->nik ?: '-' }} · {{ $t->jabatan }}</div>
                </div>
            </div>
            @if ($t->is_kepala)
                <span class="px-2.5 py-1 rounded-full bg-primary-container text-label-sm shrink-0">Penandatangan</span>
            @else
                <form action="{{ route('tim.destroy', $t->kode) }}" method="POST" data-confirm="Hapus {{ $t->nama }} dari tim?">
                    @csrf @method('DELETE')
                    <button class="p-1.5 rounded-full hover:bg-error-container text-error shrink-0" data-tip="Hapus"><x-icon name="delete" /></button>
                </form>
            @endif
        </div>
    @endforeach
</div>
