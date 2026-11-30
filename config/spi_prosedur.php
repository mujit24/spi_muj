<?php

// Bank prosedur Program Kerja Audit (template butir 1.x PKA & sheet KKP).
// {AUD} pada kriteria diganti kode auditee.

return array (
  'BISNIS' => 
  array (
    'nama' => 'Pemeriksaan Bisnis / Kerja Sama (KSO)',
    'tujuan' => 'Menilai kesesuaian pelaksanaan kerja sama bisnis dengan pedoman investasi, perjanjian, dan ketentuan internal, serta mengidentifikasi risiko dan peluang perbaikan pengendalian.',
    'kriteria' => 
    array (
      0 => 'Pedoman Pengelolaan Investasi {AUD}',
      1 => 'Perjanjian Kerja Sama yang berlaku',
      2 => 'Kontrak/PO/SPK terkait dengan bisnis ini dan Ketentuan internal lainnya yang berlaku',
    ),
    'prosedur' => 
    array (
      0 => 
      array (
        'judul' => 'Inisiasi, Analisis, dan Kelayakan',
        'uraian' => 'Inisiasi, klasifikasi, kesesuaian RKA dan strategi, penyusunan Project Summary, kelayakan keekonomian dan model keuangan',
        'langkah' => 
        array (
          0 => 
          array (
            't' => 'Dapatkan dokumen inisiasi/usulan kerja sama dan Project Summary; teliti kelengkapan dan persetujuannya',
            'd' => 'Nota dinas usulan, Project Summary',
          ),
          1 => 
          array (
            't' => 'Teliti kesesuaian kerja sama dengan RKAP dan strategi perusahaan',
            'd' => 'RKAP 2026, RJPP',
          ),
          2 => 
          array (
            't' => 'Reviu kajian kelayakan (teknis, komersial, risiko) dan klasifikasi proyek sesuai pedoman investasi',
            'd' => 'Kajian kelayakan, Pedoman Investasi',
          ),
          3 => 
          array (
            't' => 'Uji ulang model keuangan: asumsi, NPV/IRR/payback dan analisis sensitivitas',
            'd' => 'Model keuangan (xlsx)',
          ),
        ),
      ),
      1 => 
      array (
        'judul' => 'Legalitas, Kontrak, dan Risiko',
        'uraian' => 'Legalitas, kontrak pemberi kerja, dan manajemen risiko',
        'langkah' => 
        array (
          0 => 
          array (
            't' => 'Verifikasi legalitas mitra (akta, NIB, NPWP, perizinan) dan due diligence mitra',
            'd' => 'Dokumen legal mitra, hasil due diligence',
          ),
          1 => 
          array (
            't' => 'Reviu perjanjian kerja sama: hak dan kewajiban, pembagian hasil, jaminan, wanprestasi, penyelesaian sengketa',
            'd' => 'Perjanjian Kerja Sama',
          ),
          2 => 
          array (
            't' => 'Pastikan kontrak telah direviu fungsi hukum sebelum ditandatangani',
            'd' => 'Legal opinion / memo reviu hukum',
          ),
          3 => 
          array (
            't' => 'Teliti kontrak pemberi kerja (end user) dan kesesuaiannya secara back-to-back',
            'd' => 'Kontrak pemberi kerja',
          ),
          4 => 
          array (
            't' => 'Dapatkan register risiko proyek dan teliti mitigasinya',
            'd' => 'Register risiko',
          ),
        ),
      ),
      2 => 
      array (
        'judul' => 'Keputusan Kewenangan dan Pendanaan',
        'uraian' => 'Keputusan, batas wewenang, pendanaan dan modal kerja',
        'langkah' => 
        array (
          0 => 
          array (
            't' => 'Teliti persetujuan kerja sama sesuai matriks kewenangan (Direksi/Dewan Komisaris/RUPS)',
            'd' => 'SK batas wewenang, risalah rapat, persetujuan',
          ),
          1 => 
          array (
            't' => 'Teliti sumber pendanaan, kebutuhan modal kerja dan rencana arus kas',
            'd' => 'Rencana pendanaan, proyeksi arus kas',
          ),
          2 => 
          array (
            't' => 'Cocokkan nilai yang disetujui dengan realisasi komitmen dan pengeluaran',
            'd' => 'Persetujuan, laporan realisasi',
          ),
        ),
      ),
      3 => 
      array (
        'judul' => 'Pemilihan Penyedia',
        'uraian' => 'Verifikasi proses pengadaan pemilihan penyedia',
        'langkah' => 
        array (
          0 => 
          array (
            't' => 'Teliti metode pemilihan penyedia sesuai pedoman pengadaan',
            'd' => 'Pedoman pengadaan, dokumen pemilihan',
          ),
          1 => 
          array (
            't' => 'Verifikasi dokumen penawaran, evaluasi, negosiasi dan penetapan penyedia',
            'd' => 'Penawaran, BA evaluasi, BA negosiasi, penetapan',
          ),
          2 => 
          array (
            't' => 'Uji independensi dan potensi benturan kepentingan',
            'd' => 'Pakta integritas, data afiliasi',
          ),
          3 => 
          array (
            't' => 'Teliti kontrak/PO/SPK dengan penyedia',
            'd' => 'Kontrak/PO/SPK',
          ),
        ),
      ),
      4 => 
      array (
        'judul' => 'Pelaksanaan, Pengiriman, dan Pembayaran',
        'uraian' => 'Pelaksanaan, pengiriman, kualitas, serah terima/barang, pengendalian biaya, penagihan, pembayaran, dan perpajakan',
        'langkah' => 
        array (
          0 => 
          array (
            't' => 'Cocokkan progres pelaksanaan dengan jadwal kontrak',
            'd' => 'Laporan progres, jadwal kontrak',
          ),
          1 => 
          array (
            't' => 'Verifikasi bukti pengiriman, kualitas dan serah terima',
            'd' => 'DO, BAST, sertifikat mutu',
          ),
          2 => 
          array (
            't' => 'Uji pengendalian biaya: anggaran dibandingkan realisasi',
            'd' => 'Anggaran proyek, buku besar',
          ),
          3 => 
          array (
            't' => 'Uji penagihan dan pembayaran: invoice, faktur pajak, bukti bayar dan ketepatan waktu',
            'd' => 'Invoice, faktur pajak, bukti transfer',
          ),
          4 => 
          array (
            't' => 'Teliti pemenuhan kewajiban perpajakan (PPN, PPh)',
            'd' => 'SPT Masa, bukti potong',
          ),
          5 => 
          array (
            't' => 'Hitung ulang pembagian hasil/margin kerja sama',
            'd' => 'Perhitungan bagi hasil, laporan keuangan proyek',
          ),
        ),
      ),
      5 => 
      array (
        'judul' => 'Monitoring, Evaluasi, dan Dokumentasi',
        'uraian' => 'Monitoring, evaluasi, laporan akhir, administrasi dan dokumentasi',
        'langkah' => 
        array (
          0 => 
          array (
            't' => 'Teliti laporan monitoring berkala kepada Direksi/induk perusahaan',
            'd' => 'Laporan monitoring',
          ),
          1 => 
          array (
            't' => 'Teliti evaluasi dan laporan akhir pelaksanaan kerja sama',
            'd' => 'Laporan evaluasi/akhir',
          ),
          2 => 
          array (
            't' => 'Pastikan administrasi dan pengarsipan dokumen lengkap dan tertib',
            'd' => 'Daftar arsip proyek',
          ),
        ),
      ),
    ),
  ),
  'OPS' => 
  array (
    'nama' => 'Audit Operasional',
    'tujuan' => 'Menilai efektivitas dan efisiensi proses operasional serta kecukupan pengendalian internal pada objek audit.',
    'kriteria' => 
    array (
      0 => 'SOP dan kebijakan internal {AUD} yang berlaku',
      1 => 'Keputusan Direksi terkait',
      2 => 'Ketentuan internal lainnya yang berlaku',
    ),
    'prosedur' => 
    array (
      0 => 
      array (
        'judul' => 'Perencanaan dan Kebijakan',
        'uraian' => 'Kecukupan SOP, struktur organisasi, target kinerja dan perencanaan kegiatan',
        'langkah' => 
        array (
          0 => 
          array (
            't' => 'Dapatkan SOP dan kebijakan terkait; teliti kemutakhirannya',
            'd' => 'SOP, SK Direksi',
          ),
          1 => 
          array (
            't' => 'Teliti kesesuaian rencana kerja dengan RKAP',
            'd' => 'RKAP, rencana kerja unit',
          ),
        ),
      ),
      1 => 
      array (
        'judul' => 'Pelaksanaan Proses',
        'uraian' => 'Kepatuhan pelaksanaan aktivitas terhadap SOP',
        'langkah' => 
        array (
          0 => 
          array (
            't' => 'Pilih sampel transaksi/aktivitas dan uji kepatuhannya terhadap SOP',
            'd' => 'Dokumen transaksi sampel',
          ),
          1 => 
          array (
            't' => 'Lakukan observasi pelaksanaan proses di lapangan',
            'd' => 'Catatan observasi',
          ),
        ),
      ),
      2 => 
      array (
        'judul' => 'Pengendalian Internal',
        'uraian' => 'Pemisahan tugas, otorisasi, rekonsiliasi dan pengamanan aset',
        'langkah' => 
        array (
          0 => 
          array (
            't' => 'Teliti pemisahan tugas dan otorisasi',
            'd' => 'Matriks kewenangan',
          ),
          1 => 
          array (
            't' => 'Uji rekonsiliasi dan pengamanan aset',
            'd' => 'Rekonsiliasi, register aset',
          ),
        ),
      ),
      3 => 
      array (
        'judul' => 'Monitoring dan Pelaporan',
        'uraian' => 'Pemantauan kinerja dan pelaporan',
        'langkah' => 
        array (
          0 => 
          array (
            't' => 'Teliti laporan kinerja berkala dan tindak lanjutnya',
            'd' => 'Laporan bulanan/triwulanan',
          ),
        ),
      ),
    ),
  ),
  'KEU' => 
  array (
    'nama' => 'Audit Keuangan & Kepatuhan',
    'tujuan' => 'Menilai kewajaran pencatatan transaksi keuangan dan kepatuhan terhadap ketentuan yang berlaku.',
    'kriteria' => 
    array (
      0 => 'Standar Akuntansi Keuangan yang berlaku',
      1 => 'Kebijakan akuntansi dan SOP keuangan {AUD}',
      2 => 'Ketentuan perpajakan dan ketentuan internal lainnya',
    ),
    'prosedur' => 
    array (
      0 => 
      array (
        'judul' => 'Kas dan Bank',
        'uraian' => 'Pengelolaan kas, rekonsiliasi bank dan otorisasi pengeluaran',
        'langkah' => 
        array (
          0 => 
          array (
            't' => 'Lakukan kas opname dan konfirmasi saldo bank',
            'd' => 'BA kas opname, rekening koran',
          ),
          1 => 
          array (
            't' => 'Uji rekonsiliasi bank bulanan',
            'd' => 'Rekonsiliasi bank',
          ),
        ),
      ),
      1 => 
      array (
        'judul' => 'Piutang dan Uang Muka',
        'uraian' => 'Umur piutang, penagihan dan pertanggungjawaban uang muka',
        'langkah' => 
        array (
          0 => 
          array (
            't' => 'Susun dan analisis umur piutang',
            'd' => 'Daftar piutang',
          ),
          1 => 
          array (
            't' => 'Uji pertanggungjawaban uang muka kerja',
            'd' => 'Daftar uang muka, bukti pertanggungjawaban',
          ),
        ),
      ),
      2 => 
      array (
        'judul' => 'Utang dan Beban',
        'uraian' => 'Pengakuan utang, beban dan kelengkapan dokumen pembayaran',
        'langkah' => 
        array (
          0 => 
          array (
            't' => 'Uji sampel pembayaran terhadap kelengkapan dokumen',
            'd' => 'Voucher, invoice, BAST',
          ),
        ),
      ),
      3 => 
      array (
        'judul' => 'Pelaporan dan Perpajakan',
        'uraian' => 'Penyusunan laporan keuangan dan pemenuhan kewajiban pajak',
        'langkah' => 
        array (
          0 => 
          array (
            't' => 'Teliti proses penutupan buku dan jurnal penyesuaian',
            'd' => 'Jurnal, laporan keuangan',
          ),
          1 => 
          array (
            't' => 'Teliti pelaporan dan penyetoran pajak',
            'd' => 'SPT, bukti setor',
          ),
        ),
      ),
    ),
  ),
  'PBJ' => 
  array (
    'nama' => 'Audit Pengadaan Barang/Jasa',
    'tujuan' => 'Menilai kepatuhan proses pengadaan barang/jasa terhadap pedoman serta kewajaran harga dan pelaksanaan kontrak.',
    'kriteria' => 
    array (
      0 => 'Pedoman Pengadaan Barang/Jasa {AUD}',
      1 => 'Matriks kewenangan pengadaan',
      2 => 'Kontrak/PO/SPK terkait',
    ),
    'prosedur' => 
    array (
      0 => 
      array (
        'judul' => 'Perencanaan Pengadaan',
        'uraian' => 'Identifikasi kebutuhan, HPS dan rencana pengadaan',
        'langkah' => 
        array (
          0 => 
          array (
            't' => 'Teliti dokumen permintaan dan HPS',
            'd' => 'Purchase requisition, HPS',
          ),
        ),
      ),
      1 => 
      array (
        'judul' => 'Pemilihan Penyedia',
        'uraian' => 'Metode pemilihan, evaluasi dan penetapan penyedia',
        'langkah' => 
        array (
          0 => 
          array (
            't' => 'Uji kesesuaian metode pemilihan dengan batas nilai',
            'd' => 'Dokumen pemilihan',
          ),
          1 => 
          array (
            't' => 'Teliti BA evaluasi dan negosiasi',
            'd' => 'BA evaluasi, BA negosiasi',
          ),
        ),
      ),
      2 => 
      array (
        'judul' => 'Kontrak dan Pelaksanaan',
        'uraian' => 'Kontrak, pelaksanaan pekerjaan dan serah terima',
        'langkah' => 
        array (
          0 => 
          array (
            't' => 'Teliti kontrak dan jaminan',
            'd' => 'Kontrak, jaminan pelaksanaan',
          ),
          1 => 
          array (
            't' => 'Verifikasi BAST dan denda keterlambatan',
            'd' => 'BAST, perhitungan denda',
          ),
        ),
      ),
      3 => 
      array (
        'judul' => 'Pembayaran',
        'uraian' => 'Penagihan dan pembayaran kepada penyedia',
        'langkah' => 
        array (
          0 => 
          array (
            't' => 'Uji kesesuaian pembayaran dengan progres dan kontrak',
            'd' => 'Invoice, bukti bayar',
          ),
        ),
      ),
    ),
  ),
  'TI' => 
  array (
    'nama' => 'Audit Teknologi Informasi',
    'tujuan' => 'Menilai kecukupan pengendalian umum TI dan keamanan informasi.',
    'kriteria' => 
    array (
      0 => 'Kebijakan dan SOP TI {AUD}',
      1 => 'COBIT 2019 / ISO 27001 sebagai acuan praktik terbaik',
      2 => 'Ketentuan internal lainnya',
    ),
    'prosedur' => 
    array (
      0 => 
      array (
        'judul' => 'Tata Kelola TI',
        'uraian' => 'Kebijakan, struktur dan perencanaan TI',
        'langkah' => 
        array (
          0 => 
          array (
            't' => 'Teliti kebijakan dan rencana strategis TI',
            'd' => 'Kebijakan TI, IT plan',
          ),
        ),
      ),
      1 => 
      array (
        'judul' => 'Manajemen Akses',
        'uraian' => 'Pemberian, perubahan dan pencabutan hak akses',
        'langkah' => 
        array (
          0 => 
          array (
            't' => 'Uji sampel user aktif terhadap data pegawai aktif',
            'd' => 'Daftar user, data SDM',
          ),
        ),
      ),
      2 => 
      array (
        'judul' => 'Change Management',
        'uraian' => 'Pengendalian perubahan sistem',
        'langkah' => 
        array (
          0 => 
          array (
            't' => 'Teliti sampel perubahan sistem dan persetujuannya',
            'd' => 'Formulir change request',
          ),
        ),
      ),
      3 => 
      array (
        'judul' => 'Backup dan Pemulihan',
        'uraian' => 'Backup data dan rencana pemulihan bencana',
        'langkah' => 
        array (
          0 => 
          array (
            't' => 'Teliti jadwal dan bukti uji pemulihan backup',
            'd' => 'Log backup, BA uji restore',
          ),
        ),
      ),
    ),
  ),
  'RKAP' => 
  array (
    'nama' => 'Reviu RKAP',
    'tujuan' => 'Memberikan keyakinan terbatas atas kewajaran asumsi dan kesesuaian RKAP dengan RJPP dan pedoman penyusunan.',
    'kriteria' => 
    array (
      0 => 'Pedoman penyusunan RKAP',
      1 => 'RJPP {AUD}',
      2 => 'Ketentuan internal lainnya',
    ),
    'prosedur' => 
    array (
      0 => 
      array (
        'judul' => 'Proses Penyusunan',
        'uraian' => 'Kepatuhan proses penyusunan dan persetujuan RKAP',
        'langkah' => 
        array (
          0 => 
          array (
            't' => 'Teliti jadwal dan tahapan penyusunan',
            'd' => 'Timeline, risalah rapat',
          ),
        ),
      ),
      1 => 
      array (
        'judul' => 'Asumsi dan Target',
        'uraian' => 'Kewajaran asumsi pendapatan, biaya dan investasi',
        'langkah' => 
        array (
          0 => 
          array (
            't' => 'Bandingkan asumsi dengan realisasi tahun berjalan',
            'd' => 'Realisasi, asumsi RKAP',
          ),
        ),
      ),
      2 => 
      array (
        'judul' => 'Keselarasan Strategis',
        'uraian' => 'Kesesuaian dengan RJPP dan KPI',
        'langkah' => 
        array (
          0 => 
          array (
            't' => 'Petakan program kerja terhadap sasaran RJPP',
            'd' => 'RJPP, KPI',
          ),
        ),
      ),
    ),
  ),
  'MR' => 
  array (
    'nama' => 'Evaluasi Manajemen Risiko / GCG',
    'tujuan' => 'Mengevaluasi kecukupan dan efektivitas penerapan manajemen risiko/tata kelola.',
    'kriteria' => 
    array (
      0 => 'Pedoman Manajemen Risiko {AUD}',
      1 => 'ISO 31000',
      2 => 'Pedoman GCG dan ketentuan internal lainnya',
    ),
    'prosedur' => 
    array (
      0 => 
      array (
        'judul' => 'Kebijakan dan Struktur',
        'uraian' => 'Kebijakan, struktur dan peran pengelolaan risiko',
        'langkah' => 
        array (
          0 => 
          array (
            't' => 'Teliti kebijakan dan SK struktur MR',
            'd' => 'Pedoman MR, SK',
          ),
        ),
      ),
      1 => 
      array (
        'judul' => 'Identifikasi dan Penilaian Risiko',
        'uraian' => 'Register risiko, kriteria dan penilaian',
        'langkah' => 
        array (
          0 => 
          array (
            't' => 'Uji kelengkapan register risiko',
            'd' => 'Register risiko',
          ),
        ),
      ),
      2 => 
      array (
        'judul' => 'Mitigasi dan Monitoring',
        'uraian' => 'Rencana mitigasi, pemantauan dan pelaporan',
        'langkah' => 
        array (
          0 => 
          array (
            't' => 'Teliti realisasi mitigasi dan pelaporan berkala',
            'd' => 'Laporan profil risiko',
          ),
        ),
      ),
    ),
  ),
  'KONS' => 
  array (
    'nama' => 'Konsultasi / Advisory',
    'tujuan' => 'Memberikan saran/masukan atas pokok permasalahan yang dikonsultasikan auditee.',
    'kriteria' => 
    array (
      0 => 'Ketentuan internal yang relevan dengan pokok konsultasi',
    ),
    'prosedur' => 
    array (
      0 => 
      array (
        'judul' => 'Pemahaman Permasalahan',
        'uraian' => 'Memahami pokok permasalahan dan harapan pemohon',
        'langkah' => 
        array (
          0 => 
          array (
            't' => 'Lakukan diskusi awal dengan pemohon',
            'd' => 'Notulen diskusi',
          ),
        ),
      ),
      1 => 
      array (
        'judul' => 'Telaah Dokumen',
        'uraian' => 'Menelaah dokumen dan ketentuan terkait',
        'langkah' => 
        array (
          0 => 
          array (
            't' => 'Telaah dokumen yang disampaikan pemohon',
            'd' => 'Dokumen pemohon',
          ),
        ),
      ),
      2 => 
      array (
        'judul' => 'Penyusunan Saran',
        'uraian' => 'Menyusun memo/surat saran konsultasi',
        'langkah' => 
        array (
          0 => 
          array (
            't' => 'Susun draf memo saran dan diskusikan dengan pemohon',
            'd' => 'Draf memo',
          ),
        ),
      ),
    ),
  ),
);
