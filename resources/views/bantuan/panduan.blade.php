{{--
    Panduan penggunaan Portal SPI (PDF, dompdf) — BantuanController::panduan.
    Variabel: $untuk ('spi' | 'auditee'), $judul, $logo (data URI), $perusahaan, $tanggal, $status (config spi.status_tl)
    Catatan: password standar sengaja TIDAK dicantumkan (panduan auditee dapat diunduh tanpa masuk).
--}}
@php
    $spi = $untuk === 'spi';
    $bab = 0;
    $alur = [
        ['User unit', 'mengisi tanggapan, rencana aksi, realisasi & bukti → "Simpan & ajukan"'],
        ['Admin unit', 'memeriksa → setujui (teruskan ke SPI) atau kembalikan ke User'],
        ['SPI', 'memverifikasi → Sesuai / Belum Sesuai / Tidak Dapat Ditindaklanjuti'],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Panduan Portal SPI — {{ $judul }}</title>
<style>
  @page { size: A4 portrait; margin: 48pt 46pt 50pt 46pt; }
  body { font-family: "DejaVu Sans", sans-serif; font-size: 9pt; line-height: 13.5pt; color: #1f1b13; margin: 0; }
  h1 { font-size: 22pt; line-height: 27pt; margin: 0 0 6pt; }
  h2 { font-size: 13pt; line-height: 17pt; margin: 0 0 8pt; padding-bottom: 4pt; border-bottom: 1.5pt solid #e0a800; page-break-after: avoid; }
  h3 { font-size: 10pt; margin: 12pt 0 4pt; page-break-after: avoid; }
  p { margin: 0 0 6pt; text-align: justify; }
  ol, ul { margin: 0 0 6pt; padding-left: 16pt; }
  li { margin-bottom: 3pt; }
  .bab { page-break-before: always; }
  .muted { color: #5c5546; }
  .ui { font-weight: bold; color: #1f1b13; background: #fdf1c7; padding: 0 2pt; }
  table.t { width: 100%; border-collapse: collapse; margin: 2pt 0 8pt; }
  table.t th, table.t td { border: .6pt solid #c9c2b0; padding: 4pt 5pt; vertical-align: top; text-align: left; }
  table.t th { background: #f3eee2; font-size: 8.5pt; }
  .kotak { border: .8pt solid #e0a800; background: #fffaf0; padding: 6pt 8pt; margin: 4pt 0 8pt; }
  .kotak.info { border-color: #9ab7a8; background: #f2f8f4; }
  .kotak b.j { display: block; margin-bottom: 2pt; }
  .dot { display: inline-block; width: 7pt; height: 7pt; border-radius: 4pt; margin-right: 3pt; }
  table.alur { width: 100%; border-collapse: separate; border-spacing: 0; margin: 4pt 0 10pt; }
  table.alur td.k { width: 29%; border: 1pt solid #b8a25a; background: #fffaf0; padding: 6pt; vertical-align: top; font-size: 8.5pt; line-height: 11.5pt; }
  table.alur td.k b { display: block; font-size: 9.5pt; margin-bottom: 2pt; }
  table.alur td.p { width: 6.5%; text-align: center; font-size: 15pt; color: #b8a25a; vertical-align: middle; }
  .sampul { text-align: center; padding-top: 120pt; }
  .sampul img { width: 150pt; margin-bottom: 40pt; }
  .sampul .garis { width: 60pt; height: 3pt; background: #e0a800; margin: 14pt auto; }
  .daftar td { padding: 3pt 0; border-bottom: .5pt dotted #c9c2b0; }
</style>
</head>
<body>

{{-- ============ SAMPUL ============ --}}
<div class="sampul">
    @if ($logo)<img src="{{ $logo }}" alt="Logo">@endif
    <div class="muted" style="font-size:10pt; letter-spacing:1pt;">SATUAN PENGAWAS INTERNAL</div>
    <h1 style="margin-top:8pt;">Panduan Penggunaan<br>Portal SPI</h1>
    <div style="font-size:13pt; margin-top:4pt;">untuk {{ $spi ? 'Admin SPI' : 'Auditee (User & Admin Divisi / Anak Perusahaan)' }}</div>
    <div class="garis"></div>
    <div class="muted">{{ $perusahaan }}</div>
    <div class="muted" style="margin-top:4pt;">Versi {{ $tanggal }}</div>
</div>

{{-- ============ DAFTAR ISI ============ --}}
<div class="bab">
    <h2>Daftar isi</h2>
    <table class="daftar" style="width:100%; border-collapse:collapse;">
        @foreach ($spi
            ? ['Tentang Portal SPI & peran pengguna', 'Masuk, password & keamanan akun', 'Tampilan umum & Dashboard Overview', 'Pengguna: verifikasi pendaftaran & kelola akun', 'Monitoring Tindak Lanjut (TLHP)', 'Matriks per Unit', 'RKAT MUJ Group', 'Input Penugasan & dokumen pengawasan', 'Laporan hasil pengawasan', 'Register Nomor', 'Agenda Kerja', 'Pengaturan & Tim', 'Bantuan & FAQ']
            : ['Tentang Portal SPI', 'Mendaftar akun', 'Masuk, password & keluar', 'Dashboard unit', 'Alur & status tindak lanjut', 'Mengisi tindak lanjut (User)', 'Approval tindak lanjut (Admin)', 'Menindaklanjuti catatan & melihat riwayat', 'Ajukan Konsultasi', 'Bantuan & FAQ'] as $i => $j)
            <tr><td style="width:22pt;"><b>{{ $i + 1 }}.</b></td><td>{{ $j }}</td></tr>
        @endforeach
    </table>
    <div class="kotak info" style="margin-top:14pt;">
        <b class="j">Cara membaca panduan ini</b>
        Teks yang <span class="ui">disorot</span> adalah nama menu, tombol, atau kolom persis seperti yang tampil di aplikasi.
        Pertanyaan singkat juga tersedia di menu <span class="ui">Bantuan &amp; FAQ</span> di dalam aplikasi.
    </div>
</div>

@if (! $spi)
{{-- =====================================================================
     PANDUAN AUDITEE
     ===================================================================== --}}
<div class="bab">
    <h2>{{ ++$bab }}. Tentang Portal SPI</h2>
    <p>Portal SPI adalah aplikasi Satuan Pengawas Internal untuk memantau tindak lanjut hasil pengawasan (audit, reviu, evaluasi). Melalui portal ini, divisi MUJ Holding dan anak perusahaan menanggapi rekomendasi SPI, melaporkan realisasinya beserta bukti, dan memantau statusnya sampai dinyatakan selesai.</p>

    <h3>Dua peran di setiap unit</h3>
    <table class="t">
        <tr><th style="width:18%;">Peran</th><th>Tugas</th></tr>
        <tr><td><b>User</b></td><td>Mengisi dan memperbarui tindak lanjut: tanggapan, rencana aksi, waktu pelaksanaan, realisasi, dan bukti. Lalu mengajukannya ke Admin unit.</td></tr>
        <tr><td><b>Admin</b></td><td>Memeriksa isian User. Menyetujui agar diteruskan ke SPI, atau mengembalikan ke User dengan catatan.</td></tr>
    </table>
    <p>Setiap divisi di MUJ Holding dan setiap anak perusahaan hanya boleh memiliki <b>1 User dan 1 Admin</b>.</p>

    <h3>Data yang dapat Anda lihat</h3>
    <ul>
        <li><b>Divisi MUJ Holding</b>: hanya tindak lanjut divisi Anda sendiri.</li>
        <li><b>Anak perusahaan</b>: seluruh tindak lanjut anak perusahaan Anda (semua divisi/bagiannya).</li>
    </ul>

    <h3>Menu</h3>
    <table class="t">
        <tr><th style="width:28%;">Menu</th><th>Kegunaan</th></tr>
        <tr><td><span class="ui">Dashboard</span></td><td>Ringkasan tindak lanjut unit dan daftar pekerjaan Anda.</td></tr>
        <tr><td><span class="ui">Tindak Lanjut</span></td><td>Daftar seluruh rekomendasi; tempat mengisi dan menyetujui tindak lanjut. Angka merah = jumlah yang perlu Anda kerjakan.</td></tr>
        <tr><td><span class="ui">Ajukan Konsultasi</span></td><td>Mengajukan permintaan konsultasi kepada SPI.</td></tr>
        <tr><td><span class="ui">Bantuan &amp; FAQ</span></td><td>Pertanyaan yang sering diajukan dan unduhan panduan ini.</td></tr>
    </table>
</div>

<div class="bab">
    <h2>{{ ++$bab }}. Mendaftar akun</h2>
    <p>Akun dibuat sendiri melalui formulir pendaftaran, lalu diverifikasi oleh SPI sebelum dapat dipakai.</p>
    <ol>
        <li>Buka halaman masuk Portal SPI, lalu klik <span class="ui">Daftar di sini</span>.</li>
        <li>Pilih <span class="ui">Entitas</span>: MUJ Holding atau anak perusahaan Anda.</li>
        <li>Jika memilih MUJ Holding, pilih <b>divisi</b> Anda. Jika memilih anak perusahaan, ketik <b>bagian/divisi</b> Anda.</li>
        <li>Pilih <span class="ui">Peran</span>: <b>User</b> (pengisi) atau <b>Admin</b> (approval). Peran yang berwarna abu-abu sudah dipakai orang lain di unit Anda.</li>
        <li>Isi <span class="ui">Nama lengkap</span>, <span class="ui">NIK</span>, dan <span class="ui">Email</span>. Email inilah yang dipakai untuk masuk.</li>
        <li>Isi <span class="ui">Password</span> dan <span class="ui">Ulangi password</span> dengan isi yang sama.</li>
        <li>Klik <span class="ui">Kirim pendaftaran</span>. Anda kembali ke halaman masuk dengan pesan bahwa pendaftaran terkirim.</li>
        <li>Tunggu verifikasi dari SPI. Setelah disetujui, Anda dapat masuk.</li>
    </ol>

    <h3>Aturan password</h3>
    <table class="t">
        <tr><th style="width:35%;">Syarat</th><th>Keterangan</th></tr>
        <tr><td>Panjang</td><td>5 sampai 8 karakter</td></tr>
        <tr><td>Wajib memuat</td><td>huruf besar (A–Z), angka (0–9), dan simbol (mis. ! @ # $ %)</td></tr>
        <tr><td>Contoh yang benar</td><td><b>Spi#26</b>, <b>Keu@2026</b></td></tr>
    </table>
    <div class="kotak">
        <b class="j">Jika pendaftaran ditolak</b>
        Alasan penolakan akan tampil saat Anda mencoba masuk. Hubungi SPI untuk tindak lanjutnya. Email yang sama tidak dapat dipakai mendaftar ulang sebelum akun lama dihapus SPI.
    </div>
</div>

<div class="bab">
    <h2>{{ ++$bab }}. Masuk, password &amp; keluar</h2>
    <h3>Masuk</h3>
    <ol>
        <li>Buka halaman masuk Portal SPI.</li>
        <li>Isi <span class="ui">Email</span> dan <span class="ui">Password</span>, lalu klik <span class="ui">Masuk</span>.</li>
    </ol>
    <table class="t">
        <tr><th style="width:42%;">Pesan yang muncul</th><th>Artinya</th></tr>
        <tr><td>Akun Anda belum diverifikasi SPI</td><td>Pendaftaran masih menunggu persetujuan SPI.</td></tr>
        <tr><td>Pendaftaran akun Anda ditolak SPI: …</td><td>Pendaftaran ditolak; alasannya tertera. Hubungi SPI.</td></tr>
        <tr><td>Email atau password salah</td><td>Periksa kembali email dan password (huruf besar/kecil berpengaruh pada password).</td></tr>
        <tr><td>Terlalu banyak percobaan</td><td>Login dikunci sementara setelah 5 kali salah. Tunggu sesuai waktu yang tertera.</td></tr>
    </table>

    <h3>Password standar &amp; membuat password baru</h3>
    <p>Jika Anda lupa password, minta SPI me-reset password Anda ke <b>password standar</b>. SPI akan menyampaikan password standar tersebut kepada Anda. Saat masuk dengan password standar, aplikasi langsung menampilkan halaman <span class="ui">Buat password baru</span>:</p>
    <ol>
        <li>Isi <span class="ui">Password baru</span> dan <span class="ui">Ulangi password baru</span> sesuai aturan password.</li>
        <li>Klik <span class="ui">Simpan password</span>. Anda kemudian diarahkan ke Dashboard.</li>
    </ol>
    <p>Halaman lain tidak dapat dibuka sebelum password baru dibuat. Password baru tidak boleh sama dengan password standar.</p>

    <h3>Mengganti password sendiri</h3>
    <p>Klik <span class="ui">Password</span> di pojok kanan atas (di bawah nama Anda), isi password lama, lalu password baru dua kali, dan klik <span class="ui">Simpan password</span>.</p>
    <div class="kotak info">
        <b class="j">Keamanan</b>
        Password disimpan terenkripsi. SPI tidak dapat melihat password Anda. Jangan berbagi password dengan orang lain, termasuk rekan satu unit.
    </div>

    <h3>Keluar</h3>
    <p>Klik <span class="ui">Keluar</span> di pojok kanan atas, terutama bila memakai komputer bersama.</p>
</div>

<div class="bab">
    <h2>{{ ++$bab }}. Dashboard unit</h2>
    <p>Setelah masuk, Anda melihat Dashboard berjudul <b>Tindak Lanjut [nama unit]</b>. Bagian-bagiannya:</p>
    <table class="t">
        <tr><th style="width:32%;">Bagian</th><th>Isi</th></tr>
        <tr><td>Penyelesaian TL</td><td>Persentase rekomendasi berstatus Sesuai.</td></tr>
        <tr><td>Total rekomendasi</td><td>Seluruh rekomendasi unit Anda.</td></tr>
        <tr><td>Perlu diisi / dilengkapi <span class="muted">(User)</span></td><td>Rekomendasi berstatus Belum Ditindaklanjuti atau Belum Sesuai.</td></tr>
        <tr><td>Menunggu approval Anda <span class="muted">(Admin)</span></td><td>Isian User yang menunggu persetujuan Anda.</td></tr>
        <tr><td>Menunggu verifikasi SPI</td><td>Tindak lanjut yang sedang diperiksa SPI.</td></tr>
        <tr><td>Lewat jatuh tempo</td><td>Rekomendasi yang waktu pelaksanaannya sudah lewat tetapi belum Sesuai.</td></tr>
        <tr><td>Status tindak lanjut</td><td>Jumlah rekomendasi per status.</td></tr>
        <tr><td>Per pemeriksaan</td><td>Kemajuan penyelesaian untuk setiap laporan/pemeriksaan.</td></tr>
    </table>
    <p>Klik salah satu kartu angka untuk membuka daftar rekomendasi yang sesuai. Tombol <span class="ui">Unduh Excel</span> mengunduh seluruh tindak lanjut yang dapat Anda lihat, dan <span class="ui">Buka tindak lanjut</span> membuka daftar lengkapnya.</p>
</div>

<div class="bab">
    <h2>{{ ++$bab }}. Alur &amp; status tindak lanjut</h2>
    @include('bantuan._panduan_alur')
    <p>Jika unit Anda belum memiliki Admin aktif, isian User yang diajukan langsung diteruskan ke SPI. Isian yang diajukan oleh Admin juga langsung diteruskan ke SPI.</p>
    @include('bantuan._panduan_status')
</div>

<div class="bab">
    <h2>{{ ++$bab }}. Mengisi tindak lanjut (User)</h2>
    <ol>
        <li>Buka menu <span class="ui">Tindak Lanjut</span>, atau klik rekomendasi pada daftar <b>Perlu diisi / dilengkapi</b> di Dashboard.</li>
        <li>Baca bagian <b>Temuan &amp; Rekomendasi SPI</b>: kondisi, risiko, dan rekomendasi.</li>
        <li>Isi kolom pada kotak <span class="ui">Isi tindak lanjut auditee</span> (lihat tabel di bawah).</li>
        <li>Klik <span class="ui">Simpan</span> untuk menyimpan sebagai draf, atau <span class="ui">Simpan &amp; ajukan ke Admin</span> bila realisasi dan bukti sudah lengkap. (Bila unit belum memiliki Admin, tombolnya bernama <span class="ui">Simpan &amp; ajukan verifikasi</span>.)</li>
        <li>Konfirmasi pengajuan. Status berubah menjadi <b>Menunggu Approval Admin</b> (atau Menunggu Verifikasi).</li>
    </ol>
    <table class="t">
        <tr><th style="width:24%;">Kolom</th><th style="width:20%;">Wajib</th><th>Contoh / keterangan</th></tr>
        <tr><td>Tanggapan Auditee</td><td>Saat simpan &amp; ajukan</td><td>Setuju dengan rekomendasi SPI dan akan menindaklanjuti.</td></tr>
        <tr><td>Rencana Aksi</td><td>Saat simpan &amp; ajukan</td><td>Langkah yang akan dilakukan, mis. menyusun SOP rekonsiliasi kas mingguan.</td></tr>
        <tr><td>Waktu Pelaksanaan</td><td>Saat simpan &amp; ajukan</td><td>Target selesai: Oktober 2026, November–Desember 2026, atau TW 4 2026.</td></tr>
        <tr><td>Realisasi Auditee</td><td>Saat mengajukan</td><td>Uraian apa yang sudah dilaksanakan.</td></tr>
        <tr><td>Bukti / Link Realisasi</td><td>Saat mengajukan</td><td>Link dokumen pendukung (mis. folder Google Drive berisi SK, notulen, berita acara). Pastikan link dapat dibuka SPI.</td></tr>
        <tr><td>Waktu Realisasi</td><td>Saat mengajukan</td><td>Tanggal realisasi; tidak boleh tanggal yang akan datang.</td></tr>
    </table>
    <div class="kotak">
        <b class="j">Masih bisa diubah</b>
        Selama status belum <b>Sesuai</b> atau <b>Tidak Dapat Ditindaklanjuti</b>, isian dapat diperbarui. Setelah mengubah, ajukan kembali agar diperiksa ulang.
    </div>
</div>

<div class="bab">
    <h2>{{ ++$bab }}. Approval tindak lanjut (Admin)</h2>
    <ol>
        <li>Di Dashboard, buka daftar <b>Menunggu approval Anda</b>, atau menu <span class="ui">Tindak Lanjut</span> (angka merah = jumlah yang menunggu).</li>
        <li>Buka rekomendasi berstatus <b>Menunggu Approval Admin</b>.</li>
        <li>Periksa bagian <b>Tindak Lanjut Auditee</b>: tanggapan, rencana aksi, realisasi, dan buka link buktinya.</li>
        <li>Pada kotak <span class="ui">Approval Admin</span>, pilih:
            <ul>
                <li><span class="ui">Setujui &amp; teruskan ke SPI</span> bila sudah benar dan lengkap. Status menjadi Menunggu Verifikasi.</li>
                <li><span class="ui">Kembalikan ke User</span> bila perlu diperbaiki. Isi <b>Catatan untuk User</b> terlebih dahulu (wajib).</li>
            </ul>
        </li>
    </ol>
    <p>Admin juga dapat mengisi tindak lanjut sendiri pada rekomendasi yang belum diajukan. Isian Admin langsung diteruskan ke SPI.</p>
</div>

<div class="bab">
    <h2>{{ ++$bab }}. Menindaklanjuti catatan &amp; melihat riwayat</h2>
    <p>Rekomendasi dapat kembali kepada User karena:</p>
    <ul>
        <li><b>Dikembalikan Admin</b>: baca catatan Admin, lengkapi, lalu ajukan lagi.</li>
        <li><b>Belum Sesuai</b> menurut SPI: baca <b>Catatan SPI</b>, lengkapi realisasi/bukti, lalu ajukan lagi.</li>
    </ul>
    <p>Bagian <b>Riwayat</b> di bawah halaman rekomendasi mencatat setiap langkah (pengajuan, approval, pengembalian, verifikasi) beserta tanggal, pelaku, dan catatannya. Gunakan riwayat ini untuk mengetahui posisi terakhir tindak lanjut Anda.</p>
</div>

<div class="bab">
    <h2>{{ ++$bab }}. Ajukan Konsultasi</h2>
    <ol>
        <li>Buka menu <span class="ui">Ajukan Konsultasi</span>, lalu klik <span class="ui">Ajukan konsultasi</span>.</li>
        <li>Isi judul, bentuk konsultasi, target tanggal, topik/uraian kebutuhan, dan link dokumen pendukung (opsional).</li>
        <li>Kirim. Permintaan masuk ke daftar penugasan SPI sebagai Konsultasi (Non-PKAT).</li>
    </ol>
    <p>Riwayat permintaan konsultasi unit Anda tampil di halaman <span class="ui">Konsultasi ke SPI</span>.</p>

    <h2 style="margin-top:18pt;">{{ ++$bab }}. Bantuan &amp; FAQ</h2>
    <p>Menu <span class="ui">Bantuan &amp; FAQ</span> berisi jawaban atas pertanyaan yang sering diajukan, dilengkapi kolom pencarian, serta tombol untuk mengunduh panduan ini. Untuk kendala yang belum terjawab, hubungi tim Satuan Pengawas Internal.</p>
</div>

@else
{{-- =====================================================================
     PANDUAN ADMIN SPI
     ===================================================================== --}}
<div class="bab">
    <h2>{{ ++$bab }}. Tentang Portal SPI &amp; peran pengguna</h2>
    <p>Portal SPI mendukung seluruh siklus kerja Satuan Pengawas Internal: perencanaan (RKAT &amp; PKAT), penugasan dan dokumennya (Surat Tugas, PKA, KKP), laporan hasil pengawasan, register nomor surat, agenda kerja tim, hingga monitoring tindak lanjut oleh divisi MUJ Holding dan anak perusahaan.</p>
    <table class="t">
        <tr><th style="width:24%;">Peran</th><th>Hak akses</th></tr>
        <tr><td><b>Auditor SPI</b></td><td>Mengelola seluruh data: perencanaan, penugasan, laporan, temuan, verifikasi tindak lanjut, pengaturan, dan pengguna.</td></tr>
        <tr><td><b>Pimpinan</b></td><td>Direksi / Komite Audit. Hanya melihat (dashboard, RKAT, laporan, monitoring TL, matriks, register nomor).</td></tr>
        <tr><td><b>Auditee – User</b></td><td>PIC unit yang mengisi tindak lanjut unitnya.</td></tr>
        <tr><td><b>Auditee – Admin</b></td><td>Menyetujui isian User sebelum diteruskan ke SPI.</td></tr>
    </table>
    <p>Setiap divisi MUJ Holding dan setiap anak perusahaan maksimal memiliki 1 User dan 1 Admin. Auditee divisi Holding hanya melihat data divisinya; auditee anak perusahaan melihat seluruh data anak perusahaannya.</p>

    <h3>Menu SPI</h3>
    <table class="t">
        <tr><th style="width:30%;">Menu</th><th>Kegunaan</th></tr>
        <tr><td><span class="ui">Dashboard Overview</span></td><td>Ringkasan penugasan triwulan berjalan dan penyelesaian tindak lanjut.</td></tr>
        <tr><td><span class="ui">Agenda Kerja</span></td><td>To-do list tim SPI, sub-tugas, pengingat tenggat.</td></tr>
        <tr><td><span class="ui">RKAT MUJ Group</span></td><td>Rencana, realisasi, laporan bulanan RKAT, serta PKAT &amp; laporan.</td></tr>
        <tr><td><span class="ui">Input Penugasan</span></td><td>Membuat penugasan beserta Surat Tugas dan PKA.</td></tr>
        <tr><td><span class="ui">Laporan</span></td><td>Laporan hasil pengawasan (LHA, LHR, LHE, dll.).</td></tr>
        <tr><td><span class="ui">Monitoring TL</span></td><td>Temuan, rekomendasi, dan verifikasi tindak lanjut.</td></tr>
        <tr><td><span class="ui">Matriks per Unit</span></td><td>Rekap tindak lanjut per divisi/anak perusahaan.</td></tr>
        <tr><td><span class="ui">Register Nomor</span></td><td>Urutan nomor surat SPI.</td></tr>
        <tr><td><span class="ui">Pengaturan &amp; Tim</span></td><td>Kop, penandatangan, penomoran, data tim.</td></tr>
        <tr><td><span class="ui">Pengguna</span></td><td>Verifikasi pendaftaran dan kelola akun.</td></tr>
        <tr><td><span class="ui">Bantuan &amp; FAQ</span></td><td>FAQ dan unduhan panduan.</td></tr>
    </table>
</div>

<div class="bab">
    <h2>{{ ++$bab }}. Masuk, password &amp; keamanan akun</h2>
    <ul>
        <li>Masuk dengan <b>email</b> dan password. Username dan NIK tidak dipakai untuk masuk.</li>
        <li>Aturan password: 5–8 karakter, wajib huruf besar, angka, dan simbol (mis. <b>Spi#26</b>).</li>
        <li>Ganti password lewat link <span class="ui">Password</span> di pojok kanan atas.</li>
        <li>Login dikunci sementara setelah 5 kali salah password.</li>
        <li>Akun yang memakai <b>password standar</b> (akun baru atau di-reset) wajib membuat password baru saat masuk; halaman lain tidak dapat dibuka sebelumnya.</li>
    </ul>
    <div class="kotak">
        <b class="j">Password standar</b>
        Nilai password standar diatur oleh pengelola aplikasi (variabel <b>SPI_PASSWORD_STANDAR</b> pada server). Sampaikan kepada pengguna hanya secara langsung/pribadi, bukan melalui grup.
    </div>

    <h2 style="margin-top:18pt;">{{ ++$bab }}. Tampilan umum &amp; Dashboard Overview</h2>
    <ul>
        <li><b>Sidebar kiri</b>: menu, serta indikator <b>Penyelesaian TL</b> (persentase rekomendasi Sesuai). Tombol di samping judul menyembunyikan/menampilkan sidebar.</li>
        <li><b>Header</b>: pintasan menu, kotak <span class="ui">Cari temuan, kode…</span> untuk mencari rekomendasi, nama akun, link <span class="ui">Password</span>, dan <span class="ui">Keluar</span>.</li>
        <li><b>Angka merah</b> pada menu: Agenda Kerja = tugas mendekati/lewat tenggat; Pengguna = pendaftaran menunggu verifikasi.</li>
        <li><b>Dashboard Overview</b>: penugasan triwulan berjalan dan ringkasan penyelesaian tindak lanjut seluruh unit.</li>
    </ul>
</div>

<div class="bab">
    <h2>{{ ++$bab }}. Pengguna: verifikasi pendaftaran &amp; kelola akun</h2>
    <h3>Memverifikasi pendaftaran auditee</h3>
    <ol>
        <li>Buka menu <span class="ui">Pengguna</span>. Pendaftaran baru tampil di kotak <b>Menunggu verifikasi SPI</b>.</li>
        <li>Periksa nama, peran (User/Admin), entitas dan bagian, NIK, email, dan tanggal daftar.</li>
        <li>Klik <span class="ui">Setujui</span> untuk mengaktifkan akun, atau tulis alasan pada kolom <b>Alasan bila ditolak</b> lalu klik <span class="ui">Tolak</span>.</li>
    </ol>
    <p>Pendaftaran tidak dapat disetujui bila peran yang sama di unit tersebut sudah dipakai akun aktif. Ubah atau hapus akun lama terlebih dahulu.</p>

    <h3>Daftar akun</h3>
    <table class="t">
        <tr><th style="width:26%;">Kolom</th><th>Isi</th></tr>
        <tr><td>Nama</td><td>Nama dan NIK.</td></tr>
        <tr><td>Email (login)</td><td>Identitas untuk masuk.</td></tr>
        <tr><td>Password (hash)</td><td>Hasil enkripsi password (mis. $2y$12$…). Password asli tidak dapat dilihat siapa pun. Label <b>Password standar</b> = pengguna belum membuat password sendiri.</td></tr>
        <tr><td>Peran &amp; Unit</td><td>Peran aplikasi, unit, dan peran di unit (User/Admin). Label <b>Ditolak</b> untuk pendaftaran yang ditolak.</td></tr>
    </table>

    <h3>Menambah akun</h3>
    <ol>
        <li>Klik <span class="ui">Tambah akun</span>.</li>
        <li>Isi nama, email, dan peran. Untuk Auditee, isi juga unit, peran di unit, bagian, NIK, dan status akun.</li>
        <li>Klik <span class="ui">Buat akun</span>. Akun memakai password standar; sampaikan email dan password standar kepada pengguna.</li>
    </ol>

    <h3>Reset password &amp; mengubah akun</h3>
    <ol>
        <li>Klik ikon pensil pada akun.</li>
        <li>Ubah data bila perlu. Untuk reset, centang <span class="ui">Reset ke password standar</span>.</li>
        <li>Klik <span class="ui">Simpan</span>. Pengguna masuk dengan password standar lalu wajib membuat password baru.</li>
    </ol>
    <p>SPI tidak dapat mengetik password untuk pengguna. Hapus akun dengan ikon tempat sampah (akun yang sedang Anda pakai tidak dapat dihapus).</p>
</div>

<div class="bab">
    <h2>{{ ++$bab }}. Monitoring Tindak Lanjut (TLHP)</h2>
    <p>Menu <span class="ui">Monitoring TL</span> menampilkan seluruh rekomendasi dengan filter unit, status, dan kata kunci.</p>

    <h3>Menambah temuan &amp; rekomendasi</h3>
    <ul>
        <li><b>Satu per satu</b>: klik <span class="ui">Tambah temuan</span>, isi unit, pemeriksaan, kondisi, risiko, rekomendasi, level risiko, serta waktu pelaksanaan dan target selesai. Rekomendasi langsung muncul di menu Tindak Lanjut auditee.</li>
        <li><b>Impor Excel</b>: unggah file berformat Tindak Lanjut SPI, pilih <b>Unit / divisi</b> dan (opsional) <b>Laporan sumber</b>. Impor ulang file yang sama tidak menghasilkan data ganda.</li>
    </ul>

    <h3>Alur tindak lanjut</h3>
    @include('bantuan._panduan_alur')

    <h3>Memverifikasi tindak lanjut</h3>
    <ol>
        <li>Filter status <b>Menunggu Verifikasi</b>, lalu buka rekomendasinya.</li>
        <li>Periksa realisasi, waktu realisasi, dan link bukti auditee.</li>
        <li>Isi <span class="ui">Catatan SPI</span> (wajib bila Belum Sesuai), lalu pilih <span class="ui">Sesuai</span>, <span class="ui">Belum Sesuai</span>, atau <span class="ui">Tidak Dapat Ditindaklanjuti</span>.</li>
    </ol>
    <p>Rekomendasi berstatus <b>Menunggu Approval Admin</b> belum dapat diverifikasi sampai disetujui Admin unit. Setiap langkah tercatat pada bagian <b>Riwayat</b>.</p>

    @include('bantuan._panduan_status')

    <h3>Unduh data</h3>
    <p>Tombol <span class="ui">Unduh Excel / GSheet</span> mengunduh data sesuai filter unit, dalam format Tindak Lanjut SPI yang juga dapat dibuka di Google Sheets.</p>
</div>

<div class="bab">
    <h2>{{ ++$bab }}. Matriks per Unit</h2>
    <p>Rekap jumlah rekomendasi per status untuk setiap divisi dan anak perusahaan, siap dipakai sebagai bahan laporan kepada Direksi / Komite Audit.</p>

    <h2 style="margin-top:18pt;">{{ ++$bab }}. RKAT MUJ Group</h2>
    <p>Empat tab dengan filter bersama (tahun, entitas, bulan):</p>
    <table class="t">
        <tr><th style="width:24%;">Tab</th><th>Isi &amp; cara pakai</th></tr>
        <tr><td><span class="ui">Rencana RKAT</span></td><td>Daftar kegiatan dengan rencana per entitas (MUJ Holding, MUJI, ENM): auditee/PIC, anggaran, waktu, target, dan output. Klik <span class="ui">Tambah kegiatan</span> untuk menambah; ubah/hapus lewat kolom Aksi.</td></tr>
        <tr><td><span class="ui">Realisasi</span></td><td>Isi realisasi bulanan per kegiatan: realisasi bulan ini, status, keterangan/link dokumen, dan biaya, lalu simpan.</td></tr>
        <tr><td><span class="ui">Laporan bulanan</span></td><td>Laporan pelaksanaan RKAT. Narasi dapat ditulis sendiri atau dikosongkan untuk memakai teks otomatis dari data realisasi.</td></tr>
        <tr><td><span class="ui">PKAT &amp; Laporan</span></td><td>Penugasan PKAT dan di luar PKAT (ad-hoc, konsultasi) beserta nomor dan link laporan hasilnya.</td></tr>
    </table>
    <p>Setiap tab memiliki tombol unduh PDF dan Excel (RKAT, Laporan, atau PKAT) sesuai filter aktif.</p>
</div>

<div class="bab">
    <h2>{{ ++$bab }}. Input Penugasan &amp; dokumen pengawasan</h2>
    <ol>
        <li>Buka menu <span class="ui">Input Penugasan</span>.</li>
        <li>Isi data penugasan: <b>Sumber penugasan</b> (PKAT terencana / Non-PKAT ad-hoc), triwulan, judul, kategori, anggaran hari-orang, rencana mulai dan selesai, serta ketua tim.</li>
        <li>Isi data <b>Surat Tugas</b>: nomor, tanggal, dasar penugasan, maksud, dan jumlah hari kerja (dihitung otomatis Senin–Jumat).</li>
        <li>Isi data <b>PKA</b>: nomor, tanggal, ruang lingkup, tujuan, kriteria, dan prosedur (dapat diambil dari template prosedur).</li>
        <li>Simpan. Dari halaman penugasan, unduh <b>Surat Tugas</b> (PDF/Excel), <b>PKA</b> (PDF/Excel), dan <b>KKP</b> (Excel).</li>
    </ol>
    <h3>Tahapan penugasan</h3>
    <p>{{ implode(' → ', config('spi.tahap')) }}. Perbarui tahapan dari halaman penugasan; isi nomor laporan bila sudah terbit.</p>

    <h2 style="margin-top:18pt;">{{ ++$bab }}. Laporan hasil pengawasan</h2>
    <ol>
        <li>Buka menu <span class="ui">Laporan</span>, lalu klik <span class="ui">Tambah laporan</span>.</li>
        <li>Isi jenis (LHA, LHR, LHE, laporan pengujian, lainnya), entitas, unit auditee, kegiatan RKAT, <b>Surat Tugas / penugasan sumber</b>, nomor, judul, tanggal, status, dan link laporan (Google Drive).</li>
        <li>Simpan. Nomor laporan otomatis tercatat di Register Nomor dan penugasan sumber ditandai selesai.</li>
    </ol>
    <p>Halaman laporan menampilkan temuan dan tindak lanjut yang terhubung dengan laporan tersebut.</p>
</div>

<div class="bab">
    <h2>{{ ++$bab }}. Register Nomor</h2>
    <p>Satu urutan nomor untuk semua surat SPI dalam satu tahun. Nomor Surat Tugas, PKA, dan laporan tercatat otomatis. Surat lain (pemberitahuan, konfirmasi, nota dinas, tindak lanjut) dicatat lewat <span class="ui">Catat nomor</span>. Kolom <b>Dokumen</b> menyediakan tombol <span class="ui">Lihat</span> untuk membuka dokumennya.</p>

    <h2 style="margin-top:18pt;">{{ ++$bab }}. Agenda Kerja</h2>
    <ol>
        <li>Klik <span class="ui">Tambah tugas</span>: isi judul, kategori, prioritas, PIC, mulai, tenggat, dan pengingat (hari sebelum tenggat).</li>
        <li>Tambahkan <b>sub-tugas</b>; progres tugas dihitung otomatis dari sub-tugas yang dicentang.</li>
        <li>Tambahkan link dokumen (laporan, notulen, berita acara, dll.) setelah tugas disimpan.</li>
        <li>Tandai selesai bila seluruh pekerjaan tuntas.</li>
    </ol>
    <table class="t">
        <tr><th style="width:24%;">Tampilan</th><th>Kegunaan</th></tr>
        <tr><td>Daftar</td><td>Tabel tugas dengan filter.</td></tr>
        <tr><td>Papan</td><td>Kolom per status; kartu dapat dipindah antarkolom.</td></tr>
        <tr><td>Kalender</td><td>Tugas per hari; satu tugas memakai warna yang sama.</td></tr>
        <tr><td>Gantt chart</td><td>Linimasa tugas dari tanggal mulai sampai tenggat.</td></tr>
    </table>

    <h2 style="margin-top:18pt;">{{ ++$bab }}. Pengaturan &amp; Tim</h2>
    <ul>
        <li><b>Tim Satuan Pengawas Internal</b>: nama, NIK, dan jabatan anggota tim (tampil pada tabel Surat Tugas).</li>
        <li><b>Kop, penandatangan &amp; penomoran</b>: nama perusahaan, kota, penandatangan, nomor terakhir Surat Tugas dan PKA, serta penyetuju RKAT.</li>
    </ul>

    <h2 style="margin-top:18pt;">{{ ++$bab }}. Bantuan &amp; FAQ</h2>
    <p>Menu <span class="ui">Bantuan &amp; FAQ</span> berisi pertanyaan yang sering diajukan sesuai peran, kolom pencarian, serta tombol unduh panduan SPI dan panduan auditee. Panduan auditee juga dapat diunduh dari halaman masuk sehingga calon pengguna dapat membacanya sebelum mendaftar.</p>
</div>
@endif

</body>
</html>
