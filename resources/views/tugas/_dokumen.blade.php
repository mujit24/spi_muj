{{-- Dokumen tugas berupa link (laporan, notulen, BA, …) — dibuka di tab baru. Variabel: $t, $spi --}}
@use('App\Services\Spi\Fmt')

<x-card id="dokumen" :title="'Dokumen ('.$t->dokumen->count().')'" subtitle="Cukup tempel link Google Drive / Docs / Sheets — tanpa upload berkas" padding="md">
    <div class="space-y-2">
        @forelse ($t->dokumen as $d)
            <div class="flex items-start gap-3 p-3 rounded-2xl bg-surface-container-low group">
                <div class="w-9 h-9 rounded-xl bg-surface-container-lowest grid place-items-center shrink-0"><x-icon :name="$d->ikon()" class="text-[20px]" /></div>
                <div class="flex-1 min-w-0">
                    <a href="{{ $d->link }}" target="_blank" rel="noopener" class="text-title-sm hover:underline break-words">{{ $d->judul }}</a>
                    <div class="text-label-sm text-on-surface-variant">{{ $d->jenis }} · {{ Fmt::tgl($d->created_at) }}{{ $d->pembuat ? ' · '.$d->pembuat->name : '' }}</div>
                </div>
                <x-button size="sm" variant="success" icon="open_in_new" :href="$d->link" target="_blank" rel="noopener" :data-tip="'Buka '.$d->judul.' di tab baru'">Lihat</x-button>
                @if ($spi)
                    <form action="{{ route('tugas.dokumen.destroy', $d) }}" method="POST" data-confirm="Hapus link &quot;{{ $d->judul }}&quot;?" class="opacity-0 group-hover:opacity-100 focus-within:opacity-100">
                        @csrf @method('DELETE')
                        <button type="submit" class="p-1.5 rounded-full hover:bg-error-container text-on-surface-variant hover:text-error" aria-label="Hapus link"><x-icon name="delete" class="text-[18px]" /></button>
                    </form>
                @endif
            </div>
        @empty
            <p class="text-body-sm text-on-surface-variant">Belum ada dokumen.</p>
        @endforelse
    </div>

    @if ($spi)
        <form action="{{ route('tugas.dokumen.store', $t) }}" method="POST" class="grid grid-cols-1 gap-2 mt-space-md pt-space-md border-t border-surface-container-high">
            @csrf
            <div class="grid grid-cols-[130px_1fr] gap-2">
                <select name="jenis" class="fld" aria-label="Jenis dokumen">
                    @foreach (config('spi.tugas_dokumen') as $j)<option @selected(old('jenis') === $j)>{{ $j }}</option>@endforeach
                </select>
                <input name="judul" value="{{ old('jenis') ? old('judul') : '' }}" class="fld" placeholder="Nama dokumen, mis. Notulen Rapat Komite" required>
            </div>
            <input type="url" name="link" value="{{ old('link') }}" class="fld {{ $errors->dokumen->has('link') ? 'is-invalid' : '' }}" placeholder="https://drive.google.com/file/d/…/view" required>
            @foreach ($errors->dokumen->all() as $m)<p class="err">{{ $m }}</p>@endforeach
            <x-button type="submit" icon="add_link" variant="secondary">Tambah link dokumen</x-button>
        </form>
    @endif
</x-card>
