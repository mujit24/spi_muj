<?php

namespace Database\Seeders;

use App\Models\Spi\Laporan;
use App\Models\Spi\NomorSpi;
use App\Models\Spi\Penugasan;
use App\Models\Spi\Rekomendasi;
use App\Models\Spi\TimAuditor;
use App\Models\Spi\Unit;
use App\Services\Spi\DokumenDefault;
use App\Services\Spi\Fmt;
use App\Services\Spi\WaktuTarget;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data ASLI SPI 2026 dari Google Sheets "DASHBOARD SPI 2026" → sheet "8. Nomor SPI":
 *  1. hapus penugasan dummy (uid bukan "ST…"), temuan TL tetap dipertahankan
 *  2. Register Nomor SPI (ST, PKA, LHA/LHR/LHE/LP/LAP, PEMB, KONF)
 *  3. Penugasan dari setiap Surat Tugas, Laporan dari setiap nomor laporan
 *  4. Hubungkan temuan TL ke laporan berdasarkan nama pemeriksaan
 * Aman dijalankan ulang.   php artisan db:seed --class=DataRealSpi2026Seeder
 */
class DataRealSpi2026Seeder extends Seeder
{
    /**
     * Penugasan dari Surat Tugas di register.
     * [ST, kategori, sumber, judul, unit, PKA, laporan utama (penentu selesai), detail khusus]
     */
    private const PENUGASAN = [
        ['002/ST/SPI/MUJ/I/2026', 'AK', 'PKAT', 'Pemeriksaan Kas dan Bank MUJ (Januari 2026)', 'KEU', null, '003/LHA/MUJ/SPI/I/2026', []],
        ['011/ST/SPI/MUJ/I/2026', 'AH', 'Non-PKAT', 'Joint Audit Internal SPI atas Transaksi Keuangan Perusahaan bersama Inspektorat Provinsi Jawa Barat', 'MUJ', null, null,
            ['dasar' => 'Permintaan pihak eksternal']],
        ['030/ST/WRP/IV/2026', 'AH', 'PKAT', 'Pendampingan Audit Eksternal (KAP) Tahun Buku 2025', 'MUJ', null, null, []],
        ['055/ST/SPI/MUJ/VIII/2026', 'AK', 'PKAT', 'Pemeriksaan Kas dan Bank MUJ (Agustus 2026)', 'KEU', '056/PKA/SPI/MUJ/VIII/2026', '067/LHA/SPI/MUJ/X/2026', []],
        ['057/ST/SPI/MUJ/VIII/2026', 'AO', 'PKAT', 'Pemeriksaan Penghapusan Aset dan Aset VSP MUJ', 'SDM', '058/PKA/SPI/MUJ/VIII/2026', '068/LHA/SPI/MUJ/X/2026', []],
        ['059/ST/SPI/MUJ/VIII/2026', 'EV', 'PKAT', 'Evaluasi Sistem Pengendalian Internal MUJ', 'MUJ', '060/PKA/SPI/MUJ/VIII/2026', '069/LHE/SPI/MUJ/X/2026',
            ['aspek' => 'Efektivitas Pengendalian Intern (ICOFR)']],
        ['061/ST/SPI/MUJ/IX/2026', 'RV', 'PKAT', 'Reviu Laporan Keuangan Semester I 2026 MUJ', 'KEU', '062/PKA/SPI/MUJ/IX/2026', '070/LHR/SPI/MUJ/X/2026',
            ['dokumen' => 'Laporan Keuangan', 'periodeDok' => 'Semester I 2026']],
        ['063/ST/SPI/MUJ/IX/2026', 'EV', 'PKAT', 'Evaluasi Manajemen Risiko MUJ', 'SEKPER', '064/PKA/SPI/MUJ/IX/2026', '071/LHE/SPI/MUJ/X/2026',
            ['aspek' => 'Penerapan Manajemen Risiko']],
        ['065/ST/SPI/MUJ/IX/2026', 'EV', 'PKAT', 'Evaluasi Good Corporate Governance (GCG) MUJ', 'SEKPER', '066/PKA/SPI/MUJ/IX/2026', '072/LHE/SPI/MUJ/X/2026',
            ['aspek' => 'Penerapan GCG']],
        ['074/ST/SPI/MUJ/X/2026', 'AH', 'Non-PKAT', 'Pemeriksaan Truba dan TMS MUJI', 'MUJI', '077.1/PKA/SPI/MUJ/X/2026', null,
            ['dasar' => 'Disposisi Direksi', 'noDasar' => '372.E/S.Perm/DIR/MUJI/IX/2026']],
        ['076/ST/SPI/MUJ/X/2026', 'AH', 'Non-PKAT', 'Audit Internal atas Kerja Sama KSO MUJI-CSA dan Truba', 'MUJI', '077.2/PKA/SPI/MUJ/X/2026', null,
            ['dasar' => 'Disposisi Direksi']],
    ];

