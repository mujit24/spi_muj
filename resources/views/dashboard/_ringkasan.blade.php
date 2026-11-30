{{-- 4 kartu ringkasan: total penugasan, rekomendasi, status TL (donat), antrean verifikasi --}}
@php
    $kat = config('spi_kategori');
    $done = $pk->where('tahap', 'SELESAI')->count();
    $st = config('spi.status_tl');
    // donat bertumpuk per status
    $C = 2 * M_PI * 50; $acc = 0; $arcs = [];
    foreach ($st as $kode => $s) {
        $f = $rs->count() ? $status[$kode] / $rs->count() : 0;
        $arcs[] = ['hex' => $s['hex'], 'dash' => max($f * $C - 2, 0), 'off' => -$acc * $C, 'tip' => $s['l'].': '.$status[$kode].' rekomendasi'];
        $acc += $f;
    }
@endphp

<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-12 gap-space-md mb-space-lg">
    <div class="xl:col-span-3 bg-surface-container-lowest rounded-3xl p-space-lg shadow-sm">
        <div class="flex items-start justify-between">
            <div>
                <span class="text-label-sm uppercase tracking-wider text-on-surface-variant">Total Penugasan {{ config('spi.tahun') }}</span>
                <div class="text-display-lg mt-1">{{ $pk->count() }}</div>
                <span class="text-body-sm text-tertiary font-bold">{{ $done }} selesai · {{ $pk->count() - $done }} berjalan/rencana</span>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-surface-container-high grid place-items-center"><x-icon name="assignment_turned_in" class="text-[24px]" /></div>
        </div>
        <div class="mt-space-md bg-surface-container-low/60 rounded-2xl p-space-sm space-y-1 text-body-sm text-on-surface-variant">
            @foreach ([
                ['Assurance (audit, reviu, evaluasi)', $pk->filter(fn ($p) => ($kat[$p->kategori]['grup'] ?? '') === 'Assurance')->count()],
                ['Konsultasi / advisory', $pk->where('kategori', 'KS')->count()],
                ['Ad-hoc / tujuan tertentu', $pk->where('kategori', 'AH')->count()],
                ['Di luar PKAT (tambahan)', $pk->where('sumber', '!=', 'PKAT')->count()],
            ] as [$l, $n])
                <div class="flex justify-between"><span>{{ $l }}</span><b class="text-on-surface">{{ $n }}</b></div>
            @endforeach
        </div>
    </div>

    <div class="xl:col-span-3 bg-surface-container-lowest rounded-3xl p-space-lg shadow-sm">
        <div class="flex items-start justify-between">
            <div>
                <span class="text-label-sm uppercase tracking-wider text-on-surface-variant">Rekomendasi Diterbitkan</span>
                <div class="text-display-lg mt-1">{{ $rs->count() }}</div>
                <span class="text-body-sm text-on-surface-variant">Tersebar di {{ $rs->pluck('unit_code')->unique()->count() }} divisi &amp; anak perusahaan</span>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-primary-container/40 grid place-items-center"><x-icon name="flag" class="text-[24px]" /></div>
        </div>
        <div class="mt-space-md">
            <span class="text-label-sm text-on-surface-variant block mb-1">Klasifikasi risiko temuan</span>
            <div class="flex gap-2">
                @foreach (['Tinggi' => 'text-error', 'Sedang' => 'text-primary', 'Rendah' => 'text-tertiary'] as $r => $c)
                    <div class="flex-1 bg-surface-container p-2.5 rounded-xl text-center"><span class="text-label-sm {{ $c }} font-bold block">{{ $r }}</span><span class="text-title-sm font-bold">{{ $risiko[$r] }}</span></div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="xl:col-span-3 bg-surface-container-lowest rounded-3xl p-space-lg shadow-sm">
        <div class="flex items-center justify-between mb-1"><span class="text-label-sm uppercase tracking-wider text-on-surface-variant">Status Tindak Lanjut</span><x-icon name="pie_chart" class="text-[20px] text-on-surface-variant" /></div>
        <div class="relative grid place-items-center py-1">
            <svg class="w-36 h-36 -rotate-90" viewBox="0 0 120 120">
                <circle cx="60" cy="60" r="50" fill="none" stroke="#ede8db" stroke-width="12"></circle>
                @foreach ($arcs as $a)
                    <circle cx="60" cy="60" r="50" fill="none" stroke="{{ $a['hex'] }}" stroke-width="12" stroke-dasharray="{{ $a['dash'] }} {{ $C }}" stroke-dashoffset="{{ $a['off'] }}" data-tip="{{ $a['tip'] }}"></circle>
                @endforeach
            </svg>
            <div class="absolute inset-0 grid place-items-center pointer-events-none"><div class="text-center"><div class="text-headline-md font-bold leading-none">{{ $pctSesuai }}%</div><div class="text-label-sm text-tertiary uppercase mt-1">Sesuai</div></div></div>
        </div>
        <div class="grid grid-cols-1 gap-y-1 text-body-sm mt-1">
            @foreach ($st as $kode => $s)
                <a href="{{ route('tindak-lanjut.index', ['st' => $kode]) }}" class="flex items-center justify-between gap-1 hover:underline"><span class="flex items-center gap-1.5 truncate"><span class="w-2 h-2 rounded-full shrink-0 {{ $s['d'] }}"></span>{{ $s['l'] }}</span><b>{{ $status[$kode] }}</b></a>
            @endforeach
        </div>
    </div>

    <div class="xl:col-span-3 bg-inverse-surface text-inverse-on-surface rounded-3xl p-space-lg shadow-md flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between"><span class="text-label-sm uppercase tracking-wider text-inverse-on-surface/70">Persetujuan SPI</span><span class="px-2.5 py-0.5 rounded-full bg-primary-container text-on-primary-fixed text-label-sm font-bold">Prioritas</span></div>
            <div class="flex items-baseline gap-2 mt-2"><span class="text-display-lg">{{ $status['VERIF'] }}</span><span class="text-title-sm text-inverse-on-surface/80">TL menunggu verifikasi</span></div>
            <p class="text-body-sm text-inverse-on-surface/70 mt-1">Bukti sudah diunggah auditee. Lewat jatuh tempo: <b class="text-primary-fixed">{{ $lewatTempo->count() }} rekomendasi</b>.</p>
        </div>
        <a href="{{ route('tindak-lanjut.index', ['st' => 'VERIF']) }}" class="mt-space-md w-full bg-primary-container hover:bg-primary text-on-primary-fixed hover:text-on-primary py-2.5 rounded-full text-title-sm font-bold flex items-center justify-center gap-1.5">Buka Antrean Review ({{ $status['VERIF'] }}) <x-icon name="arrow_forward" /></a>
    </div>
</div>
