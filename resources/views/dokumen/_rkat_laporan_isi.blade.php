{{--
    Isi laporan bulanan pelaksanaan RKAT SPI — dipakai pratinjau layar (rkat._laporan) dan PDF (dokumen.rkat-laporan).
    Gaya: kelas .lap-* (CSS ada di masing-masing pemakai). Data: RkatRekap::buat() + $teks + $cfg.
--}}
@use('App\Models\Spi\Rkat')
@use('App\Models\Spi\RkatBaris')
@use('App\Services\Spi\Fmt')
@php
    $bln = Fmt::BULAN[$bulan - 1];
    $st = collect(config('spi.rkat_status'))->map(fn ($s) => $s[0]);
    $grup = $entitas === 'GROUP';
    $ringkasBaris = $grup ? $perEntitas + ['TOTAL' => $ringkas] : [$entitas => $ringkas];
@endphp

<div class="lap-kop">
    @if (! empty($logo))<img src="{{ $logo }}" alt="" class="lap-logo">@endif
    <div class="lap-judul">LAPORAN BULANAN PELAKSANAAN RKAT<br>SATUAN PENGAWAS INTERNAL {{ mb_strtoupper($labelEntitas) }}</div>
    <div class="lap-sub">{{ $labelEntitasLengkap }} · Tahun {{ $tahun }} · Posisi s.d. {{ $periode }}</div>
</div>

<h2>I. Pendahuluan</h2>
<p class="lap-p">{!! nl2br(e($teks['pengantar'])) !!}</p>