    /** Laporan: [nomor, unit auditee, ST sumber, judul (opsional; default = keterangan register), status] */
    private const LAPORAN = [
        ['003/LHA/MUJ/SPI/I/2026', 'KEU', '002/ST/SPI/MUJ/I/2026', null, 'Terbit'],
        ['035/LP/SPI/IV/2026', 'MUJI', null, null, 'Terbit'],
        ['038/LP/SPI/IV/2026', null, null, null, 'Terbit'],
        ['045/LHR/MUJ ONWJ/SPI/V/2026', 'ONWJ', null, null, 'Terbit'],
        ['046/LHR/MUJI/SPI/V/2026', 'MUJI', null, null, 'Terbit'],
        ['067/LHA/SPI/MUJ/X/2026', 'KEU', '055/ST/SPI/MUJ/VIII/2026', null, 'Terbit'],
        ['068/LHA/SPI/MUJ/X/2026', 'SDM', '057/ST/SPI/MUJ/VIII/2026', null, 'Terbit'],
        ['069/LHE/SPI/MUJ/X/2026', 'MUJ', '059/ST/SPI/MUJ/VIII/2026', null, 'Terbit'],
        ['070/LHR/SPI/MUJ/X/2026', 'KEU', '061/ST/SPI/MUJ/IX/2026', null, 'Terbit'],
        ['071/LHE/SPI/MUJ/X/2026', 'SEKPER', '063/ST/SPI/MUJ/IX/2026', null, 'Terbit'],
        ['072/LHE/SPI/MUJ/X/2026', 'SEKPER', '065/ST/SPI/MUJ/IX/2026', null, 'Terbit'],
        ['073/LHE/SPI/MUJ/X/2026', 'MUJ', '059/ST/SPI/MUJ/VIII/2026', null, 'Tidak Dibuat'],
        ['075/LAP/SPI/MUJ/X/2026', 'MUJ', null, null, 'Terbit'],
        ['078/LHE/SPI/MUJ/X/2026', 'MUJ', null, null, 'Terbit'],
    ];

    /** Temuan TL (kolom "Pemeriksaan") → laporan sumber */
    private const TEMUAN_KE_LAPORAN = [
        'Pemerikasaan Kas & Bank' => '067/LHA/SPI/MUJ/X/2026',
        'Pemeriksaan Kas & Bank' => '067/LHA/SPI/MUJ/X/2026',
        'Reviu Laporan Keuangan' => '070/LHR/SPI/MUJ/X/2026',
        'Pemeriksaan Aset' => '068/LHA/SPI/MUJ/X/2026',
        'Pemeriksaan Pengembalian Asset Program VSP' => '068/LHA/SPI/MUJ/X/2026',
        'Evaluasi Sistem Pengendalian Internal' => '069/LHE/SPI/MUJ/X/2026',
        'Evaluasi Manajemen Risiko' => '071/LHE/SPI/MUJ/X/2026',
        'Evaluasi GCG' => '072/LHE/SPI/MUJ/X/2026',
    ];

