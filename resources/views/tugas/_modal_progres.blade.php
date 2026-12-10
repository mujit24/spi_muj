{{--
    Jendela "Update progres" (dipakai di daftar & detail). Variabel: $t
    - ada sub-tugas  → centang sub-tugas yang sudah selesai (progres dihitung otomatis)
    - tanpa sub-tugas → geser persentase; 100% = selesai
--}}
@php $pr = $t->progres(); @endphp

<x-modal :id="'progres-'.$t->id" title="Update progres" :subtitle="\Illuminate\Support\Str::limit($t->judul, 70)" icon="trending_up">
    <form action="{{ route('tugas.progres', $t) }}" method="POST" class="space-y-space-md">
        @csrf
        @if ($t->sub->isNotEmpty())
            <div>
                <div class="flex items-center justify-between mb-2">
                    <span class="lbl !mb-0">Sub-tugas yang sudah selesai</span>
                    <span class="text-label-sm text-on-surface-variant">sekarang {{ $pr }}%</span>
                </div>
                <div class="max-h-72 overflow-y-auto rounded-2xl border border-surface-container-high divide-y divide-surface-container-high">
                    @foreach ($t->sub as $s)
                        <label class="flex items-center gap-3 px-3 py-2 cursor-pointer hover:bg-surface-container-low">
                            <input type="checkbox" name="sub[]" value="{{ $s->id }}" @checked($s->selesai_at) class="w-5 h-5 accent-[#006c4c] shrink-0" data-hitung-progres="{{ $t->id }}">
                            <span class="text-body-sm flex-1">{{ $s->judul }}</span>
                            @if ($s->tenggat)<span class="text-label-sm text-on-surface-variant whitespace-nowrap">{{ \App\Services\Spi\Fmt::tgl($s->tenggat) }}</span>@endif
                        </label>
                    @endforeach
                </div>
                <p class="text-title-sm mt-2">Progres menjadi <b data-progres-baru="{{ $t->id }}">{{ $pr }}%</b></p>
            </div>
        @else
            <div>
                <div class="flex items-center justify-between mb-2">
                    <label class="lbl !mb-0" for="pr-{{ $t->id }}">Persentase pekerjaan</label>
                    <span class="text-headline-sm leading-none" id="pr-out-{{ $t->id }}">{{ $pr }}%</span>
                </div>
                <input type="range" id="pr-{{ $t->id }}" name="progres" min="0" max="100" step="5" value="{{ $pr }}" data-out="#pr-out-{{ $t->id }}" class="w-full accent-[#323128]">
                <div class="flex justify-between text-label-sm text-on-surface-variant mt-1">
                    @foreach ([0, 25, 50, 75, 100] as $v)
                        <button type="button" class="px-2 py-0.5 rounded-full hover:bg-surface-container" data-set-range="#pr-{{ $t->id }}" data-nilai="{{ $v }}">{{ $v }}%</button>
                    @endforeach
                </div>
                <p class="text-label-sm text-on-surface-variant mt-1">100% = tugas ditandai selesai. Tips: pecah jadi sub-tugas agar progres terhitung otomatis.</p>
            </div>
        @endif

        <div>
            <label class="lbl" for="catatan-{{ $t->id }}">Catatan pekerjaan (opsional)</label>
            <textarea id="catatan-{{ $t->id }}" name="catatan" class="fld !min-h-[80px]" placeholder="mis. Draft sudah dikirim ke Komite, menunggu masukan"></textarea>
        </div>

        <div class="flex justify-end gap-2">
            <x-button variant="ghost" data-modal-close>Batal</x-button>
            <x-button type="submit" variant="accent" icon="save">Simpan progres</x-button>
        </div>
    </form>
</x-modal>
