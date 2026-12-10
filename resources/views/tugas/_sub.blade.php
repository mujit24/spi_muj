{{-- Checklist sub-tugas di detail tugas. Centang = progres tugas naik. Variabel: $t, $spi --}}
@use('App\Services\Spi\Fmt')

<x-card id="sub-tugas" :title="'Sub-tugas ('.$t->sub->whereNotNull('selesai_at')->count().'/'.$t->sub->count().')'" padding="md">
    <div class="divide-y divide-surface-container-high">
        @forelse ($t->sub as $s)
            @php $sisa = $s->sisaHari(); @endphp
            <div class="flex items-start gap-3 py-2.5 group">
                @if ($spi)
                    <form action="{{ route('tugas.sub.centang', $s) }}" method="POST" data-no-lock="1">
                        @csrf
                        <button type="submit" class="w-6 h-6 mt-0.5 rounded-md border-2 grid place-items-center {{ $s->selesai_at ? 'bg-tertiary border-tertiary text-white' : 'border-outline hover:border-on-background' }}"
                                aria-label="{{ $s->selesai_at ? 'Batalkan centang' : 'Centang selesai' }}" data-tip="{{ $s->selesai_at ? 'Batalkan centang' : 'Tandai selesai' }}">
                            @if ($s->selesai_at)<x-icon name="check" class="text-[18px]" />@endif
                        </button>
                    </form>
                @else
                    <x-icon :name="$s->selesai_at ? 'check_box' : 'check_box_outline_blank'" class="text-[22px] {{ $s->selesai_at ? 'text-tertiary' : 'text-on-surface-variant' }}" />
                @endif

                <div class="flex-1 min-w-0">
                    <span class="text-body-md {{ $s->selesai_at ? 'line-through text-on-surface-variant' : 'font-semibold' }}">{{ $s->judul }}</span>
                    <div class="flex flex-wrap gap-2 mt-0.5 text-label-sm text-on-surface-variant">
                        @if ($s->tenggat)
                            <span class="{{ ! $s->selesai_at && $sisa < 0 ? 'text-error font-bold' : '' }}">
                                <x-icon name="event" class="text-[14px]" /> {{ Fmt::tgl($s->tenggat) }}
                                @if (! $s->selesai_at){{ $sisa < 0 ? '· lewat '.abs($sisa).' hari' : ($sisa === 0 ? '· hari ini' : '· H-'.$sisa) }}@endif
                            </span>
                        @endif
                        @if ($s->selesai_at)<span>selesai {{ Fmt::tgl($s->selesai_at) }}{{ $s->oleh ? ' oleh '.$s->oleh->name : '' }}</span>@endif
                    </div>

                    @if ($spi)
                        <details class="mt-1">
                            <summary class="text-label-sm text-primary cursor-pointer w-fit opacity-0 group-hover:opacity-100 focus:opacity-100">ubah</summary>
                            <form action="{{ route('tugas.sub.update', $s) }}" method="POST" class="flex flex-wrap gap-2 mt-2">
                                @csrf @method('PUT')
                                <input name="judul" value="{{ $s->judul }}" class="fld flex-1 min-w-[200px] !py-1.5" required>
                                <input type="date" name="tenggat" value="{{ $s->tenggat?->toDateString() }}" class="fld !w-44 !py-1.5">
                                <x-button type="submit" size="sm">Simpan</x-button>
                            </form>
                        </details>
                    @endif
                </div>

                @if ($spi)
                    <form action="{{ route('tugas.sub.destroy', $s) }}" method="POST" data-confirm="Hapus sub-tugas &quot;{{ $s->judul }}&quot;?" class="opacity-0 group-hover:opacity-100 focus-within:opacity-100">
                        @csrf @method('DELETE')
                        <button type="submit" class="p-1.5 rounded-full hover:bg-error-container text-on-surface-variant hover:text-error" aria-label="Hapus sub-tugas"><x-icon name="delete" class="text-[18px]" /></button>
                    </form>
                @endif
            </div>
        @empty
            <p class="text-body-sm text-on-surface-variant py-2">Belum ada sub-tugas.</p>
        @endforelse
    </div>

    @if ($spi)
        <form action="{{ route('tugas.sub.store', $t) }}" method="POST" class="flex flex-wrap gap-2 mt-space-md pt-space-md border-t border-surface-container-high">
            @csrf
            <input name="judul" value="{{ old('jenis') ? '' : old('judul') }}" class="fld flex-1 min-w-[220px]" placeholder="Tambah sub-tugas, mis. Paparan ke Direksi" required>
            <input type="date" name="tenggat" value="{{ old('jenis') ? '' : old('tenggat') }}" class="fld !w-44" data-tip="Tenggat sub-tugas (opsional)">
            <x-button type="submit" icon="add" variant="secondary">Tambah</x-button>
        </form>
        @error('judul')<p class="err">{{ $message }}</p>@enderror
    @endif
</x-card>
