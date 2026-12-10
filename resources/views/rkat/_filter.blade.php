{{-- Tab (Rencana | Realisasi | Laporan bulanan | PKAT & Laporan), entitas (Group / Holding / MUJI / ENM), tahun, posisi bulan. --}}
@use('App\Models\Spi\Rkat')
@use('App\Services\Spi\Fmt')

<div class="flex flex-wrap items-center gap-2 mb-space-md">
    <div class="inline-flex bg-surface-container-high p-1 rounded-full">
        @foreach (['rencana' => ['Rencana RKAT', 'account_tree', 'rkat.index'], 'realisasi' => ['Realisasi', 'fact_check', 'rkat.realisasi'], 'laporan' => ['Laporan bulanan', 'summarize', 'rkat.laporan'], 'pkat' => ['PKAT & Laporan', 'event_note', 'rkat.pkat']] as $k => [$l, $ic, $r])
            <a href="{{ $q([], $r) }}" class="flex items-center gap-1 px-4 py-1.5 rounded-full text-[13px] font-semibold {{ $tab === $k ? 'bg-inverse-surface text-inverse-on-surface' : 'text-on-surface-variant hover:text-on-surface' }}">
                <x-icon :name="$ic" class="text-[16px]" />{{ $l }}
            </a>
        @endforeach
    </div>

    <div class="inline-flex flex-wrap gap-1">
        @foreach (\App\Services\Spi\RkatRekap::ENTITAS as $e)
            <a href="{{ $q(['entitas' => $e]) }}" class="px-4 py-1.5 rounded-full text-[13px] font-semibold {{ $f['entitas'] === $e ? 'bg-primary-container text-on-primary-fixed' : 'bg-surface-container-high text-on-surface-variant hover:text-on-surface' }}">{{ Rkat::labelEntitas($e) }}</a>
        @endforeach
    </div>

    <form method="GET" action="{{ route($rute) }}" class="flex items-center gap-2 ml-auto">
        <input type="hidden" name="entitas" value="{{ $f['entitas'] }}">
        <select name="tahun" data-autosubmit class="fld !w-auto !py-1.5 !text-[13px]" aria-label="Tahun RKAT">
            @foreach ($f['daftarTahun'] as $t)
                <option value="{{ $t }}" @selected($f['tahun'] === $t)>Tahun {{ $t }}</option>
            @endforeach
        </select>
        @if ($tab === 'pkat')
            {{-- filter PKAT (kategori, TW, unit, cari) ikut saat ganti tahun --}}
            @foreach ($filter as $h => $v)<input type="hidden" name="{{ $h }}" value="{{ $v }}">@endforeach
        @else
        <select name="bulan" data-autosubmit class="fld !w-auto !py-1.5 !text-[13px]" aria-label="Posisi bulan" data-tip="Posisi realisasi s.d. bulan">
            @foreach (Fmt::BULAN as $i => $b)
                <option value="{{ $i + 1 }}" @selected($f['bulan'] === $i + 1)>s.d. {{ $b }}</option>
            @endforeach
        </select>
        @endif
    </form>
</div>
