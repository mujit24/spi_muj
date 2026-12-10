<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Laporan Bulanan RKAT SPI {{ $labelEntitas }} {{ $periode }}</title>
<style>
  @page { size: A4 landscape; margin: 36pt 36pt 45pt 36pt; }
  body { font-family: "Times New Roman", Times, serif; font-size: 9pt; line-height: 11.5pt; margin: 0; }
  .lap-kop { text-align: center; border-bottom: 1.2pt solid #000; padding-bottom: 6pt; margin-bottom: 8pt; position: relative; }
  .lap-logo { position: absolute; left: 0; top: 0; width: 95pt; }
  .lap-judul { font-size: 12.5pt; line-height: 15pt; font-weight: bold; }
  .lap-sub { color: #333; margin-top: 2pt; }
  h2 { font-size: 10.5pt; margin: 10pt 0 4pt; }
  .lap-p { text-align: justify; margin: 0 0 4pt; }
  .lap-t { width: 100%; border-collapse: collapse; }
  .lap-t th, .lap-t td { border: .6pt solid #000; padding: 2.5pt 3.5pt; vertical-align: top; }
  .lap-t thead th { background: #d9d9d9; text-align: center; vertical-align: middle; }
  .lap-t tr.lap-tot td { background: #f2f2f2; font-weight: bold; }
  .c { text-align: center; } .r { text-align: right; }
  .lap-k { color: #555; font-size: 8pt; }
  .lap-merah { color: #b00020; }
  .lap-ol { margin: 0 0 4pt 16pt; padding: 0; }
  .lap-ttd { width: 100%; margin-top: 14pt; page-break-inside: avoid; }
  .lap-ttd td { width: 50%; text-align: center; vertical-align: top; }
</style>
</head>
<body>
@include('dokumen._rkat_laporan_isi')
</body>
</html>
