<?php

namespace Tests\Feature;

use App\Models\Spi\Penugasan;
use App\Models\Spi\Rekomendasi;
use App\Models\User;
use Database\Seeders\RekomendasiSeeder;
use Database\Seeders\SpiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpiPenugasanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([SpiSeeder::class, RekomendasiSeeder::class]);
    }

    private function user(string $u): User
    {
        return User::where('username', $u)->firstOrFail();
    }

    /** Isian form penugasan seperti dikirim browser (textarea per baris). */
    private function form(array $override = []): array
    {
        return array_replace([
            'kat' => 'AO', 'sumber' => 'PKAT', 'judul' => 'Audit Operasional Pengelolaan Gudang',
            'unit' => 'SDM', 'tw' => 4, 'mulai' => '2026-11-02', 'selesai' => '2026-11-27',
            'ketua' => 'T2', 'anggota' => ['T3'], 'hp' => 40, 'tahap' => 'RENCANA', 'no_laporan' => '',
            'det' => ['sasaran' => 'Menilai pengendalian gudang', 'lingkup' => 'Persediaan', 'periodeObj' => '2025', 'risiko' => 'Sedang'],
            'st_no' => '', 'st_tgl' => '', 'st_dasar' => '', 'st_maksud' => '', 'st_hari' => '',
            'pka_no' => '', 'pka_tgl' => '', 'pka_tpl' => 'OPS', 'pka_lingkup' => '', 'pka_tujuan' => '',
            'pka_kriteria' => "SOP Gudang\nKeputusan Direksi terkait",
            'pka_metode' => ['Observasi', 'Wawancara'],
            'prosedur' => [
                ['judul' => 'Penerimaan Barang', 'uraian' => 'Kesesuaian penerimaan dengan PO', 'langkah' => "Cocokkan BAST dengan PO | BAST, PO\nUji fisik sampel | BA uji fisik"],
                ['judul' => 'Stock Opname', 'uraian' => 'Akurasi saldo', 'langkah' => 'Lakukan opname sampel | Kartu stok'],
                ['judul' => '', 'uraian' => '', 'langkah' => ''], // baris kosong diabaikan
            ],
        ], $override);
    }

    public function test_login_dan_redirect_sesuai_peran(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Masuk ke portal');

        $this->post('/login', ['email' => 'spi', 'password' => 'rahasia-uji'])->assertSessionHasErrors('email');   // username tidak lagi dipakai
        $this->post('/login', ['email' => 'spi@spi.local', 'password' => 'salah'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'SPI@spi.local', 'password' => 'rahasia-uji'])->assertRedirect(route('home'));
        $this->get('/')->assertRedirect(route('dashboard'));
        $this->post('/logout')->assertRedirect('/login');

        $this->post('/login', ['email' => 'keu@spi.local', 'password' => 'rahasia-uji']);
        $this->get('/')->assertRedirect(route('dashboard.unit'));
    }

    public function test_semua_halaman_spi_tampil(): void
    {
        $this->actingAs($this->user('spi'));
        $p = Penugasan::where('uid', 'P_MUJI')->first();
        $r = Rekomendasi::first();

        foreach ([
            route('dashboard') => 'Status Tindak Lanjut',
            route('rkat.pkat', ['tahun' => 2026]) => 'PKAT &amp; Laporan SPI MUJ Group 2026',
            route('rkat.pkat', ['tahun' => 2026, 'kat' => 'AO', 'tw' => 1]) => 'PKAT-AO-01',
            route('penugasan.create') => 'Input Penugasan Pengawasan',
            route('penugasan.show', $p) => 'Dokumen (ST · PKA · KKP)',
            route('penugasan.edit', $p) => 'Ubah penugasan',
            route('tindak-lanjut.index') => 'Monitoring Tindak Lanjut',
            route('tindak-lanjut.index', ['st' => 'OD']) => 'Lewat jatuh tempo',
            route('tindak-lanjut.show', $r) => 'Tindak lanjut auditee',
            route('matriks.index') => 'Matriks Tindak Lanjut per Unit',
            route('pengaturan.index') => 'Tim Satuan Pengawas Internal',
        ] as $url => $teks) {
            $this->get($url)->assertOk()->assertSee($teks, false);
        }
    }

    public function test_hak_akses_per_peran(): void
    {
        $this->actingAs($this->user('pimpinan'));
        $this->get(route('penugasan.index'))->assertRedirect(route('rkat.pkat', ['tahun' => 2026, 'entitas' => 'GROUP']));
        $this->get(route('rkat.pkat', ['tahun' => 2026]))->assertOk()->assertDontSee('Penugasan baru');
        $this->get(route('penugasan.create'))->assertForbidden();
        $this->get(route('pengaturan.index'))->assertForbidden();

        $this->actingAs($this->user('keu'));
        $this->get(route('dashboard'))->assertForbidden();
        $this->get(route('penugasan.index'))->assertForbidden();
        $this->get(route('rkat.pkat'))->assertForbidden();
        $this->get('/dokumen/penugasan/P_MUJI/pka.pdf')->assertForbidden();
        $lain = Rekomendasi::where('unit_code', '!=', 'KEU')->first();
        $this->get(route('tindak-lanjut.show', $lain))->assertForbidden();
        $this->get(route('konsultasi.index'))->assertOk();
    }

    public function test_input_penugasan_baru_isi_otomatis_lalu_ubah_dan_hapus(): void
    {
        $this->actingAs($this->user('spi'));

        $res = $this->post(route('penugasan.store'), $this->form());
        $p = Penugasan::where('judul', 'Audit Operasional Pengelolaan Gudang')->firstOrFail();
        $res->assertRedirect(route('penugasan.show', $p))->assertSessionHas('bukaDokumen');

        // kolom ST/PKA kosong → diisi otomatis
        // nomor dari Register Nomor SPI (kosong di test → 001), PKA = ST + 1, keduanya tercatat di register
        $this->assertSame('001/ST/SPI/MUJ/XI/2026', $p->st_no);
        $this->assertSame('002/PKA/SPI/MUJ/XI/2026', $p->pka_no);
        $this->assertDatabaseHas('spi_nomor', ['nomor' => '001/ST/SPI/MUJ/XI/2026', 'kategori' => 'ST', 'penugasan_id' => $p->id]);
        $this->assertDatabaseHas('spi_nomor', ['nomor' => '002/PKA/SPI/MUJ/XI/2026', 'kategori' => 'PKA']);
        $this->assertSame(20, $p->st_hari);
        $this->assertStringStartsWith('Berdasarkan Program Kerja Audit Tahunan', $p->st_dasar);
        $this->assertSame(['SOP Gudang', 'Keputusan Direksi terkait'], $p->pka_kriteria);
        $this->assertCount(2, $p->prosedur);
        $this->assertSame([['t' => 'Cocokkan BAST dengan PO', 'd' => 'BAST, PO'], ['t' => 'Uji fisik sampel', 'd' => 'BA uji fisik']], $p->prosedur[0]->langkah);
        $this->assertSame(['T3'], $p->anggota->pluck('kode')->all());

        $this->get(route('penugasan.show', $p))->assertSee('modalDokumen', false);

        $this->put(route('penugasan.update', $p), $this->form(['judul' => 'Audit Gudang (revisi)', 'st_no' => '001/ST/SPI/MUJ/XI/2026', 'pka_no' => '002/PKA/SPI/MUJ/XI/2026',
            'prosedur' => [['judul' => 'Satu-satunya', 'uraian' => '', 'langkah' => '']]]))->assertRedirect(route('penugasan.show', $p));
        $p->refresh();
        $this->assertSame('Audit Gudang (revisi)', $p->judul);
        $this->assertCount(1, $p->prosedur);

        $this->patch(route('penugasan.tahap', $p), ['tahap' => 'LAKSANA'])->assertRedirect();
        $this->assertSame('LAKSANA', $p->fresh()->tahap);

        $this->delete(route('penugasan.destroy', $p))->assertRedirect(route('penugasan.index'));
        $this->assertModelMissing($p);
    }

    public function test_validasi_form_penugasan(): void
    {
        $this->actingAs($this->user('spi'));
        $this->from(route('penugasan.create'))
            ->post(route('penugasan.store'), $this->form(['selesai' => '2026-10-01', 'prosedur' => [['judul' => '', 'uraian' => '', 'langkah' => '']]]))
            ->assertRedirect(route('penugasan.create'))
            ->assertSessionHasErrors(['selesai', 'prosedur']);

        // form gagal validasi tetap bisa dirender ulang dengan old input
        $this->get(route('penugasan.create'))->assertOk();
    }

    public function test_unduh_dokumen_per_pemeriksaan(): void
    {
        $this->actingAs($this->user('pimpinan'));
        $simpan = getenv('SPI_TEST_OUT');

        foreach ([['surat-tugas.pdf', 'application/pdf'], ['surat-tugas.xlsx', 'spreadsheetml'], ['pka.pdf', 'application/pdf'],
            ['pka.xlsx', 'spreadsheetml'], ['kkp.xlsx', 'spreadsheetml']] as [$file, $mime]) {
            $res = $this->get("/dokumen/penugasan/P_MUJI/$file")->assertOk();
            $this->assertStringContainsString($mime, $res->headers->get('content-type'));
            $isi = str_ends_with($file, 'xlsx') ? $res->streamedContent() : $res->getContent();
            $this->assertGreaterThan(2000, strlen($isi), $file);
            if ($simpan) {
                file_put_contents("$simpan/MUJI-$file", $isi);
            }
        }
        $this->get('/dokumen/pkat.pdf')->assertOk();
        $this->get('/dokumen/pkat.xlsx')->assertOk();
    }

    public function test_konsultasi_dari_auditee(): void
    {
        $this->actingAs($this->user('keu'));
        $this->get(route('konsultasi.create'))->assertOk();
        $this->post(route('konsultasi.store'), [
            'judul' => 'Telaah draf SOP kas kecil', 'bentuk' => 'Telaah tertulis',
            'target' => now()->addDays(14)->toDateString(), 'topik' => 'Mohon telaah', 'link' => '',
        ])->assertRedirect(route('konsultasi.index'));

        $p = Penugasan::where('tahap', 'DIAJUKAN')->firstOrFail();
        $this->assertSame('KEU', $p->unit_code);
        $this->get(route('konsultasi.index'))->assertSee('Telaah draf SOP kas kecil');

        // dokumen belum lengkap → kembali ke detail dengan pesan, bukan error 500
        $this->actingAs($this->user('spi'));
        $this->get("/dokumen/penugasan/{$p->uid}/pka.pdf")->assertRedirect(route('penugasan.show', $p))->assertSessionHas('error');
    }

    public function test_pengaturan_dan_tim(): void
    {
        $this->actingAs($this->user('spi'));
        $this->post(route('tim.store'), ['nik' => '123', 'nama' => 'Auditor Baru', 'jabatan' => 'Staf SPI'])->assertRedirect();
        $this->assertDatabaseHas('spi_tim', ['nama' => 'Auditor Baru']);
        $this->delete(route('tim.destroy', 'T2'))->assertSessionHas('error');
        $this->put(route('pengaturan.update'), [
            'perusahaan' => 'PT Migas Utama Jabar (Perseroda)', 'kota' => 'Bandung', 'ttdNama' => 'Nama Baru',
            'ttdJabatan' => 'Kepala SPI',
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('spi_tim', ['kode' => 'T1', 'nama' => 'Nama Baru']);
    }
}
