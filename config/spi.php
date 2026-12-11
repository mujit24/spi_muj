<?php

/*
| Konfigurasi umum Portal SPI.
| - Kategori penugasan & isian khusus : config/spi_kategori.php
| - Bank prosedur PKA (template)       : config/spi_prosedur.php
*/

return [
    'tahun' => (int) env('SPI_TAHUN', 2026),

    // password standar yang dapat diberikan SPI (akun baru / reset). Masuk dengan password ini → wajib membuat password baru.
    'password_standar' => (string) env('SPI_PASSWORD_STANDAR', '12345'),

    // kode => label singkat (dipakai validasi & laporan)
    'kategori' => [
        'AO' => 'Audit Operasional & Kinerja',
        'AK' => 'Audit Keuangan & Kepatuhan',
        'ATI' => 'Audit Teknologi Informasi',
        'RV' => 'Reviu',
        'EV' => 'Evaluasi Tertentu',
        'KS' => 'Konsultasi / Advisory',
        'AH' => 'Penugasan Ad-hoc / Tujuan Tertentu',
    ],

    'role' => [
        'SPI' => 'Auditor SPI',
        'PIMPINAN' => 'Pimpinan · lihat saja',
        'AUDITEE' => 'Auditee',
    ],

    // Tahapan penugasan: label, progres (%), kelas badge, kelas titik
    'tahap' => [
        'DIAJUKAN' => 'Diajukan auditee',
        'RENCANA' => 'Perencanaan',
        'LAKSANA' => 'Pelaksanaan',
        'LAPOR' => 'Pelaporan',
        'SELESAI' => 'Selesai',
        'BATAL' => 'Ditunda / batal',
    ],
    'tahap_style' => [
        'DIAJUKAN' => ['p' => 5, 'c' => 'bg-secondary-container text-on-surface-variant', 'd' => 'bg-outline'],
        'RENCANA' => ['p' => 15, 'c' => 'bg-surface-container-high text-on-surface', 'd' => 'bg-on-surface-variant'],
        'LAKSANA' => ['p' => 45, 'c' => 'bg-primary-container/40 text-on-primary-fixed', 'd' => 'bg-primary'],
        'LAPOR' => ['p' => 80, 'c' => 'bg-primary-container text-on-primary-fixed', 'd' => 'bg-on-primary-fixed'],
        'SELESAI' => ['p' => 100, 'c' => 'bg-tertiary-container/30 text-tertiary', 'd' => 'bg-tertiary'],
        'BATAL' => ['p' => 0, 'c' => 'bg-error-container/50 text-error', 'd' => 'bg-error'],
    ],

    // Status tindak lanjut rekomendasi
    'status_tl' => [
        'S' => ['l' => 'Sesuai', 'c' => 'bg-tertiary-container/30 text-tertiary', 'd' => 'bg-tertiary', 'hex' => '#006c49'],
        'APRV' => ['l' => 'Menunggu Approval Admin', 'c' => 'bg-primary-fixed/60 text-on-surface', 'd' => 'bg-primary-fixed-dim', 'hex' => '#c9a227'],
        'VERIF' => ['l' => 'Menunggu Verifikasi', 'c' => 'bg-surface-container-high text-on-surface', 'd' => 'bg-on-surface-variant', 'hex' => '#4e4635'],
        'BS' => ['l' => 'Belum Sesuai', 'c' => 'bg-primary-container/40 text-on-primary-fixed', 'd' => 'bg-primary', 'hex' => '#e0a800'],
        'BTL' => ['l' => 'Belum Ditindaklanjuti', 'c' => 'bg-error-container text-error', 'd' => 'bg-error', 'hex' => '#ba1a1a'],
        'TPTD' => ['l' => 'Tidak Dapat Ditindaklanjuti', 'c' => 'bg-secondary-container text-on-surface-variant', 'd' => 'bg-outline', 'hex' => '#a8a39a'],
    ],

    'risiko' => ['Tinggi', 'Sedang', 'Rendah'],

    // Jenis laporan hasil pengawasan (tabel spi_laporan)
    'jenis_laporan' => [
        'LHA' => 'Laporan Hasil Audit',
        'LHR' => 'Laporan Hasil Reviu',
        'LHE' => 'Laporan Hasil Evaluasi',
        'LP' => 'Laporan Hasil Pengujian/Verifikasi',
        'LAP' => 'Laporan Lainnya',
    ],

    // Kategori Register Nomor SPI (sheet "8. Nomor SPI")
    'kategori_nomor' => [
        'ST' => 'Surat Tugas',
        'PKA' => 'Program Kerja Audit',
        'LHA' => 'Laporan Hasil Audit',
        'LHR' => 'Laporan Hasil Reviu',
        'LHE' => 'Laporan Hasil Evaluasi',
        'LP' => 'Laporan Hasil Pengujian/Verifikasi',
        'LAP' => 'Laporan Lainnya',
        'PEMB' => 'Surat Pemberitahuan',
        'KONF' => 'Surat Konfirmasi',
        'ND' => 'Nota Dinas',
        'TL' => 'Tindak Lanjut',
    ],

    'template_prosedur' => ['BISNIS', 'OPS', 'KEU', 'PBJ', 'TI', 'RKAP', 'MR', 'KONS'],

    // Metode audit (butir 2.x PKA)
    'metode' => [
        'Kuesioner' => 'SPI menyampaikan kuesioner kepada auditee untuk memperoleh data awal mengenai proses pelaksanaan pengendalian, risiko, kepatuhan terhadap ketentuan serta permasalahan yang dihadapi.',
        'Pemeriksaan Dokumen' => 'SPI melakukan pemeriksaan terhadap dokumen yang telah diberikan/diupload auditee dengan objek pemeriksaan diantaranya SK, Pedoman/SOP, Notulensi Meeting, Berita Acara, Invoice, Database Aset Perusahaan, dan dokumen pendukung lainnya.',
        'Observasi' => 'SPI melakukan pengamatan langsung terhadap pelaksanaan aktivitas proses bisnis di perusahaan, dengan cara diantaranya melakukan observasi pelaksanaan proses bisnis apakah sesuai dengan Pedoman/SOP.',
        'Pengujian Ulang' => 'SPI melakukan pengujian ulang terhadap perhitungan yang telah dilakukan oleh auditee.',
        'Wawancara' => 'SPI melakukan wawancara dengan pihak terkait (PIC) untuk memperoleh informasi lebih dalam.',
        'Penyusunan Laporan' => 'SPI melakukan penyusunan laporan hasil pemeriksaan/evaluasi/reviu sesuai dengan Pedoman yang berlaku.',
    ],

    // Nilai awal pengaturan (tabel spi_settings)
    'settings_default' => [
        'perusahaan' => 'PT Migas Utama Jabar (Perseroda)',
        'kota' => 'Bandung',
        'ttdNama' => 'Yenry Darles',
        'ttdJabatan' => 'Kepala Divisi Satuan Pengawas Internal',
        'lastST' => 74,
        'lastPKA' => 77,
        'rkatSetujuNama' => '',          // penyetuju RKAT (diisi lewat seeder / pengaturan)
        'rkatSetujuJabatan' => 'Direktur',
    ],

    'logo' => public_path('images/logo-muj.png'),

    // ---------- Agenda kerja SPI (to-do list) ----------
    'tugas_kategori' => ['Laporan', 'Tindak Lanjut', 'Pedoman & SOP', 'Rapat / Koordinasi', 'Audit / Reviu', 'Administrasi', 'Lainnya'],
    'tugas_prioritas' => ['Tinggi' => 'bg-error-container/60 text-error', 'Sedang' => 'bg-primary-container/50 text-on-primary-fixed', 'Rendah' => 'bg-surface-container-high text-on-surface-variant'],
    'tugas_dokumen' => ['Laporan', 'Notulen', 'Berita Acara', 'Surat / Memo', 'Bahan Paparan', 'Kertas Kerja', 'Lainnya'],

    // ---------- RKAT SPI MUJ Group (Holding + Anak Perusahaan) ----------
    // kode => [label singkat, nama lengkap, PIC bawaan]
    'rkat_entitas' => [
        'HOLDING' => ['MUJ Holding', 'PT Migas Utama Jabar (Perseroda) & MUJ ONWJ', 'SPI MUJ'],
        'MUJI' => ['MUJI', 'Anak Perusahaan MUJI', 'SPI MUJI'],
        'ENM' => ['ENM', 'Anak Perusahaan ENM', 'SPI ENM'],
    ],
    // pola teks "waktu pelaksanaan" => [bulan mulai, bulan selesai] (dicocokkan berurutan, huruf kecil)
    'rkat_waktu' => [
        'semester i dan semester ii' => [1, 12],
        'semester ii' => [7, 12],
        'semester i' => [1, 6],
        'sepanjang tahun' => [1, 12],
        'setiap triwulan' => [1, 12],
        'triwulan iv' => [10, 12],
        'triwulan iii' => [7, 9],
        'triwulan ii' => [4, 6],
        'triwulan i' => [1, 3],
    ],
    'rkat_status' => [
        'BELUM' => ['Belum mulai', 'bg-surface-container-high text-on-surface-variant'],
        'BERJALAN' => ['Berjalan', 'bg-primary-container/50 text-on-primary-fixed'],
        'SELESAI' => ['Selesai', 'bg-tertiary-container/40 text-tertiary'],
        'TUNDA' => ['Ditunda', 'bg-error-container/60 text-error'],
    ],
];
