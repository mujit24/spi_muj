# Portal SPI — PKAT & Monitoring Tindak Lanjut

Aplikasi Satuan Pengawas Internal: PKAT, input penugasan, Surat Tugas/PKA/KKP (PDF & Excel), temuan & tindak lanjut, matriks per unit.

## Menjalankan

```bash
composer install
cp .env.example .env && php artisan key:generate   # isi DB_* di .env
php artisan migrate --seed                         # master data + data ASLI SPI 2026 (tanpa dummy)
php artisan serve
```

Akun awal (`spi`, `kaspi`, `pimpinan`, `keu`, `enm`) dibuat oleh `MasterDataSeeder`. Password tidak ada di kode: isi `SPI_SEED_PASSWORD` di `.env` sebelum `db:seed`, atau biarkan kosong agar dibuat acak dan ditampilkan sekali di terminal. Ganti password tiap akun lewat menu **Pengguna** setelah login pertama.
Data asli: `TindakLanjutSpi2026Seeder` (58 temuan dari Google Drive "TINDAK LANJUT SPI 26") dan `DataRealSpi2026Seeder`
(Register Nomor SPI, penugasan dari Surat Tugas, laporan; menghapus penugasan dummy). Data dummy (`SpiSeeder`/`DemoPenugasanSeeder`/`RekomendasiSeeder`) hanya untuk test.

Test: `php artisan test` (memakai SQLite in-memory, tidak menyentuh database server).

## Struktur per modul

Setiap modul punya controller, file route, dan folder view sendiri, sehingga dua orang yang mengerjakan modul berbeda tidak mengubah file yang sama.

| Modul | Route | Controller | View |
|---|---|---|---|
| Login | `routes/modules/auth.php` | `Auth/LoginController` | `auth/` |
| Dashboard | `routes/modules/dashboard.php` | `DashboardController` | `dashboard/` |
| PKAT & Input Penugasan | `routes/modules/penugasan.php` | `PenugasanController` | `penugasan/` |
| Tindak Lanjut (format sheet TL SPI) | `routes/modules/tindak_lanjut.php` | `TindakLanjutController` (daftar & CRUD SPI), `TindakLanjutProsesController` (isi auditee & verifikasi), `TindakLanjutExcelController` (impor/ekspor) | `tindak_lanjut/` |
| Laporan (LHA/LHR/LHE…) dari Surat Tugas | `routes/modules/laporan.php` | `LaporanController` | `laporan/` |
| Register Nomor SPI | `routes/modules/nomor.php` | `NomorController` | `nomor/` |
| Matriks per Unit | `routes/modules/matriks.php` | `MatriksController` | `matriks/` |
| Pengaturan & Tim | `routes/modules/pengaturan.php` | `PengaturanController`, `TimController` | `pengaturan/` |
| Pengguna (akun) | `routes/modules/pengguna.php` | `PenggunaController` | `pengguna/` |
| Konsultasi (auditee) | `routes/modules/konsultasi.php` | `KonsultasiController` | `konsultasi/` |
| Dokumen PDF/Excel | `routes/modules/dokumen.php` | `DokumenController` | `dokumen/` (template PDF) |

File route baru di `routes/modules/` otomatis dimuat oleh `routes/web.php`; tidak perlu mengubah `web.php`.

### Konvensi nama file view

```
resources/views/<modul>/
├── index.blade.php     daftar
├── create.blade.php    halaman tambah  ─┐ keduanya meng-include _form
├── edit.blade.php      halaman ubah    ─┘
├── show.blade.php      detail
├── _form.blade.php     isi form (dipakai create & edit)
├── _table.blade.php    tabel daftar
├── _filter.blade.php   filter/pencarian
├── _modal_*.blade.php  modal (hapus, dokumen, …)
└── js.blade.php        JavaScript khusus modul (@push('scripts'))
```

File berawalan `_` adalah potongan (partial) yang di-`@include`, bukan halaman sendiri.

### Bersama (ubah dengan hati-hati, dipakai semua modul)

- `resources/views/layouts/`: `app`, `auth`, `partials/` (header, sidebar, footer, breadcrumb, flash)
- `resources/views/components/`: `<x-button>`, `<x-card>`, `<x-modal>`, `<x-datatable>`, `<x-field>`, `<x-alert>`, `<x-icon>`, `<x-page-header>`, `<x-badge-tahap>`, `<x-badge-status>`
- Menu sidebar per peran: `app/View/Composers/SidebarComposer.php`
- JS umum (modal, konfirmasi, tooltip): `public/js/spi/app.js` · tema warna: `public/js/spi/tailwind.config.js`

### Data referensi (config)

- `config/spi.php`: tahun, label tahapan & status TL, metode audit, nilai awal pengaturan
- `config/spi_kategori.php`: kategori penugasan & isian khusus per kategori
- `config/spi_prosedur.php`: bank prosedur PKA (template butir 1.x & sheet KKP)

### Logika bisnis

`app/Services/Spi/`:
- `PenugasanService`: simpan penugasan
- `DokumenDefault`: isian otomatis Surat Tugas & PKA
- `DokumenData`: data dokumen
- `ExcelDokumen`: file Excel
- `Fmt`: format tanggal Indonesia
- `TindakLanjutExcel`: impor/ekspor Excel format Tindak Lanjut SPI (15 kolom)
- `WaktuTarget`: membaca teks "Waktu Pelaksanaan" menjadi tanggal target

## Hak akses

| Peran | Akses |
|---|---|
| SPI | semua menu, input & verifikasi |
| PIMPINAN | lihat dashboard, PKAT, TL, matriks, unduh dokumen |
| AUDITEE | Tindak Lanjut unitnya sendiri + Ajukan Konsultasi |

Pembatasan ada di middleware `spi.role:...` pada file route modul.
