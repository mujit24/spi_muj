<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Surat Tugas {{ $st['no'] }}</title>
<style>
  @page { size: A4 portrait; margin: 38pt 85pt 60pt 85pt; }
  body { font-family: "Times New Roman", Times, serif; font-size: 12pt; line-height: 16.5pt; color: #000; margin: 0; }
  .logo { margin-left: -35pt; height: 29pt; }
  .logo img { width: 150pt; }
  .judul { margin-top: 58pt; text-align: center; font-weight: bold; text-decoration: underline; }
  .nomor { text-align: center; margin-bottom: 16pt; }
  .just { text-align: justify; margin: 0; }
  table.tim { width: 100%; border-collapse: collapse; margin: 6pt 0 16.5pt; line-height: 15pt; }
  table.tim th, table.tim td { border: .8pt solid #000; padding: 2pt 4pt 3pt; vertical-align: top; }
  table.tim th { text-align: center; font-weight: bold; }
  table.tim td.c { text-align: center; }
  table.tim td.j { text-align: justify; }
  .ttd { margin-left: 245pt; margin-top: 33pt; }
  .ttd .ruang { height: 62pt; }
  .u { text-decoration: underline; }
</style>
</head>
<body>
  <div class="logo">@if($logo)<img src="{{ $logo }}" alt="">@endif</div>

  <div class="judul">SURAT TUGAS</div>
  <div class="nomor">Nomor: {{ $st['no'] }}</div>

  <p class="just">{{ $st['pembuka'] }}</p>

  <table class="tim">
    <thead>
      <tr><th style="width:45pt">No.</th><th style="width:95pt">NIK</th><th style="width:125pt">Nama</th><th>Jabatan</th></tr>
    </thead>
    <tbody>
      @foreach($tim as $i => $t)
        <tr>
          <td class="c">{{ $i + 1 }}.</td>
          <td>{{ $t['nik'] }}</td>
          <td>{{ $t['nama'] }}</td>
          <td class="j">{{ $t['jabatan'] }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>

  <p class="just">{{ $st['maksud'] }}</p>
  <p class="just">Penugasan ini dilaksanakan selama <b>{{ $st['hari'] }} hari kerja</b> mulai tanggal <b>{{ $st['mulai'] }}</b> s.d. <b>{{ $st['selesai'] }}</b>.</p>
  <p class="just" style="margin-top:16.5pt">Demikian surat tugas ini dibuat untuk dilaksanakan dengan penuh tanggung jawab.</p>

  <div class="ttd">
    <div>{{ $st['tglTeks'] }}</div>
    <div>{{ $cfg['perusahaan'] }},</div>
    <div class="ruang"></div>
    <div class="u">{{ $cfg['ttdNama'] }}</div>
    <div>{{ $cfg['ttdJabatan'] }}</div>
  </div>
</body>
</html>
