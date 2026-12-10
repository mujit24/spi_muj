{{--
    Kalender agenda kerja (Bulan | Minggu), Senin–Minggu. Data: $kalender (TugasController::kalender()).
    Tiap tanggal menuliskan tugas yang berjalan di hari itu (dari tanggal mulai s.d. tenggat), satu baris per tugas.
    Warna = identitas tugas (tugas yang sama berwarna sama di setiap hari; sub-tugas ikut warna tugasnya).
    Status lewat ikon: ⚠ terlambat · ⏱ mendekati tenggat · ✓ selesai. ⚑ = hari tenggat. ◆ = tenggat sub-tugas.
    Bulan: maks. $maks tugas per tanggal, sisanya "+n lainnya" → tampilan Minggu. SPI: tombol + = tambah tugas di tanggal itu.
--}}
@use('App\Services\Spi\Fmt')

@php
    $K = $kalender;
    $spi = auth()->user()->role === 'SPI';
    $minggu = $K['mode'] === 'minggu';
    $maks = $minggu ? PHP_INT_MAX : 5;
    $nav = fn (array $ubah) => route('tugas.index', array_merge($filter, ['tampilan' => 'kalender'], $ubah));
    // palet [latar, garis] — dibagikan berurutan menurut id tugas agar tugas berdekatan tidak sewarna
    $palet = [
        ['#dbeafe', '#2563eb'], ['#dcfce7', '#16a34a'], ['#fce7f3', '#db2777'], ['#ffedd5', '#ea580c'],
        ['#ede9fe', '#7c3aed'], ['#cffafe', '#0891b2'], ['#fef9c3', '#ca8a04'], ['#e0e7ff', '#4f46e5'],
        ['#ccfbf1', '#0d9488'], ['#fee2e2', '#dc2626'], ['#f3e8ff', '#9333ea'], ['#ecfccb', '#65a30d'],
    ];
    $warnaTugas = $list->pluck('id')->sort()->values()->flip()->map(fn ($i) => $palet[$i % count($palet)]);
    $warna = fn ($t) => $warnaTugas[$t->id] ?? $palet[0];
    $ikonStatus = [
        'terlambat' => ['error', 'text-error'], 'hari_ini' => ['error', 'text-error'],
        'segera' => ['schedule', 'text-on-primary-fixed'], 'selesai' => ['check_circle', 'text-tertiary'],
    ];
    $potong = $minggu ? 'break-words' : 'truncate'; // Minggu: judul ditulis lengkap
@endphp

