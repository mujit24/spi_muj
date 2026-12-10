{{--
    Isian realisasi bulan terpilih untuk semua baris entitas (satu form, simpan sekaligus).
    Satuan "%": isi posisi capaian (%) s.d. bulan ini. Satuan lain: jumlah yang terlaksana PADA bulan ini.
    Data: $kegiatan, $bulan. PIMPINAN: hanya lihat.
--}}
@use('App\Models\Spi\Rkat')
@use('App\Models\Spi\RkatBaris')
@use('App\Services\Spi\Fmt')
@php
    $bln = Fmt::BULAN[$bulan - 1];
    $status = collect(config('spi.rkat_status'))->map(fn ($s) => $s[0])->all();
@endphp

<x-card padding="md">
    <div class="flex flex-wrap items-center gap-3 mb-3">
        <h3 class="text-title-md font-bold">Realisasi {{ $bln }} {{ $f['tahun'] }} · {{ $labelEntitas }}</h3>
        <label class="flex items-center gap-2 text-body-sm ml-auto cursor-pointer">
            <input type="checkbox" data-rkat-terjadwal class="w-4 h-4 accent-on-background"> Hanya yang dijadwalkan / sudah diisi bulan ini
        </label>
    </div>
    <p class="text-label-sm text-on-surface-variant mb-3 flex items-start gap-1">
        <x-icon name="info" class="text-[16px]" />
        <span>Kolom <b>Realisasi bulan ini</b>: jumlah yang terlaksana pada {{ $bln }} (dijumlahkan otomatis menjadi realisasi s.d. bulan).
        Untuk satuan <b>%</b> (Ad-hoc, Konsultasi) isi posisi capaian % s.d. {{ $bln }}. Status <b>Selesai</b> otomatis bila target tahunan tercapai.</span>
    </p>

    <form method="POST" action="{{ route('rkat.realisasi.simpan') }}">
        @csrf
        @foreach (['tahun', 'bulan', 'entitas'] as $h)<input type="hidden" name="{{ $h }}" value="{{ $f[$h] }}">@endforeach

        <x-datatable key="rkat-realisasi" :empty="$kegiatan->isEmpty()" empty-text="Belum ada RKAT untuk filter ini." :headers="[
            ['label' => 'Entitas · auditee', 'width' => 190],
            ['label' => 'Jadwal', 'width' => 130],
            ['label' => 'Target', 'width' => 140],
            ['label' => 'Realisasi bulan ini', 'width' => 130],
            ['label' => 'Status', 'width' => 140],
            ['label' => 'Keterangan · link dokumen', 'width' => 330],
            ['label' => 'Biaya (Rp)', 'width' => 130],
            ['label' => 's.d. '.$bln, 'width' => 150],
        ]">
            @foreach ($kegiatan as $k)
                <tr class="bg-surface-container-low/70" data-rkat-kegiatan>
                    <td colspan="8" class="py-2 px-4">
                        <span class="text-title-sm">{{ $k->no }}. {{ $k->nama_kegiatan }}</span>
                        @include('rkat._kegiatan_laporan', ['modeChip' => true])
                    </td>
                </tr>
                @foreach ($k->baris as $b)
                    @php
                        $isi = $b->isian($bulan);
                        $cap = $b->capaian($bulan);
                        $kunci = 'r.'.$b->id;
                        $terjadwal = $b->direncanakan($bulan) || $isi;
                    @endphp
                    <tr class="align-top" data-rkat-baris data-terjadwal="{{ $terjadwal ? 1 : 0 }}">
                        <td class="py-2 px-4 text-body-sm">
                            <span class="px-2 py-0.5 rounded-full text-label-sm font-bold bg-primary-container/50 text-on-primary-fixed">{{ Rkat::labelEntitas($b->entitas) }}</span>
                            <span class="block mt-1">{{ $b->auditee }}</span>
                        </td>
                        <td class="py-2 px-4 text-body-sm">
                            {{ $b->waktu }}
                            @if ($b->direncanakan($bulan))<span class="block text-label-sm font-bold text-tertiary">dijadwalkan {{ $bln }}</span>@endif
                        </td>
                        <td class="py-2 px-4 text-body-sm">
                            <b>{{ RkatBaris::angka($b->target) }}</b> {{ $b->satuan }}
                            <span class="block text-label-sm text-on-surface-variant">rencana s.d. {{ mb_substr($bln, 0, 3) }}: {{ RkatBaris::angka($b->targetSampai($bulan)) }}</span>
                        </td>
                        @if ($spi)
                            <td class="py-2 px-3">
                                <div class="flex items-center gap-1">
                                    <input type="number" step="any" min="0" name="r[{{ $b->id }}][jumlah]" value="{{ old($kunci.'.jumlah', $isi ? RkatBaris::angka($isi->jumlah) : '') }}" class="fld !py-1.5 !w-20 text-right" placeholder="0" aria-label="Realisasi bulan ini">
                                    <span class="text-label-sm text-on-surface-variant">{{ $b->persen() ? '%' : '' }}</span>
                                </div>
                                @error($kunci.'.jumlah')<p class="err">{{ $message }}</p>@enderror
                            </td>
                            <td class="py-2 px-3">
                                <select name="r[{{ $b->id }}][status]" class="fld !py-1.5 !text-[13px]" aria-label="Status">
                                    @unless ($isi)<option value="">– {{ config('spi.rkat_status.'.$b->statusSampai($bulan))[0] }} –</option>@endunless
                                    @foreach ($status as $kode => $l)
                                        <option value="{{ $kode }}" @selected(old($kunci.'.status', $isi?->status) === $kode)>{{ $l }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="py-2 px-3 space-y-1">
                                <textarea name="r[{{ $b->id }}][keterangan]" rows="1" class="fld !py-1.5 !text-[13px]" placeholder="Uraian pelaksanaan / nomor laporan…">{{ old($kunci.'.keterangan', $isi?->keterangan) }}</textarea>
                                <input type="url" name="r[{{ $b->id }}][link]" value="{{ old($kunci.'.link', $isi?->link) }}" class="fld !py-1.5 !text-[13px]" placeholder="Link dokumen (Google Drive, opsional)">
                                @error($kunci.'.link')<p class="err">{{ $message }}</p>@enderror
                            </td>
                            <td class="py-2 px-3">
                                <input type="number" min="0" step="1" name="r[{{ $b->id }}][biaya]" value="{{ old($kunci.'.biaya', $isi?->biaya) }}" class="fld !py-1.5 !text-[13px] text-right" placeholder="opsional" aria-label="Biaya realisasi">
                            </td>
                        @else
                            <td class="py-2 px-4 text-body-sm">{{ $isi ? RkatBaris::angka($isi->jumlah).($b->persen() ? '%' : '') : '–' }}</td>
                            <td class="py-2 px-4">@if ($isi)<span class="px-2 py-0.5 rounded-full text-label-sm font-bold {{ config('spi.rkat_status.'.$isi->status)[1] }}">{{ $status[$isi->status] }}</span>@else – @endif</td>
                            <td class="py-2 px-4 text-body-sm">
                                {{ $isi?->keterangan ?: '–' }}
                                @if ($isi?->link)<a href="{{ $isi->link }}" target="_blank" rel="noopener" class="flex items-center gap-1 text-label-sm font-semibold underline mt-1"><x-icon name="link" class="text-[16px]" />Dokumen</a>@endif
                            </td>
                            <td class="py-2 px-4 text-body-sm text-right">{{ $isi?->biaya ? number_format($isi->biaya, 0, ',', '.') : '–' }}</td>
                        @endif
                        <td class="py-2 px-4">
                            <div class="flex items-center gap-2">
                                <div class="flex-1 bg-surface-container-high h-2 rounded-full overflow-hidden"><div class="h-full {{ $cap >= 100 ? 'bg-tertiary' : 'bg-on-background' }}" style="width: {{ $cap }}%"></div></div>
                                <span class="text-label-sm font-bold">{{ $cap }}%</span>
                            </div>
                            <span class="text-label-sm text-on-surface-variant">{{ RkatBaris::angka($b->realisasiSampai($bulan)) }} / {{ RkatBaris::angka($b->target) }}{{ $b->persen() ? '%' : '' }}</span>
                            @if ($b->tertinggal($bulan))<span class="block text-label-sm font-bold text-error">tertinggal jadwal</span>@endif
                        </td>
                    </tr>
                @endforeach
            @endforeach
        </x-datatable>

        @if ($spi && $kegiatan->isNotEmpty())
            <div class="sticky bottom-0 z-20 -mx-space-md -mb-space-md mt-3 px-space-md py-3 bg-surface-container-lowest/95 backdrop-blur border-t border-surface-container-high rounded-b-3xl flex flex-wrap items-center gap-3">
                <span class="text-body-sm text-on-surface-variant">Hanya baris yang diisi yang disimpan. Baris yang dikosongkan kembali dihapus dari realisasi {{ $bln }}.</span>
                <x-button type="submit" icon="save" class="ml-auto">Simpan realisasi {{ $bln }}</x-button>
            </div>
        @endif
    </form>
</x-card>

@push('scripts')
<script>
(function () {
    const cb = document.querySelector('[data-rkat-terjadwal]');
    if (!cb) return;
    const KUNCI = 'spi.rkat.terjadwal';
    const atur = function () {
        let kegiatan = null, ada = false;
        document.querySelectorAll('[data-rkat-kegiatan], [data-rkat-baris]').forEach(function (tr) {
            if (tr.hasAttribute('data-rkat-kegiatan')) {
                if (kegiatan) kegiatan.hidden = !ada;
                kegiatan = tr; ada = false;
                return;
            }
            const tampil = !cb.checked || tr.dataset.terjadwal === '1';
            tr.hidden = !tampil;
            ada = ada || tampil;
        });
        if (kegiatan) kegiatan.hidden = !ada;
    };
    try { cb.checked = localStorage.getItem(KUNCI) === '1'; } catch (e) {}
    cb.addEventListener('change', function () {
        try { localStorage.setItem(KUNCI, cb.checked ? '1' : '0'); } catch (e) {}
        atur();
    });
    atur();
})();
</script>
@endpush
