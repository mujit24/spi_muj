{{--
    Gantt chart agenda kerja. Data: $list, $gantt (TugasController::gantt()).
    Batang = mulai → tenggat tugas; isian gelap di dalam batang = progres sub-tugas.
    Baris sub-tugas: titik di tanggal tenggat sub-tugas (hijau = selesai).
    Garis merah vertikal = hari ini. Kolom abu-abu = Sabtu/Minggu.
--}}
@use('App\Services\Spi\Fmt')

@php
    $px = $gantt['px'];
    $lebar = $gantt['hari'] * $px;
    $kiri = 300;
    $x = $gantt['x'] ?? fn () => 0;
    $warna = [
        'selesai' => ['bg-tertiary/25', 'bg-tertiary'],
        'terlambat' => ['bg-error/20', 'bg-error'],
        'hari_ini' => ['bg-error/20', 'bg-error'],
        'segera' => ['bg-primary-container/60', 'bg-primary'],
        'berjalan' => ['bg-on-background/15', 'bg-on-background'],
        'belum' => ['bg-outline/20', 'bg-outline'],
    ];
    $sk = fn ($s) => route('tugas.index', array_merge($filter, ['skala' => $s]));
@endphp

<x-card padding="md">
    <div class="flex flex-wrap items-center gap-3 mb-3 text-label-sm text-on-surface-variant">
        <div class="inline-flex bg-surface-container-high p-1 rounded-full">
            <a href="{{ $sk('hari') }}" class="px-3 py-1 rounded-full {{ $filter['skala'] !== 'minggu' ? 'bg-inverse-surface text-inverse-on-surface' : '' }}">Per hari</a>
            <a href="{{ $sk('minggu') }}" class="px-3 py-1 rounded-full {{ $filter['skala'] === 'minggu' ? 'bg-inverse-surface text-inverse-on-surface' : '' }}">Ringkas</a>
        </div>
        <span class="flex items-center gap-1"><span class="w-3 h-3 rounded bg-on-background"></span>berjalan</span>
        <span class="flex items-center gap-1"><span class="w-3 h-3 rounded bg-primary"></span>mendekati tenggat</span>
        <span class="flex items-center gap-1"><span class="w-3 h-3 rounded bg-error"></span>terlambat</span>
        <span class="flex items-center gap-1"><span class="w-3 h-3 rounded bg-tertiary"></span>selesai</span>
        <span class="flex items-center gap-1"><span class="w-0.5 h-3 bg-error"></span>hari ini</span>
        <span class="ml-auto hidden xl:inline">Geser ke samping untuk melihat tanggal lain · klik batang untuk membuka tugas</span>
        <div class="inline-flex gap-1">
            <button type="button" data-gantt-ke="awal" class="flex items-center gap-1 px-3 py-1 rounded-full bg-surface-container-high hover:bg-surface-container-highest text-on-surface"><x-icon name="first_page" class="text-[16px]" />Awal</button>
            <button type="button" data-gantt-ke="hari-ini" class="flex items-center gap-1 px-3 py-1 rounded-full bg-surface-container-high hover:bg-surface-container-highest text-on-surface"><x-icon name="today" class="text-[16px]" />Hari ini</button>
        </div>
    </div>

    @if ($list->isEmpty())
        <p class="text-body-sm text-on-surface-variant py-6 text-center">Belum ada tugas pada filter ini.</p>
    @else
        <div class="overflow-x-auto rounded-2xl border border-surface-container-high" data-gantt data-gantt-hari-ini="{{ ($gantt['hariIni'] ?? 0) * $px }}" data-gantt-kiri="{{ $kiri }}">
            <div class="relative" style="width: {{ $kiri + $lebar }}px">
                {{-- latar: akhir pekan & garis hari ini (di belakang semua baris) --}}
                <div class="absolute top-0 bottom-0 z-0 pointer-events-none" style="left: {{ $kiri }}px; width: {{ $lebar }}px">
                    @foreach ($gantt['tanggal'] as $i => $d)
                        @if ($d['libur'])<div class="absolute top-0 bottom-0 bg-surface-container-low" style="left: {{ $i * $px }}px; width: {{ $px }}px"></div>@endif
                        @if ($d['senin'] && $px < 20)<div class="absolute top-0 bottom-0 border-l border-surface-container-high" style="left: {{ $i * $px }}px"></div>@endif
                    @endforeach
                    @if ($gantt['hariIni'] !== null && $gantt['hariIni'] < $gantt['hari'])
                        <div class="absolute top-0 bottom-0 w-0.5 bg-error z-20" style="left: {{ $gantt['hariIni'] * $px + intdiv($px, 2) }}px"></div>
                    @endif
                </div>

                {{-- kepala: bulan & tanggal --}}
                <div class="flex sticky top-0 z-30 bg-surface-container-lowest border-b border-surface-container-high">
                    <div class="sticky left-0 z-50 bg-surface-container-low shrink-0 px-4 flex items-end pb-2 text-label-sm uppercase font-bold" style="width: {{ $kiri }}px">Tugas · progres</div>
                    <div class="relative" style="width: {{ $lebar }}px; height: 48px">
                        @foreach ($gantt['bulan'] as $b)
                            <div class="absolute top-0 h-6 px-2 text-label-sm font-bold border-l border-surface-container-high truncate" style="left: {{ $b['mulai'] * $px }}px; width: {{ $b['hari'] * $px }}px">{{ $b['label'] }}</div>
                        @endforeach
                        @foreach ($gantt['tanggal'] as $i => $d)
                            @if ($px >= 20 || $d['senin'])
                                <div class="absolute top-6 h-6 text-center text-[11px] {{ $d['hariIni'] ? 'bg-error text-white rounded-full font-bold' : ($d['libur'] ? 'text-on-surface-variant/60' : 'text-on-surface-variant') }}"
                                     style="left: {{ $i * $px }}px; width: {{ $px >= 20 ? $px : 7 * $px }}px">{{ $d['d'] }}</div>
                            @endif
                        @endforeach
                    </div>
                </div>

                {{-- baris tugas & sub-tugas --}}
                @foreach ($list as $t)
                    @php
                        [$kode, $label] = $t->status();
                        [$track, $isi] = $warna[$kode];
                        $pr = $t->progres();
                        $l = $x($t->mulai);
                        $w = max($px, ((int) $t->mulai->diffInDays($t->tenggat) + 1) * $px);
                        $tip = $t->judul.' · '.Fmt::tgl($t->mulai).' – '.Fmt::tgl($t->tenggat).' · '.$pr.'% · '.$label;
                    @endphp
                    <div class="relative z-10 flex border-b border-surface-container-high hover:bg-surface-container-low/40">
                        <a href="{{ route('tugas.show', $t) }}" class="sticky left-0 z-40 shadow-[0_1px_0_0_#ede8db] bg-surface-container-lowest shrink-0 px-4 py-2 flex items-center gap-2 min-w-0 border-r border-surface-container-high" style="width: {{ $kiri }}px">
                            <span class="text-title-sm truncate flex-1 {{ $t->selesai() ? 'line-through opacity-60' : '' }}" title="{{ $t->judul }}">{{ $t->judul }}</span>
                            <span class="text-label-sm font-bold shrink-0">{{ $pr }}%</span>
                        </a>
                        <div class="relative" style="width: {{ $lebar }}px; height: 44px">
                            <a href="{{ route('tugas.show', $t) }}" data-tip="{{ $tip }}"
                               class="absolute top-2.5 h-6 rounded-full overflow-hidden {{ $track }} hover:ring-2 ring-on-background/30 z-10"
                               style="left: {{ $l }}px; width: {{ $w }}px">
                                <span class="absolute inset-y-0 left-0 {{ $isi }}" style="width: {{ $pr }}%"></span>
                                @if ($w >= 70)
                                    <span class="relative px-2 text-[11px] leading-6 font-bold {{ $pr >= 50 ? 'text-white' : '' }} whitespace-nowrap">{{ $pr }}%</span>
                                @endif
                            </a>
                            @if ($w < 70)
                                <span class="absolute top-3 text-[11px] font-bold whitespace-nowrap" style="left: {{ $l + $w + 6 }}px">{{ $pr }}%</span>
                            @endif
                        </div>
                    </div>
                    @foreach ($t->sub as $s)
                        <div class="relative z-10 flex border-b border-surface-container-high/60">
                            <div class="sticky left-0 z-40 shadow-[0_1px_0_0_#ede8db] bg-surface-container-lowest shrink-0 pl-9 pr-4 py-1 flex items-center gap-1.5 min-w-0 border-r border-surface-container-high" style="width: {{ $kiri }}px">
                                <x-icon :name="$s->selesai_at ? 'check_box' : 'check_box_outline_blank'" class="text-[16px] {{ $s->selesai_at ? 'text-tertiary' : 'text-on-surface-variant' }}" />
                                <span class="text-body-sm truncate {{ $s->selesai_at ? 'line-through text-on-surface-variant' : '' }}" title="{{ $s->judul }}">{{ $s->judul }}</span>
                            </div>
                            <div class="relative" style="width: {{ $lebar }}px; height: 28px">
                                @if ($s->tenggat)
                                    @php $telat = ! $s->selesai_at && $s->sisaHari() < 0; @endphp
                                    <span class="absolute top-1.5 w-4 h-4 rotate-45 rounded-[3px] z-10 {{ $s->selesai_at ? 'bg-tertiary' : ($telat ? 'bg-error' : 'bg-on-background') }}"
                                          style="left: {{ $x($s->tenggat) + intdiv($px, 2) - 8 }}px"
                                          data-tip="{{ $s->judul }} · tenggat {{ Fmt::tgl($s->tenggat) }}{{ $s->selesai_at ? ' · selesai' : '' }}"></span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                @endforeach
            </div>
        </div>
    @endif
</x-card>