<x-card padding="md">
    <div class="flex flex-wrap items-center gap-2 mb-3">
        <h3 class="text-headline-sm font-bold mr-2">{{ $K['label'] }}</h3>
        <div class="inline-flex gap-1">
            <a href="{{ $nav(['bulan' => $K['sebelum']]) }}" class="w-8 h-8 grid place-items-center rounded-full bg-surface-container-high hover:bg-surface-container-highest" aria-label="Sebelumnya" data-tip="Sebelumnya"><x-icon name="chevron_left" class="text-[18px]" /></a>
            <a href="{{ $nav(['bulan' => '']) }}" class="px-3 h-8 flex items-center rounded-full bg-surface-container-high hover:bg-surface-container-highest text-label-sm font-bold">Hari ini</a>
            <a href="{{ $nav(['bulan' => $K['sesudah']]) }}" class="w-8 h-8 grid place-items-center rounded-full bg-surface-container-high hover:bg-surface-container-highest" aria-label="Berikutnya" data-tip="Berikutnya"><x-icon name="chevron_right" class="text-[18px]" /></a>
        </div>
        <div class="inline-flex bg-surface-container-high p-1 rounded-full text-label-sm">
            <a href="{{ $nav(['mode' => 'bulan', 'bulan' => substr($K['acuan'], 0, 7)]) }}" class="px-3 py-1 rounded-full {{ ! $minggu ? 'bg-inverse-surface text-inverse-on-surface' : 'text-on-surface-variant' }}">Bulan</a>
            <a href="{{ $nav(['mode' => 'minggu', 'bulan' => $K['acuan']]) }}" class="px-3 py-1 rounded-full {{ $minggu ? 'bg-inverse-surface text-inverse-on-surface' : 'text-on-surface-variant' }}">Minggu</a>
        </div>
        <div class="ml-auto flex flex-wrap items-center gap-3 text-label-sm text-on-surface-variant">
            <span>warna = satu tugas</span>
            <span class="flex items-center gap-1"><x-icon name="error" class="text-[14px] text-error" />terlambat</span>
            <span class="flex items-center gap-1"><x-icon name="schedule" class="text-[14px]" />mendekati tenggat</span>
            <span class="flex items-center gap-1"><x-icon name="check_circle" class="text-[14px] text-tertiary" />selesai</span>
            <span class="flex items-center gap-1"><x-icon name="flag" class="text-[14px]" />tenggat</span>
            <span class="flex items-center gap-1"><span class="w-2 h-2 rotate-45 rounded-[2px] bg-on-background"></span>sub-tugas</span>
        </div>
    </div>

    <div class="overflow-x-auto rounded-2xl border border-surface-container-high">
        <div class="min-w-[760px]">
            <div class="grid grid-cols-7 bg-surface-container-low border-b border-surface-container-high text-label-sm font-bold uppercase text-on-surface-variant">
                @foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'] as $nh)
                    <div class="px-3 py-2 {{ $loop->index >= 5 ? 'text-on-surface-variant/60' : '' }}">{{ $nh }}</div>
                @endforeach
            </div>

            @foreach ($K['minggu'] as $m)
                <div class="grid grid-cols-7 {{ $loop->last ? '' : 'border-b border-surface-container-high' }}">
                    @foreach ($m['hari'] as $h)
                        <div class="group min-w-0 {{ $minggu ? 'min-h-[420px]' : 'min-h-[120px]' }} pb-2 {{ $loop->last ? '' : 'border-r border-surface-container-high' }} {{ $h['hariIni'] ? 'bg-primary-container/15' : ($h['luar'] || $h['libur'] ? 'bg-surface-container-low/70' : '') }}">
                            <div class="flex items-center justify-between px-2 pt-1.5 pb-1">
                                @if ($spi)
                                    <a href="{{ route('tugas.create', ['tanggal' => $h['tgl']->format('Y-m-d')]) }}" class="w-6 h-6 grid place-items-center rounded-full text-on-surface-variant opacity-0 group-hover:opacity-100 focus:opacity-100 hover:bg-surface-container-high" data-tip="Tambah tugas {{ Fmt::tgl($h['tgl']) }}" aria-label="Tambah tugas {{ Fmt::tgl($h['tgl']) }}"><x-icon name="add" class="text-[16px]" /></a>
                                @else
                                    <span></span>
                                @endif
                                <span class="text-[13px] {{ $h['hariIni'] ? 'w-7 h-7 grid place-items-center rounded-full bg-error text-white font-bold' : ($h['luar'] ? 'text-on-surface-variant/50' : 'font-semibold') }}">
                                    {{ $h['tgl']->day === 1 || ($loop->first && $loop->parent->first) ? $h['tgl']->day.' '.mb_substr(Fmt::BULAN[$h['tgl']->month - 1], 0, 3) : $h['tgl']->day }}
                                </span>
                            </div>

                            <div class="px-1.5 space-y-0.5">
                                @foreach (array_slice($h['tugas'], 0, $maks) as $r)
                                    @php
                                        $t = $r['t'];
                                        [$kode, $label] = $t->status();
                                        [$latar, $garis] = $warna($t);
                                        $ik = $ikonStatus[$kode] ?? null;
                                        $tip = $t->judul.' · '.Fmt::tgl($t->mulai).' – '.Fmt::tgl($t->tenggat).' (hari ke-'.$r['ke'].' dari '.$r['dari'].')'
                                            .($t->pic ? ' · '.$t->pic->name : '').' · '.$t->progres().'% · '.$label;
                                    @endphp
                                    <a href="{{ route('tugas.show', $t) }}" data-tip="{{ $tip }}"
                                       style="background: {{ $latar }}; border-left: 3px solid {{ $garis }}"
                                       class="flex items-start gap-1 pl-1.5 pr-1 py-0.5 rounded-r-md rounded-l-sm text-[12px] leading-[18px] text-[#1f1d1a] hover:ring-1 ring-on-background/40 {{ $r['tenggat'] ? 'font-bold' : '' }} {{ $t->selesai() ? 'opacity-60' : '' }}">
                                        <span class="{{ $potong }} min-w-0 flex-1 {{ $t->selesai() ? 'line-through' : '' }}">{{ $t->judul }}</span>
                                        @if ($ik)
                                            <x-icon :name="$ik[0]" class="text-[14px] mt-0.5 shrink-0 {{ $ik[1] }}" />
                                        @endif
                                        @if ($r['tenggat'])
                                            <x-icon name="flag" class="text-[14px] mt-0.5 shrink-0" />
                                        @endif
                                    </a>
                                @endforeach

                                @if (count($h['tugas']) > $maks)
                                    <a href="{{ $nav(['mode' => 'minggu', 'bulan' => $h['tgl']->format('Y-m-d')]) }}" class="block px-1.5 text-[12px] font-bold text-on-surface-variant hover:text-on-surface">+{{ count($h['tugas']) - $maks }} lainnya</a>
                                @endif

                                @foreach ($h['sub'] as ['s' => $s, 't' => $t])
                                    @php $telat = ! $s->selesai_at && $s->sisaHari() < 0; @endphp
                                    <a href="{{ route('tugas.show', $t) }}" data-tip="{{ $s->judul }} · sub-tugas dari {{ $t->judul }}{{ $s->selesai_at ? ' · selesai' : ($telat ? ' · terlambat' : '') }}"
                                       class="flex items-start gap-1.5 px-1.5 rounded-md hover:bg-surface-container-high text-[12px] leading-[18px] text-on-surface-variant">
                                        <span class="w-2 h-2 mt-[5px] rotate-45 rounded-[2px] shrink-0" style="background: {{ $warna($t)[1] }}"></span>
                                        <span class="{{ $potong }} min-w-0 {{ $s->selesai_at ? 'line-through' : ($telat ? 'text-error' : '') }}">{{ $s->judul }}</span>
                                        @if ($s->selesai_at)<x-icon name="check_circle" class="text-[14px] mt-0.5 shrink-0 text-tertiary" />@elseif ($telat)<x-icon name="error" class="text-[14px] mt-0.5 shrink-0 text-error" />@endif
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
    </div>

    @if ($list->isEmpty())
        <p class="text-body-sm text-on-surface-variant pt-3 text-center">Belum ada tugas pada filter ini.</p>
    @else
        <p class="text-label-sm text-on-surface-variant pt-3">Tugas ditulis di setiap hari kerja dari tanggal mulai sampai tenggat · satu tugas = satu warna yang sama di setiap hari (◆ sub-tugas ikut warna tugasnya) · huruf tebal + <x-icon name="flag" class="text-[13px] align-middle" /> = hari tenggat · klik tugas untuk membuka{{ $spi ? ' · arahkan ke tanggal lalu klik + untuk menambah tugas' : '' }}.</p>
    @endif
</x-card>