<h2>II. Ringkasan Capaian s.d. {{ $periode }}</h2>
<table class="lap-t">
    <thead>
        <tr><th>Entitas</th><th>Rencana kegiatan</th><th>Selesai</th><th>Berjalan</th><th>Belum / ditunda</th><th>Tertinggal jadwal</th><th>Capaian rata-rata</th><th>Anggaran (Rp)</th><th>Biaya s.d. {{ $bln }} (Rp)</th></tr>
    </thead>
    <tbody>
        @foreach ($ringkasBaris as $e => $x)
            <tr class="{{ $e === 'TOTAL' ? 'lap-tot' : '' }}">
                <td>{{ $e === 'TOTAL' ? 'MUJ Group' : Rkat::labelEntitas($e) }}</td>
                <td class="c">{{ $x['jumlah'] }}</td><td class="c">{{ $x['selesai'] }}</td><td class="c">{{ $x['berjalan'] }}</td>
                <td class="c">{{ $x['belum'] + $x['tunda'] }}</td><td class="c">{{ $x['tertinggal'] }}</td><td class="c"><b>{{ $x['capaian'] }}%</b></td>
                <td class="r">{{ $x['anggaran'] ? number_format($x['anggaran'], 0, ',', '.') : 'RKA '.($e === 'TOTAL' ? 'AP' : Rkat::labelEntitas($e)) }}</td>
                <td class="r">{{ $x['biaya'] ? number_format($x['biaya'], 0, ',', '.') : '–' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<h2>III. Realisasi Kegiatan RKAT</h2>
<table class="lap-t">
    <thead>
        <tr>
            <th style="width:4%">No</th><th style="width:20%">Kegiatan</th><th style="width:12%">Entitas / Auditee</th><th style="width:9%">Waktu</th>
            <th style="width:8%">Target tahunan</th><th style="width:6%">Rencana s.d. {{ mb_substr($bln, 0, 3) }}</th><th style="width:6%">Realisasi {{ mb_substr($bln, 0, 3) }}</th>
            <th style="width:6%">Realisasi s.d. {{ mb_substr($bln, 0, 3) }}</th><th style="width:6%">Capaian</th><th style="width:7%">Status</th><th>Keterangan</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($kegiatan as $k)
            @foreach ($k->baris as $i => $b)
                @php $isi = $b->isian($bulan); $pct = $b->persen() ? '%' : ''; @endphp
                <tr>
                    @if ($i === 0)
                        <td rowspan="{{ $k->baris->count() }}" class="c">{{ $k->no }}</td>
                        <td rowspan="{{ $k->baris->count() }}">{{ $k->nama_kegiatan }}</td>
                    @endif
                    <td>{{ Rkat::labelEntitas($b->entitas) }}<br><span class="lap-k">{{ $b->auditee }}</span></td>
                    <td>{{ $b->waktu }}</td>
                    <td>{{ RkatBaris::angka($b->target) }} {{ $b->satuan }}</td>
                    <td class="c">{{ RkatBaris::angka($b->targetSampai($bulan)) }}{{ $pct }}</td>
                    <td class="c">{{ $isi ? RkatBaris::angka($isi->jumlah).$pct : '–' }}</td>
                    <td class="c">{{ RkatBaris::angka($b->realisasiSampai($bulan)) }}{{ $pct }}</td>
                    <td class="c {{ $b->tertinggal($bulan) ? 'lap-merah' : '' }}"><b>{{ $b->capaian($bulan) }}%</b></td>
                    <td class="c">{{ $st[$b->statusSampai($bulan)] }}</td>
                    <td>{{ $isi?->keterangan }}@if ($isi?->link)<br><a href="{{ $isi->link }}" class="lap-k">Dokumen</a>@endif</td>
                </tr>
            @endforeach
        @endforeach
    </tbody>
</table>

<h2>IV. Laporan Hasil Pengawasan s.d. {{ $periode }}</h2>
@if ($laporanSd->isEmpty())
    <p class="lap-p">Belum ada laporan hasil pengawasan yang terbit untuk kegiatan RKAT s.d. {{ $periode }}.</p>
@else
    <table class="lap-t">
        <thead><tr><th style="width:4%">No</th><th style="width:22%">Nomor laporan</th><th style="width:10%">Tanggal</th><th>Judul laporan</th><th style="width:24%">Kegiatan RKAT</th><th style="width:8%">Dokumen</th></tr></thead>
        <tbody>
            @foreach ($laporanSd as $l)
                <tr>
                    <td class="c">{{ $loop->iteration }}</td>
                    <td>{{ $l->nomor }}</td>
                    <td class="c">{{ Fmt::tgl($l->tanggal) }}</td>
                    <td>{{ $l->judul }}</td>
                    <td>{{ $l->rkat?->no }}. {{ $l->rkat?->nama_kegiatan }}</td>
                    <td class="c">@if ($l->urlLihat())<a href="{{ $l->urlLihat() }}" class="lap-k">Lihat</a>@else – @endif</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

<h2>V. Kegiatan Tertinggal dari Jadwal</h2>
@if ($tertinggal->isEmpty())
    <p class="lap-p">Tidak ada. Seluruh kegiatan telah memenuhi target kumulatif sesuai jadwal RKAT s.d. {{ $periode }}.</p>
@else
    <ol class="lap-ol">
        @foreach ($tertinggal as $b)
            <li>{{ $b->rkat->nama_kegiatan }} — {{ Rkat::labelEntitas($b->entitas) }}: realisasi {{ RkatBaris::angka($b->realisasiSampai($bulan)) }} dari rencana {{ RkatBaris::angka($b->targetSampai($bulan)) }} {{ $b->satuan }} s.d. {{ $bln }}.</li>
        @endforeach
    </ol>
@endif

<h2>VI. Kendala dan Permasalahan</h2>
<p class="lap-p">{!! nl2br(e($teks['kendala'])) !!}</p>

<h2>VII. Rencana Kegiatan Bulan Berikutnya</h2>
<p class="lap-p">{!! nl2br(e($teks['rencana'])) !!}</p>
@if ($bulanDepan->isNotEmpty())
    <ol class="lap-ol">
        @foreach ($bulanDepan as $b)
            <li>{{ $b->rkat->nama_kegiatan }} — {{ Rkat::labelEntitas($b->entitas) }} ({{ $b->waktu }}; target {{ RkatBaris::angka($b->target) }} {{ $b->satuan }})</li>
        @endforeach
    </ol>
@endif

<h2>VIII. Penutup</h2>
<p class="lap-p">Demikian laporan bulanan pelaksanaan RKAT Satuan Pengawas Internal {{ $labelEntitas }} periode {{ $periode }} ini disampaikan. Atas perhatian dan arahannya diucapkan terima kasih.</p>

<table class="lap-ttd">
    <tr><td></td><td>{{ $cfg['kota'] ?? 'Bandung' }}, {{ Fmt::tglPanjang(\Illuminate\Support\Carbon::create($tahun, $bulan, 1)->endOfMonth()) }}<br>{{ $teks['ttd_jabatan'] }}<br><br><br><br><b><u>{{ $teks['ttd_nama'] ?: '(…………………………)' }}</u></b></td></tr>
</table>
