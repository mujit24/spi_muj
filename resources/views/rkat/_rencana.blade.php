{{--
    Tabel RKAT (format sheet "PRINT FORMAT RKAT - PENUGASAN"): satu kegiatan, beberapa baris entitas.
    Ditambah kolom realisasi s.d. bulan & capaian. Data: $kegiatan (Rkat + baris + realisasi), $bulan.
--}}
@use('App\Models\Spi\Rkat')
@use('App\Models\Spi\RkatBaris')
@use('App\Services\Spi\Fmt')
@php $bln = Fmt::BULAN[$bulan - 1]; @endphp

<x-card padding="md">
    <x-datatable key="rkat-rencana" :empty="$kegiatan->isEmpty()" :empty-text="'Belum ada kegiatan RKAT '.$f['tahun'].' untuk '.$labelEntitas.'.'" :headers="[
        ['label' => 'No', 'width' => 50, 'class' => 'text-center'],
        ['label' => 'Kegiatan · program · laporan', 'width' => 300],
        ['label' => 'Auditee · PIC', 'width' => 170],
        ['label' => 'Anggaran', 'width' => 100, 'class' => 'text-right'],
        ['label' => 'Waktu', 'width' => 130],
        ['label' => 'Target', 'width' => 100],
        ['label' => 'Realisasi s.d. '.$bln, 'width' => 180],
        ['label' => 'Output kegiatan', 'width' => 160],
        ...($spi ? [['label' => 'Aksi', 'width' => 90, 'class' => 'text-center']] : []),
    ]">
        @foreach ($kegiatan as $k)
            @php $n = $k->baris->count(); @endphp
            @foreach ($k->baris as $i => $b)
                @php $cap = $b->capaian($bulan); [$sl, $sc] = config('spi.rkat_status.'.$b->statusSampai($bulan)); @endphp
                <tr class="align-top {{ $i === 0 ? 'border-t-2 border-surface-container-high' : '' }}">
                    @if ($i === 0)
                        <td rowspan="{{ $n }}" class="py-3 px-3 text-center text-title-sm">{{ $k->no }}</td>
                        <td rowspan="{{ $n }}" class="py-3 px-4">
                            <span class="text-title-sm block">{{ $k->nama_kegiatan }}</span>
                            @if ($k->nama_risiko)<span class="inline-block mt-1 px-2 py-0.5 rounded-full text-label-sm bg-surface-container-high" data-tip="Program kerja / nama risiko">{{ $k->nama_risiko }}</span>@endif
                            @if ($k->tujuan)<p class="text-body-sm text-on-surface-variant mt-1 line-clamp-2" data-tip="{{ $k->tujuan }}">{{ $k->tujuan }}</p>@endif
                            @include('rkat._kegiatan_laporan')
                        </td>
                    @endif
                    <td class="py-3 px-4 text-body-sm">
                        <span class="px-2 py-0.5 rounded-full text-label-sm font-bold bg-primary-container/50 text-on-primary-fixed">{{ Rkat::labelEntitas($b->entitas) }}</span>
                        <span class="block mt-1">{{ $b->auditee }}</span>
                        <span class="block text-label-sm text-on-surface-variant">{{ $b->pic }}</span>
                        @if ($b->catatan)<span class="block text-label-sm italic text-on-surface-variant mt-1">{{ $b->catatan }}</span>@endif
                    </td>
                    <td class="py-3 px-4 text-body-sm text-right whitespace-nowrap">{{ $b->anggaran ? 'Rp '.$b->anggaranTeks() : $b->anggaranTeks() }}</td>
                    <td class="py-3 px-4 text-body-sm">
                        {{ $b->waktu }}
                        <span class="block text-label-sm text-on-surface-variant">{{ Fmt::BULAN[$b->bulan_mulai - 1] === Fmt::BULAN[$b->bulan_selesai - 1] ? Fmt::BULAN[$b->bulan_mulai - 1] : mb_substr(Fmt::BULAN[$b->bulan_mulai - 1], 0, 3).' – '.mb_substr(Fmt::BULAN[$b->bulan_selesai - 1], 0, 3) }} {{ $b->durasi_hari ? ' · '.$b->durasi_hari.' hari kerja' : '' }}</span>
                    </td>
                    <td class="py-3 px-4 text-body-sm"><b>{{ RkatBaris::angka($b->target) }}</b> {{ $b->satuan }}</td>
                    <td class="py-3 px-4">
                        <div class="flex items-center gap-2">
                            <div class="flex-1 bg-surface-container-high h-2 rounded-full overflow-hidden"><div class="h-full {{ $cap >= 100 ? 'bg-tertiary' : 'bg-on-background' }}" style="width: {{ $cap }}%"></div></div>
                            <span class="text-label-sm font-bold w-9 text-right">{{ $cap }}%</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-1 mt-1">
                            <span class="text-label-sm text-on-surface-variant">{{ RkatBaris::angka($b->realisasiSampai($bulan)) }} / {{ RkatBaris::angka($b->target) }}{{ $b->persen() ? '%' : '' }}</span>
                            <span class="px-2 py-0.5 rounded-full text-label-sm font-bold {{ $sc }}">{{ $sl }}</span>
                            @if ($b->tertinggal($bulan))<span class="px-2 py-0.5 rounded-full text-label-sm font-bold bg-error-container/60 text-error" data-tip="Target s.d. {{ $bln }}: {{ RkatBaris::angka($b->targetSampai($bulan)) }}">Tertinggal</span>@endif
                        </div>
                    </td>
                    @if ($i === 0)
                        <td rowspan="{{ $n }}" class="py-3 px-4 text-body-sm">{{ $k->output }}</td>
                        @if ($spi)
                            <td rowspan="{{ $n }}" class="py-3 px-2 text-center whitespace-nowrap">
                                <a href="{{ route('rkat.edit', $k) }}" class="inline-grid place-items-center w-9 h-9 rounded-full hover:bg-surface-container-high" data-tip="Ubah kegiatan & rencana entitas" aria-label="Ubah"><x-icon name="edit" class="text-[20px]" /></a>
                            </td>
                        @endif
                    @endif
                </tr>
            @endforeach
        @endforeach
    </x-datatable>

    @if ($kegiatan->isNotEmpty())
        <div class="flex flex-wrap justify-end gap-x-6 gap-y-1 mt-3 px-2 text-body-sm">
            <span>Total anggaran (Holding): <b>Rp {{ number_format($ringkas['anggaran'], 0, ',', '.') }}</b></span>
            <span>Total durasi: <b>{{ number_format($ringkas['hari'], 0, ',', '.') }} hari kerja</b></span>
            <span class="text-on-surface-variant">Anggaran AP tercantum dalam RKA masing-masing anak perusahaan.</span>
        </div>
    @endif
</x-card>
