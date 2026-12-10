{{-- Dokumen RKAT (format cetak sheet "PRINT FORMAT RKAT - PENUGASAN"). Data: RkatRekap::buat() + $cfg, $logo --}}
@use('App\Models\Spi\RkatBaris')
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>RKAT SPI {{ $labelEntitas }} {{ $tahun }}</title>
<style>
  @page { size: A4 landscape; margin: 36pt 30pt 45pt 30pt; }
  body { font-family: "Times New Roman", Times, serif; font-size: 8.5pt; line-height: 10.5pt; margin: 0; }
  .kop { text-align: center; margin-bottom: 10pt; position: relative; }
  .kop img { position: absolute; left: 0; top: 0; width: 95pt; }
  .kop b { font-size: 12pt; line-height: 15pt; }
  table.data { width: 100%; border-collapse: collapse; }
  table.data th, table.data td { border: .6pt solid #000; padding: 2.5pt 3.5pt; vertical-align: top; }
  table.data thead th { background: #d9d9d9; text-align: center; vertical-align: middle; }
  .c { text-align: center; } .r { text-align: right; }
  .ttd { width: 100%; margin-top: 16pt; page-break-inside: avoid; }
  .ttd td { width: 50%; text-align: center; vertical-align: top; }
</style>
</head>
<body>
  <div class="kop">
    @if ($logo)<img src="{{ $logo }}" alt="">@endif
    <b>RENCANA KERJA AUDIT TAHUNAN (RKAT) TAHUN {{ $tahun }}</b><br>
    SATUAN PENGAWAS INTERNAL - {{ $entitas === 'GROUP' ? 'AUDIT UNIVERSE GROUP' : mb_strtoupper($labelEntitas) }}<br>
    {{ mb_strtoupper($cfg['perusahaan']) }}
  </div>
  <table class="data">
    <thead>
      <tr>
        <th rowspan="2" style="width:3%">NO</th><th rowspan="2" style="width:9%">NAMA RISIKO</th><th rowspan="2" style="width:12%">NAMA KEGIATAN</th>
        <th rowspan="2" style="width:15%">TUJUAN KEGIATAN</th><th rowspan="2" style="width:8%">AUDITEE</th><th rowspan="2" style="width:6%">PIC</th>
        <th>SUMBER DAYA</th><th colspan="2">WAKTU PELAKSANAAN</th><th colspan="2">TARGET</th><th rowspan="2">OUTPUT KEGIATAN</th>
      </tr>
      <tr><th style="width:7%">ANGGARAN</th><th style="width:5%">DURASI (Hari Kerja)</th><th style="width:9%">WAKTU</th><th style="width:7%">SATUAN</th><th style="width:5%">JUMLAH</th></tr>
    </thead>
    <tbody>
      @foreach ($kegiatan as $k)
        @foreach ($k->baris as $i => $b)
          <tr>
            @if ($i === 0)
              @php $n = $k->baris->count(); @endphp
              <td rowspan="{{ $n }}" class="c">{{ $k->no }}</td><td rowspan="{{ $n }}">{{ $k->nama_risiko }}</td>
              <td rowspan="{{ $n }}">{{ $k->nama_kegiatan }}</td><td rowspan="{{ $n }}">{{ $k->tujuan }}</td>
            @endif
            <td>{{ $b->auditee }}@if ($b->catatan)<br><i>{{ $b->catatan }}</i>@endif</td><td>{{ $b->pic }}</td>
            <td class="{{ $b->anggaran ? 'r' : 'c' }}">{{ $b->anggaranTeks() }}</td><td class="c">{{ $b->durasi_hari }}</td>
            <td class="c">{{ $b->waktu }}</td><td class="c">{{ $b->satuan }}</td><td class="c">{{ RkatBaris::angka($b->target) }}</td>
            @if ($i === 0)<td rowspan="{{ $n }}">{{ $k->output }}</td>@endif
          </tr>
        @endforeach
      @endforeach
    </tbody>
  </table>
  <table class="ttd">
    <tr>
      <td>Disusun oleh<br>{{ $cfg['ttdJabatan'] }}<br><br><br><br><b><u>{{ $cfg['ttdNama'] }}</u></b></td>
      <td>{{ $cfg['kota'] }}, ........ Desember {{ $tahun - 1 }}<br>Disetujui oleh<br>{{ $cfg['rkatSetujuJabatan'] ?? 'Direktur' }}<br><br><br><br><b><u>{{ ($cfg['rkatSetujuNama'] ?? '') ?: '(…………………………)' }}</u></b></td>
    </tr>
  </table>
</body>
</html>
