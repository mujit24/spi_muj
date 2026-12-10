{{--
    Papan (kanban) agenda kerja: To Do · Dikerjakan · Selesai.
    Geser kartu antar kolom / ubah urutan (SortableJS) → POST tugas.papan.pindah → kartu diganti HTML terbaru.
    Data: $papan (kolom => koleksi tugas). Klik kartu = buka detail.
--}}
@php
    $spi = auth()->user()->role === 'SPI';
    $gaya = [
        'todo' => ['radio_button_unchecked', 'bg-surface-container-high', 'Belum dikerjakan'],
        'progres' => ['autorenew', 'bg-primary-container/60', 'Sedang dikerjakan'],
        'selesai' => ['task_alt', 'bg-tertiary-container/50', 'Selesai'],
    ];
@endphp

@if ($spi)
    <p class="text-label-sm text-on-surface-variant mb-2 flex items-center gap-1"><x-icon name="drag_pan" class="text-[16px]" /> Geser kartu ke kolom lain untuk mengubah status, atau naik-turun untuk mengatur urutan. Ke <b>Selesai</b> = sub-tugas yang tersisa ikut dicentang.</p>
@endif

<div class="grid grid-cols-1 lg:grid-cols-3 gap-space-md items-start" data-papan data-url="{{ route('tugas.papan.pindah') }}">
    @foreach (\App\Models\Spi\Tugas::KOLOM_PAPAN as $k => $judul)
        @php [$ikon, $bg, $ket] = $gaya[$k]; @endphp
        <section class="rounded-3xl bg-surface-container-low p-3 flex flex-col min-h-[240px]">
            <header class="flex items-center gap-2 px-1 pb-3">
                <span class="w-8 h-8 rounded-xl {{ $bg }} grid place-items-center"><x-icon :name="$ikon" class="text-[18px]" /></span>
                <h3 class="text-title-md font-bold">{{ $judul }}</h3>
                <span class="px-2 py-0.5 rounded-full bg-surface-container-lowest text-label-sm font-bold" data-jumlah="{{ $k }}">{{ $papan[$k]->count() }}</span>
                @if ($k === 'todo' && $spi)
                    <a href="{{ route('tugas.create') }}" class="ml-auto w-8 h-8 rounded-full grid place-items-center hover:bg-surface-container-high" data-tip="Tambah tugas" aria-label="Tambah tugas"><x-icon name="add" /></a>
                @endif
            </header>
            <div class="flex-1 space-y-2 min-h-[120px] rounded-2xl" data-kolom="{{ $k }}">
                @foreach ($papan[$k] as $t)
                    @include('tugas._kartu', ['t' => $t, 'spi' => $spi])
                @endforeach
            </div>
            <p class="text-label-sm text-on-surface-variant text-center py-4 {{ $papan[$k]->isEmpty() ? '' : 'hidden' }}" data-kosong="{{ $k }}">{{ $spi ? 'Geser kartu ke sini' : 'Kosong' }}</p>
        </section>
    @endforeach
</div>

@if ($spi)
    @push('modals')
        @foreach ($list as $t)
            @include('tugas._modal_progres', ['t' => $t])
        @endforeach
    @endpush

    @push('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.15.2/Sortable.min.js" integrity="sha384-BSxuMLxX+FCbTdYec3TbXlnMGEEM2QXTFdtDaveen71o+jswm2J36+xFqp8k4VHM" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script>
    (function () {
        const papan = document.querySelector('[data-papan]');
        if (!papan || !window.Sortable) return;
        const token = document.querySelector('meta[name=csrf-token]').content;

        const hitung = function () {
            papan.querySelectorAll('[data-kolom]').forEach(function (kol) {
                const n = kol.querySelectorAll('.kartu-tugas').length;
                papan.querySelector('[data-jumlah="' + kol.dataset.kolom + '"]').textContent = n;
                papan.querySelector('[data-kosong="' + kol.dataset.kolom + '"]').classList.toggle('hidden', n > 0);
            });
        };

        papan.querySelectorAll('[data-kolom]').forEach(function (kol) {
            Sortable.create(kol, {
                group: 'agenda',
                animation: 160,
                ghostClass: 'opacity-40',
                chosenClass: 'ring-2',
                dragClass: 'rotate-2',
                filter: 'button, a',
                preventOnFilter: false,
                onStart: function () { document.body.dataset.geser = '1'; },
                onEnd: function (e) {
                    setTimeout(function () { delete document.body.dataset.geser; }, 80);
                    const kartu = e.item, ke = e.to.dataset.kolom, dari = e.from.dataset.kolom;
                    if (e.from === e.to && e.oldIndex === e.newIndex) return;

                    if (ke === 'selesai' && dari !== 'selesai' && +kartu.dataset.subSisa > 0
                        && !confirm('Tandai "' + kartu.dataset.judul + '" selesai? ' + kartu.dataset.subSisa + ' sub-tugas yang belum dicentang ikut dicentang.')) {
                        e.from.insertBefore(kartu, e.from.children[e.oldIndex] || null);
                        hitung();
                        return;
                    }
                    hitung();

                    const body = new FormData();
                    body.append('tugas_id', kartu.dataset.id);
                    body.append('kolom', ke);
                    e.to.querySelectorAll('.kartu-tugas').forEach(c => body.append('urutan[]', c.dataset.id));
                    kartu.classList.add('opacity-60');

                    fetch(papan.dataset.url, { method: 'POST', body: body, headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' } })
                        .then(r => r.ok ? r.json() : Promise.reject(r))
                        .then(function (res) {
                            const div = document.createElement('div');
                            div.innerHTML = res.html.trim();
                            kartu.replaceWith(div.firstElementChild);
                            if (dari !== ke) window.toast(res.pesan);
                        })
                        .catch(function () {
                            window.toast('Gagal menyimpan — halaman dimuat ulang.');
                            setTimeout(() => location.reload(), 900);
                        });
                },
            });
        });
    })();
    </script>
    @endpush
@endif
