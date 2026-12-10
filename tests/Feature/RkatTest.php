<?php

namespace Tests\Feature;

use App\Models\Spi\Rkat;
use App\Models\Spi\RkatBaris;
use App\Models\Spi\RkatRealisasi;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RkatSpi2027Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** RKAT SPI MUJ Group: penyusunan, realisasi bulanan, laporan bulanan, filter entitas, hak akses. */
class RkatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-03-15 09:00:00');
        $this->seed(MasterDataSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function user(string $u): User
    {
        return User::where('username', $u)->firstOrFail();
    }

    /** Kegiatan contoh: Holding 2 kegiatan (Semester I & II), MUJI 1 (Semester I), ENM 4 % (sepanjang tahun). */
    private function buatKegiatan(): Rkat
    {
        $this->actingAs($this->user('spi'))->post(route('rkat.store'), [
            'tahun' => 2027, 'no' => '3', 'nama_risiko' => 'Keuangan', 'nama_kegiatan' => 'Pemeriksaan Kas dan Bank',
            'tujuan' => 'Menilai pengelolaan kas', 'output' => 'Laporan Pemeriksaan Kas',
            'baris' => [
                ['entitas' => 'HOLDING', 'auditee' => 'MUJ dan MUJ ONWJ', 'pic' => 'SPI MUJ', 'anggaran' => 200000, 'durasi_hari' => 20, 'waktu' => 'Semester I dan Semester II', 'satuan' => 'Kegiatan', 'target' => 2],
                ['entitas' => 'MUJI', 'auditee' => 'MUJI', 'pic' => 'SPI MUJI', 'anggaran_ket' => 'RKA MUJI', 'durasi_hari' => 10, 'waktu' => 'Semester I', 'satuan' => 'Kegiatan', 'target' => 1],
                ['entitas' => 'ENM', 'auditee' => 'ENM', 'pic' => 'SPI ENM', 'waktu' => 'Sepanjang Tahun', 'satuan' => '% Berdasarkan Permintaan', 'target' => 100],
                ['entitas' => 'ENM', 'auditee' => '', 'pic' => ''],   // baris kosong diabaikan
            ],
        ])->assertRedirect(route('rkat.index', ['tahun' => 2027]));

        return Rkat::latest('id')->firstOrFail();
    }

    public function test_susun_kegiatan_rkat_dengan_baris_per_entitas_dan_bulan_dari_waktu(): void
    {
        $k = $this->buatKegiatan();
        $this->assertCount(3, $k->baris);
        [$h, $m, $e] = $k->baris->all();
        $this->assertSame([1, 12], [$h->bulan_mulai, $h->bulan_selesai]);
        $this->assertSame([1, 6], [$m->bulan_mulai, $m->bulan_selesai]);
        $this->assertTrue($e->persen());

        // rencana kumulatif: 2 kegiatan setahun → 0 s.d. Mei, 1 s.d. Juni, 2 s.d. Desember
        $this->assertSame([0.0, 1.0, 2.0], [$h->targetSampai(5), $h->targetSampai(6), $h->targetSampai(12)]);

        // ubah: hapus baris ENM, ubah target MUJI
        $this->put(route('rkat.update', $k), [
            'tahun' => 2027, 'nama_kegiatan' => 'Pemeriksaan Kas dan Bank',
            'baris' => [
                ['id' => $h->id, 'entitas' => 'HOLDING', 'auditee' => 'MUJ', 'pic' => 'SPI MUJ', 'waktu' => 'Semester II', 'target' => 1],
                ['id' => $m->id, 'entitas' => 'MUJI', 'auditee' => 'MUJI', 'pic' => 'SPI MUJI', 'waktu' => 'Semester I', 'target' => 3],
            ],
        ])->assertRedirect();
        $k->refresh()->load('baris');
        $this->assertCount(2, $k->baris);
        $this->assertSame([7, 12], [$k->baris[0]->bulan_mulai, $k->baris[0]->bulan_selesai], 'bulan ditebak ulang dari waktu bila tidak dipilih');
        $this->assertEquals(3, $k->baris[1]->target);
    }

    public function test_target_sampai_setiap_triwulan(): void
    {
        $b = new RkatBaris(['target' => 4, 'bulan_mulai' => 1, 'bulan_selesai' => 12, 'satuan' => 'Kegiatan']);
        $this->assertEquals([0, 1, 1, 2, 4], [$b->targetSampai(2), $b->targetSampai(3), $b->targetSampai(5), $b->targetSampai(6), $b->targetSampai(12)]);
    }

    public function test_simpan_realisasi_bulanan_dan_capaian_kumulatif(): void
    {
        $k = $this->buatKegiatan();
        [$h, $m, $e] = $k->baris->all();

        $this->post(route('rkat.realisasi.simpan'), ['tahun' => 2027, 'bulan' => 2, 'entitas' => 'GROUP', 'r' => [
            $h->id => ['jumlah' => 1, 'status' => '', 'keterangan' => 'Cash opname kantor pusat', 'link' => 'https://drive.google.com/open?id=ABCDEFGHIJKLMN'],
            $e->id => ['jumlah' => 40, 'status' => 'BERJALAN'],
            $m->id => ['jumlah' => '', 'status' => '', 'keterangan' => ''],
        ]])->assertRedirect(route('rkat.realisasi', ['tahun' => 2027, 'bulan' => 2, 'entitas' => 'GROUP']))
            ->assertSessionHas('success', 'Realisasi Februari 2027: 2 baris tersimpan.');

        $this->assertSame(2, RkatRealisasi::count(), 'baris kosong tidak disimpan');
        $r = RkatRealisasi::where('baris_id', $h->id)->first();
        $this->assertSame('BERJALAN', $r->status, 'status kosong + ada angka → Berjalan');
        $this->assertSame('https://drive.google.com/file/d/ABCDEFGHIJKLMN/view', $r->link);

        $this->post(route('rkat.realisasi.simpan'), ['tahun' => 2027, 'bulan' => 3, 'entitas' => 'ENM', 'r' => [$e->id => ['jumlah' => 75, 'status' => 'BERJALAN']]]);

        $h = $h->fresh('realisasi');
        $e = $e->fresh('realisasi');
        $this->assertEquals(1, $h->realisasiSampai(3));
        $this->assertSame(50, $h->capaian(3));
        $this->assertEquals(75, $e->realisasiSampai(3), 'satuan %: posisi terakhir, bukan dijumlah');
        $this->assertEquals(40, $e->realisasiSampai(2));
        $this->assertTrue($m->fresh('realisasi')->tertinggal(6), 'MUJI Semester I belum ada realisasi s.d. Juni');

        // kosongkan isian Februari Holding → realisasi dihapus
        $this->post(route('rkat.realisasi.simpan'), ['tahun' => 2027, 'bulan' => 2, 'entitas' => 'HOLDING', 'r' => [$h->id => ['jumlah' => '', 'status' => 'BELUM']]]);
        $this->assertSame(0, RkatRealisasi::where('baris_id', $h->id)->count());

        // capai target → status Selesai
        $this->post(route('rkat.realisasi.simpan'), ['tahun' => 2027, 'bulan' => 3, 'entitas' => 'MUJI', 'r' => [$m->id => ['jumlah' => 1]]]);
        $this->assertSame('SELESAI', $m->fresh('realisasi')->statusSampai(3));
    }

    public function test_halaman_rkat_filter_entitas_dan_seeder_sheet(): void
    {
        if (! is_file(database_path('seeders/data/rkat_spi_2027.json'))) {
            $this->markTestSkipped('data RKAT asli tidak tersedia');
        }
        $this->seed(RkatSpi2027Seeder::class);
        $this->seed(RkatSpi2027Seeder::class);   // idempoten
        $this->assertSame(15, Rkat::where('tahun', 2027)->count());
        $this->assertSame(39, RkatBaris::count());
        $this->assertSame(15, RkatBaris::where('entitas', 'HOLDING')->count());

        $this->actingAs($this->user('spi'));
        $this->get(route('rkat.index'))->assertOk()
            ->assertSee('RKAT SPI MUJ Group 2027')->assertSee('Reviu Laporan Triwulan SPI AP')->assertSee('RKA MUJI')
            ->assertSee('Rp 31.300.000', false);

        $enm = $this->get(route('rkat.index', ['entitas' => 'ENM']))->assertOk()->assertSee('RKAT SPI ENM 2027')->getContent();
        $this->assertStringNotContainsString('Reviu TJSL', $enm, 'kegiatan tanpa baris ENM tidak tampil');

        $this->get(route('rkat.index', ['entitas' => 'HOLDING']))->assertOk()->assertSee('Reviu TJSL');
        $this->get(route('rkat.realisasi', ['entitas' => 'MUJI', 'bulan' => 3]))->assertOk()->assertSee('Simpan realisasi Maret');
        $this->get(route('rkat.create'))->assertOk();
        $this->get(route('rkat.edit', Rkat::first()))->assertOk()->assertSee('Reviu/Pemeriksaan Kegiatan Bisnis');
    }

    public function test_laporan_bulanan_narasi_dan_unduhan(): void
    {
        $k = $this->buatKegiatan();
        [$h] = $k->baris->all();
        $this->post(route('rkat.realisasi.simpan'), ['tahun' => 2027, 'bulan' => 3, 'entitas' => 'GROUP', 'r' => [$h->id => ['jumlah' => 1, 'keterangan' => 'LHP Kas Q1']]]);

        $this->get(route('rkat.laporan', ['tahun' => 2027, 'bulan' => 3]))->assertOk()
            ->assertSee('LAPORAN BULANAN PELAKSANAAN RKAT')->assertSee('Posisi s.d. Maret 2027')
            ->assertSee('Dari 3 rencana kegiatan')->assertSee('LHP Kas Q1')->assertSee('Yenry Darles');

        $this->get(route('rkat.laporan', ['tahun' => 2027, 'bulan' => 3, 'entitas' => 'MUJI']))->assertOk()
            ->assertSee('SATUAN PENGAWAS INTERNAL MUJI')->assertSee('Kepala SPI MUJI')->assertDontSee('LHP Kas Q1');

        $this->post(route('rkat.laporan.simpan'), ['tahun' => 2027, 'bulan' => 3, 'entitas' => 'MUJI', 'kendala' => 'Auditor MUJI cuti.', 'ttd_nama' => 'Kepala SPI AP'])
            ->assertRedirect(route('rkat.laporan', ['tahun' => 2027, 'bulan' => 3, 'entitas' => 'MUJI']));
        $this->get(route('rkat.laporan', ['tahun' => 2027, 'bulan' => 3, 'entitas' => 'MUJI']))->assertSee('Auditor MUJI cuti.')->assertSee('Kepala SPI AP');

        foreach (['pdf' => 'application/pdf', 'xlsx' => 'spreadsheetml'] as $fmt => $mime) {
            $r = $this->get(route('rkat.laporan.unduh', ['format' => $fmt, 'tahun' => 2027, 'bulan' => 3, 'entitas' => 'GROUP']))->assertOk();
            $this->assertStringContainsString($mime, $r->headers->get('content-type'));
            $this->assertStringContainsString('Laporan Bulanan RKAT SPI MUJ Group Maret 2027.'.$fmt, $r->headers->get('content-disposition'));
            $r = $this->get(route('rkat.unduh', ['format' => $fmt, 'tahun' => 2027, 'entitas' => 'HOLDING']))->assertOk();
            $this->assertStringContainsString('RKAT SPI MUJ Holding 2027.'.$fmt, $r->headers->get('content-disposition'));
        }
    }

    public function test_hak_akses(): void
    {
        $k = $this->buatKegiatan();
        $this->actingAs($this->user('pimpinan'));
        $this->get(route('rkat.index', ['tahun' => 2027]))->assertOk()->assertSee('Pemeriksaan Kas dan Bank')->assertDontSee('Tambah kegiatan');
        $this->get(route('rkat.realisasi', ['tahun' => 2027]))->assertOk()->assertDontSee('Simpan realisasi');
        $this->get(route('rkat.laporan', ['tahun' => 2027]))->assertOk()->assertDontSee('Simpan narasi');
        $this->get(route('rkat.edit', $k))->assertForbidden();
        $this->actingAs($this->user('enm'));
        $this->get(route('rkat.index'))->assertForbidden();
        $this->post(route('rkat.realisasi.simpan'), ['tahun' => 2027, 'bulan' => 1, 'entitas' => 'GROUP'])->assertForbidden();
    }
}