    public function run(): void
    {
        $reg = json_decode(file_get_contents(__DIR__.'/data/register_spi_2026.json'), true)['rows'];
        $reg = collect($reg)->keyBy(fn ($r) => $r[0]);

        DB::transaction(function () use ($reg) {
            // 0. unit holding untuk penugasan lintas divisi PT MUJ
            Unit::query()->updateOrCreate(['code' => 'MUJ'], ['name' => 'PT Migas Utama Jabar (Holding)', 'type' => 'Holding', 'aktif' => true]);

            // 1. hapus penugasan dummy — temuan TL dilepas dulu agar tidak ikut terhapus
            $dummy = Penugasan::query()->where('uid', 'not like', 'ST%')->pluck('id');
            Rekomendasi::query()->whereIn('penugasan_id', $dummy)->update(['penugasan_id' => null]);
            $hapus = Penugasan::query()->whereIn('id', $dummy)->delete();
            $this->command?->info("Penugasan dummy dihapus: $hapus");

            // 2. register nomor
            foreach ($reg as [$nomor, $tgl, $entitas, $ket, $status]) {
                NomorSpi::query()->updateOrCreate(['nomor' => $nomor], [
                    'kategori' => NomorSpi::urai($nomor)[2],
                    'tanggal' => WaktuTarget::baca($tgl)?->toDateString(),
                    'entitas' => trim($entitas),
                    'keterangan' => trim($ket),
                    'status' => $status ?: null,
                ]);
            }
            $this->command?->info('Register Nomor SPI: '.$reg->count().' nomor');

            // 3. penugasan dari surat tugas
            $ketua = TimAuditor::query()->where('kode', 'T2')->first() ?? TimAuditor::query()->where('is_kepala', false)->orderBy('id')->first();
            $tglLap = fn (?string $no) => $no && $reg->has($no) ? WaktuTarget::baca($reg[$no][1]) : null;
            $urutKode = [];
            foreach (self::PENUGASAN as $i => [$st, $kat, $sumber, $judul, $unit, $pka, $lapUtama, $det]) {
                [$urut] = NomorSpi::urai($st);
                $mulai = WaktuTarget::baca($reg[$st][1]);
                $selesai = $tglLap($lapUtama) ?? $mulai->copy()->addMonth();
                $ctx = ['kat' => $kat, 'judul' => $judul, 'unit' => $unit, 'mulai' => $mulai->toDateString(), 'selesai' => $selesai->toDateString(), 'det' => $det];
                $S = DokumenDefault::st($ctx);
                $P = $pka ? DokumenDefault::pka($ctx) : null;
                $prefix = ($sumber === 'PKAT' ? 'PKAT-' : 'NP-').$kat;
                $urutKode[$prefix] = ($urutKode[$prefix] ?? 0) + 1;

                $p = Penugasan::query()->updateOrCreate(['uid' => 'ST'.str_pad((string) $urut, 3, '0', STR_PAD_LEFT)], [
                    'kode' => $prefix.'-'.str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT).'/'.config('spi.tahun'),
                    'kategori' => $kat, 'sumber' => $sumber, 'judul' => $judul, 'unit_code' => $unit,
                    'tahun' => config('spi.tahun'), 'triwulan' => intdiv($mulai->month - 1, 3) + 1,
                    'mulai' => $mulai, 'selesai' => $selesai, 'real_selesai' => $lapUtama ? $selesai : null,
                    'ketua_id' => $ketua?->id, 'hp' => Fmt::hariKerja($mulai, $selesai),
                    'tahap' => $lapUtama ? 'SELESAI' : 'LAKSANA',
                    'no_laporan' => $lapUtama,
                    'detail' => $det,
                    'st_no' => $st, 'st_tgl' => $mulai, 'st_dasar' => $S['dasar'], 'st_maksud' => $S['maksud'], 'st_hari' => $S['hari'],
                    'pka_no' => $pka, 'pka_tgl' => $pka ? WaktuTarget::baca($reg[$pka][1]) : null,
                    'pka_template' => $P['tpl'] ?? null, 'pka_lingkup' => $P ? $judul : null, 'pka_tujuan' => $P['tujuan'] ?? null,
                    'pka_kriteria' => $P['kriteria'] ?? null, 'pka_metode' => $P['metode'] ?? null,
                ]);
                if ($P && ! $p->prosedur()->exists()) {
                    foreach ($P['prosedur'] as $j => $x) {
                        $p->prosedur()->create(['urutan' => $j + 1, 'judul' => $x['judul'], 'uraian' => $x['uraian'], 'langkah' => $x['langkah']]);
                    }
                }
                NomorSpi::query()->whereIn('nomor', array_filter([$st, $pka]))->update(['penugasan_id' => $p->id]);
            }
            $this->command?->info('Penugasan dari Surat Tugas: '.count(self::PENUGASAN));

            // 4. laporan
            $penByST = Penugasan::query()->pluck('id', 'st_no');
            foreach (self::LAPORAN as [$nomor, $unit, $st, $judul, $status]) {
                Laporan::query()->updateOrCreate(['nomor' => $nomor], [
                    'jenis' => NomorSpi::urai($nomor)[2],
                    'tanggal' => WaktuTarget::baca($reg[$nomor][1]),
                    'judul' => $judul ?? $reg[$nomor][3],
                    'entitas' => trim($reg[$nomor][2]),
                    'unit_code' => $unit,
                    'penugasan_id' => $st ? $penByST[$st] ?? null : null,
                    'status' => $status,
                    'tahun' => config('spi.tahun'),
                ]);
            }
            $this->command?->info('Laporan: '.count(self::LAPORAN));

            // 5. temuan TL → laporan & penugasan
            $lap = Laporan::query()->get()->keyBy('nomor');
            $terhubung = 0;
            foreach (Rekomendasi::query()->whereNull('laporan_id')->whereNotNull('pemeriksaan')->get() as $r) {
                foreach (self::TEMUAN_KE_LAPORAN as $awalan => $nomor) {
                    if (str_starts_with(trim($r->pemeriksaan), $awalan) && $l = $lap->get($nomor)) {
                        $r->update(['laporan_id' => $l->id, 'penugasan_id' => $l->penugasan_id, 'no_laporan' => $l->nomor]);
                        $terhubung++;
                        break;
                    }
                }
            }
            $this->command?->info("Temuan TL terhubung ke laporan: $terhubung");
        });
    }
}
