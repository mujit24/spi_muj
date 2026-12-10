<?php

namespace Tests\Feature;

use App\Models\Spi\Laporan;
use App\Models\Spi\NomorSpi;
use App\Models\Spi\Penugasan;
use App\Models\Spi\Rekomendasi;
use App\Models\User;
use App\Services\Spi\Fmt;
use Database\Seeders\DataRealSpi2026Seeder;
use Database\Seeders\DemoPenugasanSeeder;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\TindakLanjutSpi2026Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Data asli (sheet "8. Nomor SPI"), modul Laporan & Register Nomor SPI. */
class LaporanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // kondisi seperti server: master + dummy + TL asli, lalu data asli menggantikan dummy
        $this->seed([MasterDataSeeder::class, DemoPenugasanSeeder::class, TindakLanjutSpi2026Seeder::class, DataRealSpi2026Seeder::class]);
    }

    private function spi(): User
    {
        return User::where('username', 'spi')->firstOrFail();
    }

    public function test_data_asli_menggantikan_dummy(): void
    {
        $this->assertSame(0, Penugasan::where('uid', 'not like', 'ST%')->count(), 'penugasan dummy terhapus');
        $this->assertSame(11, Penugasan::count());
        $this->assertSame(14, Laporan::count());
        $this->assertSame(48, NomorSpi::count());
        $this->assertSame(58, Rekomendasi::whereNotNull('no_urut')->count(), 'temuan TL asli tetap ada');
        $this->assertSame(80, NomorSpi::terakhir());

        // ST 055 → PKA 056 → LHA 067, penugasan selesai
        $p = Penugasan::where('st_no', '055/ST/SPI/MUJ/VIII/2026')->firstOrFail();
        $this->assertSame('056/PKA/SPI/MUJ/VIII/2026', $p->pka_no);
        $this->assertSame('SELESAI', $p->tahap);
        $this->assertSame(['067/LHA/SPI/MUJ/X/2026'], $p->laporan->pluck('nomor')->all());
        $this->assertTrue($p->prosedur()->exists());

        // Evaluasi SPI punya dua laporan (069 terbit, 073 tidak dibuat)
        $spi = Penugasan::where('st_no', '059/ST/SPI/MUJ/VIII/2026')->firstOrFail();
        $this->assertEqualsCanonicalizing(['069/LHE/SPI/MUJ/X/2026', '073/LHE/SPI/MUJ/X/2026'], $spi->laporan->pluck('nomor')->all());

        // temuan terhubung ke laporan sesuai nama pemeriksaan
        $this->assertTrue(Laporan::where('nomor', '067/LHA/SPI/MUJ/X/2026')->first()->rekomendasi()->exists());
        $gcg = Rekomendasi::where('pemeriksaan', 'like', 'Evaluasi GCG%')->first();
        $this->assertSame('072/LHE/SPI/MUJ/X/2026', $gcg->nomorLaporan());
        $this->assertSame(0, Rekomendasi::whereNotNull('no_urut')->whereNull('laporan_id')->count(), 'semua 58 temuan punya laporan');

        // dijalankan ulang tidak dobel
        $this->seed(DataRealSpi2026Seeder::class);
        $this->assertSame(11, Penugasan::count());
        $this->assertSame(14, Laporan::count());
    }

    public function test_halaman_laporan_dan_register(): void
    {
        $this->actingAs($this->spi());
        $l = Laporan::where('nomor', '068/LHA/SPI/MUJ/X/2026')->firstOrFail();
        foreach ([
            route('laporan.index') => 'Laporan Hasil Pengawasan',
            route('laporan.index', ['jenis' => 'LHE']) => '069/LHE/SPI/MUJ/X/2026',
            route('laporan.show', $l) => 'Penghapusan Aset',
            route('laporan.create') => 'Tambah Laporan',
            route('laporan.edit', $l) => 'Ubah laporan',
            route('nomor.index') => '081',
            route('nomor.index', ['kategori' => 'KONF']) => '080/KONF/SPI/MUJ/XI/2026',
            route('nomor.create') => '081/PEMB/SPI/MUJ',
            route('penugasan.show', $l->penugasan) => '068/LHA/SPI/MUJ/X/2026',
            route('rkat.pkat', ['tahun' => 2026]) => 'PKAT-AK-04/2026',
            route('rkat.pkat', ['tahun' => 2026, 'q' => $l->penugasan->kode]) => $l->nomor,
            route('tindak-lanjut.index', ['q' => '067/LHA']) => '067/LHA/SPI/MUJ/X/2026',
            route('pengaturan.index') => 'Register Nomor SPI',
        ] as $url => $teks) {
            $this->get($url)->assertOk()->assertSee($teks, false);
        }

        $this->actingAs(User::where('username', 'pimpinan')->first());
        $this->get(route('laporan.index'))->assertOk();
        $this->get(route('laporan.create'))->assertForbidden();
        $this->actingAs(User::where('username', 'keu')->first());
        $this->get(route('laporan.index'))->assertForbidden();
    }

    public function test_tambah_laporan_dari_surat_tugas_tercatat_di_register(): void
    {
        $this->actingAs($this->spi());
        $p = Penugasan::where('st_no', '074/ST/SPI/MUJ/X/2026')->firstOrFail();
        $this->get(route('laporan.create', ['penugasan' => $p->id]))->assertOk()->assertSee($p->judul);

        $this->post(route('laporan.store'), [
            'nomor' => '081/LHA/SPI/MUJ/XI/2026', 'jenis' => 'LHA', 'tanggal' => '2026-11-27',
            'judul' => 'LHA Pemeriksaan Truba dan TMS MUJI', 'entitas' => 'MUJI', 'unit_code' => 'MUJI',
            'penugasan_id' => $p->id, 'status' => 'Terbit', 'link' => 'https://drive.google.com/x',
        ])->assertRedirect();

        $l = Laporan::where('nomor', '081/LHA/SPI/MUJ/XI/2026')->firstOrFail();
        $this->assertDatabaseHas('spi_nomor', ['nomor' => '081/LHA/SPI/MUJ/XI/2026', 'kategori' => 'LHA', 'penugasan_id' => $p->id]);
        $p->refresh();
        $this->assertSame('SELESAI', $p->tahap);
        $this->assertSame('081/LHA/SPI/MUJ/XI/2026', $p->no_laporan);
        $this->assertSame(82, NomorSpi::berikutnya());

        // nomor dobel ditolak
        $this->from(route('laporan.create'))->post(route('laporan.store'), [
            'nomor' => '081/LHA/SPI/MUJ/XI/2026', 'jenis' => 'LHA', 'judul' => 'x', 'status' => 'Terbit',
        ])->assertSessionHasErrors('nomor');

        // temuan baru dari laporan → penugasan & no. laporan ikut
        $this->get(route('tindak-lanjut.create', ['laporan' => $l->id]))->assertOk()->assertSee('081/LHA/SPI/MUJ/XI/2026');
        $this->post(route('tindak-lanjut.store'), [
            'unit_code' => 'MUJI', 'laporan_id' => $l->id, 'temuan' => 'Kontrak belum lengkap. Detail.', 'rekomendasi' => 'Lengkapi kontrak',
        ])->assertRedirect();
        $r = Rekomendasi::where('temuan', 'Kontrak belum lengkap. Detail.')->firstOrFail();
        $this->assertSame($p->id, $r->penugasan_id);
        $this->assertSame('081/LHA/SPI/MUJ/XI/2026', $r->nomorLaporan());

        $this->put(route('laporan.update', $l), ['nomor' => $l->nomor, 'jenis' => 'LHA', 'judul' => 'LHA Truba (rev)', 'status' => 'Terbit', 'penugasan_id' => $p->id])->assertRedirect();
        $this->assertSame('LHA Truba (rev)', $l->fresh()->judul);
        $this->delete(route('laporan.destroy', $l))->assertRedirect(route('laporan.index'));
        $this->assertNull($r->fresh()->laporan_id);
    }

    public function test_link_laporan_google_drive_dirapikan_dan_tombol_lihat_terbuka_di_tab_baru(): void
    {
        $this->assertSame('https://drive.google.com/file/d/1AbCdEfGhIjK_lm-NoP/view',
            Laporan::rapikanLink('https://drive.google.com/open?id=1AbCdEfGhIjK_lm-NoP&usp=drive_fs'));
        $this->assertSame('https://drive.google.com/file/d/1AbCdEfGhIjK_lm-NoP/view',
            Laporan::rapikanLink('https://drive.google.com/file/d/1AbCdEfGhIjK_lm-NoP/edit?usp=sharing'));
        $this->assertSame('https://drive.google.com/drive/folders/1Folder123456',
            Laporan::rapikanLink('https://drive.google.com/drive/folders/1Folder123456'));
        $this->assertSame('https://docs.google.com/document/d/1Doc1234567/edit',
            Laporan::rapikanLink('https://docs.google.com/document/d/1Doc1234567/edit'));

        $this->actingAs($this->spi());
        $l = Laporan::where('nomor', '067/LHA/SPI/MUJ/X/2026')->firstOrFail();
        $this->put(route('laporan.update', $l), ['nomor' => $l->nomor, 'jenis' => 'LHA', 'judul' => $l->judul, 'status' => 'Terbit',
            'penugasan_id' => $l->penugasan_id, 'link' => 'https://drive.google.com/open?id=1LhaKasBank0067xyz&usp=drive_fs'])->assertRedirect();
        $this->assertSame('https://drive.google.com/file/d/1LhaKasBank0067xyz/view', $l->fresh()->link);

        // tombol Lihat: <a href="link Drive" … target="_blank" rel="noopener"> (urutan atribut bebas)
        $tombol = '#<a href="https://drive\.google\.com/file/d/1LhaKasBank0067xyz/view"[^>]*target="_blank"[^>]*rel="noopener"#';
        $this->assertMatchesRegularExpression($tombol, $this->get(route('laporan.index'))->assertOk()->getContent());
        $this->assertMatchesRegularExpression($tombol, $this->get(route('laporan.show', $l))->assertOk()->getContent());
        $this->assertMatchesRegularExpression($tombol, $this->get(route('penugasan.show', $l->penugasan))->assertOk()->getContent());
        // link juga tampil di Register Nomor dan tab PKAT & Laporan (RKAT MUJ Group)
        $this->assertMatchesRegularExpression($tombol, $this->get(route('nomor.index'))->assertOk()->getContent());
        $this->assertMatchesRegularExpression($tombol, $this->get(route('rkat.pkat', ['tahun' => 2026]))->assertOk()->getContent());
        $this->assertMatchesRegularExpression($tombol, $this->get(route('rkat.pkat', ['tahun' => 2026, 'entitas' => 'HOLDING']))->assertOk()->getContent());
        $temuan = $l->rekomendasi()->firstOrFail();
        $this->assertMatchesRegularExpression($tombol, $this->get(route('tindak-lanjut.show', $temuan))->assertOk()->getContent());

        // auditee juga bisa membuka laporan dari temuannya
        $this->actingAs(User::where('username', 'keu')->first());
        $html = $this->get(route('tindak-lanjut.show', $temuan))->assertOk()->assertDontSee('detail laporan')->getContent();
        $this->assertMatchesRegularExpression($tombol, $html);

        // bukan alamat lengkap → ditolak
        $this->actingAs($this->spi());
        $this->from(route('laporan.edit', $l))->put(route('laporan.update', $l), ['nomor' => $l->nomor, 'jenis' => 'LHA', 'judul' => $l->judul, 'status' => 'Terbit', 'link' => 'drive.google.com/abc'])
            ->assertSessionHasErrors('link');
    }

    public function test_register_catat_surat_dan_penugasan_baru_pakai_nomor_berikutnya(): void
    {
        $this->actingAs($this->spi());
        $this->post(route('nomor.store'), ['nomor' => '081/PEMB/SPI/MUJ/XI/2026', 'kategori' => 'PEMB', 'tanggal' => '2026-11-27', 'entitas' => 'MUJ', 'keterangan' => 'Pemberitahuan LHA'])
            ->assertRedirect(route('nomor.index'));
        // form baru: 082, kode & romawi mengikuti kategori/tanggal, JS penyusun nomor terpasang
        $this->get(route('nomor.create'))->assertOk()
            ->assertSee('value="082/PEMB/SPI/MUJ/'.Fmt::romawi(today()).'/'.today()->year.'"', false)
            ->assertSee('data-nomor-auto', false)->assertSee('data-kat="#f_kategori"', false)->assertSee('data-urut="082"', false);
        $this->post(route('nomor.store'), ['nomor' => 'tanpa-angka', 'kategori' => 'PEMB'])->assertSessionHasErrors('nomor');
        // angka urut 081 sudah terpakai walau kodenya beda → ditolak, disarankan 082
        $this->post(route('nomor.store'), ['nomor' => '081/LHE/SPI/MUJ/XII/2026', 'kategori' => 'LHE'])
            ->assertSessionHasErrors(['nomor' => 'Angka urut 081 sudah dipakai (081/PEMB/SPI/MUJ/XI/2026). Nomor berikutnya: 082.']);

        $n = NomorSpi::where('nomor', '081/PEMB/SPI/MUJ/XI/2026')->firstOrFail();
        $this->assertSame(81, $n->urut);
        $this->get(route('nomor.edit', $n))->assertOk();
        $this->put(route('nomor.update', $n), ['nomor' => $n->nomor, 'kategori' => 'PEMB', 'keterangan' => 'diubah'])->assertRedirect();
        $this->assertSame('diubah', $n->fresh()->keterangan);

        // form penugasan baru menyarankan 082/ST & 083/PKA
        $this->get(route('penugasan.create'))->assertOk()->assertSee('082/ST/SPI/MUJ/', false)->assertSee('083/PKA/SPI/MUJ/', false);

        $this->delete(route('nomor.destroy', $n))->assertRedirect();
        $this->assertSame(81, NomorSpi::berikutnya());
    }
}
