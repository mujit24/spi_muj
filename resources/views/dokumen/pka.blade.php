<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>PKA {{ $pka['no'] }}</title>
<style>
  @page { size: A4 portrait; margin: 78pt 45pt 55pt 45pt; }
  body { font-family: "Times New Roman", Times, serif; font-size: 8.5pt; line-height: 10.5pt; color: #000; margin: 0; }
  header { position: fixed; top: -50pt; left: 0; height: 30pt; }
  header img { width: 80pt; }
  h1 { font-size: 10pt; line-height: 13pt; text-align: center; margin: 0; }
  h2 { font-size: 10pt; line-height: 13pt; text-align: center; margin: 0 30pt 14pt; }
  table.info { border-collapse: collapse; font-size: 9pt; line-height: 11.5pt; margin-bottom: 10pt; }
  table.info td { padding: 0 0 1pt; vertical-align: top; }
  table.info td.k { width: 105pt; font-weight: bold; }
  table.info td.s { width: 13pt; }
  table.pka { width: 505pt; border-collapse: collapse; }
  table.pka th, table.pka td { border: .6pt solid #000; vertical-align: top; }
  table.pka thead th { background: #d9d9d9; font-weight: bold; text-align: center; vertical-align: middle; padding: 2pt; }
  table.pka td { padding: 3pt 5pt 4pt; }
  table.pka td.no { text-align: center; font-weight: bold; }
  table.pka td.ctr { text-align: center; padding-top: 6pt; }
  table.pka td.ref { text-align: center; vertical-align: middle; font-weight: bold; }
  table.pka td.span { border-top-width: 0; border-bottom-width: 0; }
  table.pka td.span.first { border-top-width: .6pt; }
  table.pka td.span.last { border-bottom-width: .6pt; }
  table.pka tbody tr:last-child td { border-bottom-width: .6pt; }
  table.pka tr.sec td { background: #d9d9d9; font-weight: bold; padding: 2pt 4pt; }
  table.pka tr.gap td { background: #d9d9d9; height: 6pt; padding: 0; }
  .j { text-align: justify; }
  tr { page-break-inside: avoid; }
  .ttd { margin-left: 320pt; margin-top: 28pt; font-size: 9pt; line-height: 12pt; page-break-inside: avoid; }
  .ttd .ruang { height: 48pt; }
  .u { text-decoration: underline; font-weight: bold; }
</style>
</head>
<body>
  <header>@if($logo)<img src="{{ $logo }}" alt="">@endif</header>

  <h1>PROGRAM KERJA AUDIT</h1>
  <h2>{{ mb_strtoupper($p->judul) }}</h2>

  <table class="info">
    @foreach($pka['info'] as [$k, $v])
      <tr><td class="k">{{ $k }}</td><td class="s">:</td><td>{!! nl2br(e($v)) !!}</td></tr>
    @endforeach
  </table>

  <table class="pka">
    <thead>
      <tr>
        <th rowspan="2" style="width:40pt">No</th>
        <th rowspan="2" style="width:245pt">Uraian</th>
        <th colspan="3">Rencana</th>
      </tr>
      <tr>
        <th style="width:80pt">Auditor</th>
        <th style="width:70pt">Alokasi Waktu</th>
        <th style="width:70pt">Reff KKA</th>
      </tr>
    </thead>
    <tbody>
      @php
        $sections = [
          ['1', 'Uraian/Prosedur Audit :', $pka['prosedur']],
          ['2', 'Metode Audit :', $pka['metode']],
        ];
      @endphp
      @foreach($sections as $si => [$no, $judul, $items])
        @if($si > 0)
          <tr class="gap"><td colspan="5"></td></tr>
        @endif
        <tr class="sec"><td class="no">{{ $no }}</td><td>{{ $judul }}</td><td></td><td></td><td></td></tr>
        @foreach($items as $ii => $it)
          <tr>
            <td class="no">{{ $it['no'] }}</td>
            <td><b>{{ $it['judul'] }}</b><div class="j">{{ $it['uraian'] }}</div></td>
            {{-- Kolom Auditor & Alokasi tampak menyatu per seksi tanpa rowspan (rowspan rusak saat ganti halaman di dompdf) --}}
            @php $pos = ($ii === 0 ? ' first' : '').($ii === count($items) - 1 ? ' last' : ''); @endphp
            <td class="ctr span{{ $pos }}">@if($ii === 0){!! nl2br(e(implode("\n", $timNama))) !!}@endif</td>
            <td class="ctr span{{ $pos }}">@if($ii === 0){{ $pka['waktu'] }}@endif</td>
            <td class="ref">{{ $it['ref'] ?? '' }}</td>
          </tr>
        @endforeach
      @endforeach
    </tbody>
  </table>

  <div class="ttd">
    <div>{{ $pka['kotaTgl'] }}</div>
    <div>Disetujui oleh,</div>
    <div>{{ $pka['perusahaanSingkat'] }}</div>
    <div class="ruang"></div>
    <div class="u">{{ $cfg['ttdNama'] }}</div>
    <div>{{ $cfg['ttdJabatan'] }}</div>
  </div>
</body>
</html>
