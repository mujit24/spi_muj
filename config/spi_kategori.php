<?php

// Kategori penugasan & isian khusus per kategori (dari prototipe Portal SPI).

return array (
  'AO' => 
  array (
    'label' => 'Audit Operasional & Kinerja',
    'short' => 'Audit Operasional',
    'icon' => 'policy',
    'grup' => 'Assurance',
    'output' => 'Laporan Hasil Audit (LHA)',
    'rekomendasi' => true,
    'template' => 'OPS',
    'fields' => 
    array (
      0 => 
      array (
        'key' => 'sasaran',
        'label' => 'Sasaran / tujuan audit',
        'type' => 'ta',
        'options' => NULL,
        'placeholder' => NULL,
      ),
      1 => 
      array (
        'key' => 'lingkup',
        'label' => 'Ruang lingkup',
        'type' => 'ta',
        'options' => NULL,
        'placeholder' => NULL,
      ),
      2 => 
      array (
        'key' => 'periodeObj',
        'label' => 'Periode yang diaudit',
        'type' => 'text',
        'options' => NULL,
        'placeholder' => 'Jan–Des 2025',
      ),
      3 => 
      array (
        'key' => 'risiko',
        'label' => 'Tingkat risiko auditable unit',
        'type' => 'sel',
        'options' => 
        array (
          0 => 'Tinggi',
          1 => 'Sedang',
          2 => 'Rendah',
        ),
        'placeholder' => NULL,
      ),
    ),
  ),
  'AK' => 
  array (
    'label' => 'Audit Keuangan & Kepatuhan',
    'short' => 'Audit Keuangan',
    'icon' => 'account_balance',
    'grup' => 'Assurance',
    'output' => 'Laporan Hasil Audit (LHA)',
    'rekomendasi' => true,
    'template' => 'KEU',
    'fields' => 
    array (
      0 => 
      array (
        'key' => 'sasaran',
        'label' => 'Sasaran / tujuan audit',
        'type' => 'ta',
        'options' => NULL,
        'placeholder' => NULL,
      ),
      1 => 
      array (
        'key' => 'akun',
        'label' => 'Akun / proses yang diuji',
        'type' => 'text',
        'options' => NULL,
        'placeholder' => 'Kas & bank, piutang, uang muka…',
      ),
      2 => 
      array (
        'key' => 'regulasi',
        'label' => 'Ketentuan acuan kepatuhan',
        'type' => 'text',
        'options' => NULL,
        'placeholder' => 'SOP, Permendagri, kebijakan internal…',
      ),
      3 => 
      array (
        'key' => 'periodeObj',
        'label' => 'Periode yang diaudit',
        'type' => 'text',
        'options' => NULL,
        'placeholder' => 'Semester I 2026',
      ),
    ),
  ),
  'ATI' => 
  array (
    'label' => 'Audit Teknologi Informasi',
    'short' => 'Audit TI',
    'icon' => 'dns',
    'grup' => 'Assurance',
    'output' => 'Laporan Hasil Audit (LHA)',
    'rekomendasi' => true,
    'template' => 'TI',
    'fields' => 
    array (
      0 => 
      array (
        'key' => 'sistem',
        'label' => 'Sistem / aplikasi yang diaudit',
        'type' => 'text',
        'options' => NULL,
        'placeholder' => 'ERP, email, jaringan…',
      ),
      1 => 
      array (
        'key' => 'kerangka',
        'label' => 'Kerangka acuan',
        'type' => 'sel',
        'options' => 
        array (
          0 => 'COBIT 2019',
          1 => 'ISO 27001',
          2 => 'ITGC',
          3 => 'Kebijakan TI internal',
        ),
        'placeholder' => NULL,
      ),
      2 => 
      array (
        'key' => 'lingkup',
        'label' => 'Ruang lingkup (akses, change mgmt, backup, dll.)',
        'type' => 'ta',
        'options' => NULL,
        'placeholder' => NULL,
      ),
    ),
  ),
  'RV' => 
  array (
    'label' => 'Reviu',
    'short' => 'Reviu',
    'icon' => 'rate_review',
    'grup' => 'Assurance',
    'output' => 'Laporan Hasil Reviu (LHR)',
    'rekomendasi' => true,
    'template' => 'RKAP',
    'fields' => 
    array (
      0 => 
      array (
        'key' => 'dokumen',
        'label' => 'Dokumen yang direviu',
        'type' => 'sel',
        'options' => 
        array (
          0 => 'RKAP',
          1 => 'Laporan Keuangan',
          2 => 'Laporan Manajemen',
          3 => 'Pengadaan Barang/Jasa',
          4 => 'KPI / Kontrak Manajemen',
          5 => 'Lainnya',
        ),
        'placeholder' => NULL,
      ),
      1 => 
      array (
        'key' => 'periodeDok',
        'label' => 'Periode dokumen',
        'type' => 'text',
        'options' => NULL,
        'placeholder' => 'TW III 2026',
      ),
      2 => 
      array (
        'key' => 'catatan',
        'label' => 'Fokus reviu',
        'type' => 'ta',
        'options' => NULL,
        'placeholder' => NULL,
      ),
    ),
  ),
  'EV' => 
  array (
    'label' => 'Evaluasi Tertentu',
    'short' => 'Evaluasi',
    'icon' => 'query_stats',
    'grup' => 'Assurance',
    'output' => 'Laporan Hasil Evaluasi',
    'rekomendasi' => true,
    'template' => 'MR',
    'fields' => 
    array (
      0 => 
      array (
        'key' => 'aspek',
        'label' => 'Aspek yang dievaluasi',
        'type' => 'sel',
        'options' => 
        array (
          0 => 'Penerapan Manajemen Risiko',
          1 => 'Penerapan GCG',
          2 => 'Efektivitas Pengendalian Intern (ICOFR)',
          3 => 'Maturitas SPI / IACM',
          4 => 'Capaian KPI',
          5 => 'Lainnya',
        ),
        'placeholder' => NULL,
      ),
      1 => 
      array (
        'key' => 'kriteria',
        'label' => 'Kriteria / parameter penilaian',
        'type' => 'ta',
        'options' => NULL,
        'placeholder' => NULL,
      ),
      2 => 
      array (
        'key' => 'skor',
        'label' => 'Skor / predikat hasil (jika ada)',
        'type' => 'text',
        'options' => NULL,
        'placeholder' => 'mis. 3,2 — Terdefinisi',
      ),
    ),
  ),
  'KS' => 
  array (
    'label' => 'Konsultasi / Advisory',
    'short' => 'Konsultasi',
    'icon' => 'forum',
    'grup' => 'Consulting',
    'output' => 'Memo / Surat Saran Konsultasi',
    'rekomendasi' => false,
    'template' => 'KONS',
    'fields' => 
    array (
      0 => 
      array (
        'key' => 'pemohon',
        'label' => 'Unit / pejabat pemohon',
        'type' => 'text',
        'options' => NULL,
        'placeholder' => NULL,
      ),
      1 => 
      array (
        'key' => 'tglMinta',
        'label' => 'Tanggal permintaan',
        'type' => 'date',
        'options' => NULL,
        'placeholder' => NULL,
      ),
      2 => 
      array (
        'key' => 'bentuk',
        'label' => 'Bentuk konsultasi',
        'type' => 'sel',
        'options' => 
        array (
          0 => 'Telaah tertulis',
          1 => 'Rapat / diskusi',
          2 => 'Pendampingan (asistensi)',
          3 => 'Sosialisasi / pelatihan',
        ),
        'placeholder' => NULL,
      ),
      3 => 
      array (
        'key' => 'topik',
        'label' => 'Pokok permasalahan yang dikonsultasikan',
        'type' => 'ta',
        'options' => NULL,
        'placeholder' => NULL,
      ),
    ),
  ),
  'AH' => 
  array (
    'label' => 'Penugasan Ad-hoc / Tujuan Tertentu',
    'short' => 'Ad-hoc',
    'icon' => 'gavel',
    'grup' => 'Ad-hoc',
    'output' => 'Laporan Hasil Penugasan Khusus',
    'rekomendasi' => true,
    'template' => 'BISNIS',
    'fields' => 
    array (
      0 => 
      array (
        'key' => 'dasar',
        'label' => 'Dasar penugasan',
        'type' => 'sel',
        'options' => 
        array (
          0 => 'Disposisi Direksi',
          1 => 'Permintaan Dewan Komisaris',
          2 => 'Permintaan Komite Audit',
          3 => 'Pengaduan / WBS',
          4 => 'Permintaan pihak eksternal',
        ),
        'placeholder' => NULL,
      ),
      1 => 
      array (
        'key' => 'noDasar',
        'label' => 'No. / tanggal disposisi',
        'type' => 'text',
        'options' => NULL,
        'placeholder' => NULL,
      ),
      2 => 
      array (
        'key' => 'sifat',
        'label' => 'Sifat penugasan',
        'type' => 'sel',
        'options' => 
        array (
          0 => 'Biasa',
          1 => 'Rahasia',
        ),
        'placeholder' => NULL,
      ),
      3 => 
      array (
        'key' => 'latar',
        'label' => 'Latar belakang',
        'type' => 'ta',
        'options' => NULL,
        'placeholder' => NULL,
      ),
    ),
  ),
);
