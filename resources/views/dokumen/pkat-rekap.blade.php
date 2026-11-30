<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Rekap PKAT {{ $tahun }}</title>
<style>
  @page { size: A4 landscape; margin: 40pt 36pt 45pt 36pt; }
  body { font-family: "Times New Roman", Times, serif; font-size: 8.5pt; line-height: 10.5pt; margin: 0; }
  .kop { width: 100%; margin-bottom: 10pt; }
  .kop img { width: 110pt; }
  h1 { font-size: 12pt; line-height: 15pt; margin: 0; text-align: right; }
  .sub { text-align: right; color: #444; }
  table.data { width: 100%; border-collapse: collapse; }
  table.data th, table.data td { border: .6pt solid #000; padding: 3pt 4pt; vertical-align: top; }
  table.data thead th { background: #d9d9d9; text-align: center; vertical-align: middle; }
  table.data tr.tw td { background: #f2f2f2; font-weight: bold; }
  td.c { text-align: center; }
</style>
</head>
<body>
  <div class="kop">
    <div style="float:left">@if($logo)<img src="{{ $logo }}" alt="">@endif</div>
    <h1>PROGRAM KERJA AUDIT TAHUNAN (PKAT) {{ $tahun }}</h1>
    <div class="sub">Satuan Pengawas Internal {{ $cfg['perusahaan'] }} · dicetak {{ $dicetak }}</div>
    <div style="clear:both"></div>
  </div>
  <table class="data">
    <thead>
      <tr>
        <th style="width:20pt">No</th><th style="width:70pt">Kode</th><th style="width:68pt">Kategori</th>
        <th style="width:200pt">Penugasan</th><th style="width:92pt">Auditee</th><th style="width:78pt">Rencana</th>
        <th style="width:86pt">Tim</th><th style="width:84pt">No. Surat Tugas</th><th style="width:52pt">Tahapan</th>
      </tr>
    </thead>
    <tbody>
      @php $n = 0; @endphp
      @foreach($rows->groupBy('triwulan')->sortKeys() as $tw => $list)
        <tr class="tw"><td colspan="9">Triwulan {{ $tw }} ({{ $list->count() }} penugasan)</td></tr>
        @foreach($list as $p)
          <tr>
            <td class="c">{{ ++$n }}</td>
            <td>{{ $p->kode }}<br><i>{{ $p->sumber }}</i></td>
            <td>{{ $kategori[$p->kategori] ?? $p->kategori }}</td>
            <td>{{ $p->judul }}</td>
            <td>{{ $p->unit?->name ?? $p->unit_code }}</td>
            <td>{{ \App\Services\Spi\Fmt::tglPanjang($p->mulai) }}<br>s.d. {{ \App\Services\Spi\Fmt::tglPanjang($p->selesai) }}</td>
            <td>{!! nl2br(e($p->timLengkap()->pluck('nama')->implode("\n"))) !!}</td>
            <td>{{ $p->st_no }}</td>
            <td class="c">{{ $tahap[$p->tahap] ?? $p->tahap }}</td>
          </tr>
        @endforeach
      @endforeach
    </tbody>
  </table>
</body>
</html>
