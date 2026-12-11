<?php

namespace Tests\Feature;

use App\Models\Spi\Laporan;
use App\Models\Spi\Penugasan;
use App\Models\Spi\Rekomendasi;
use App\Models\Spi\Unit;
use App\Models\User;
use App\Services\Spi\WaktuTarget;
use Database\Seeders\RekomendasiSeeder;
use Database\Seeders\SpiSeeder;
use Database\Seeders\TindakLanjutSpi2026Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/** Format Tindak Lanjut SPI (Google Sheets "TINDAK LANJUT SPI 26"). */
class TindakLanjutTest extends TestCase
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

    /** File .xlsx seperti hasil "Download → Microsoft Excel" dari sheet divisi. */
    private function fileSheet(array $rows): UploadedFile
    {
        $book = new Spreadsheet;
        $book->getActiveSheet()->setTitle('1. Entry Meeting -Sekper');
        $book->getActiveSheet()->fromArray(array_merge([[
            'No', 'User', 'Pemeriksaaan', 'Keterangan', 'Kondisi', 'Risiko', 'Rekomendasi', 'Tanggapan Auditee', 'Rencana Aksi',
            'Waktu Pelaksanaan', 'Realisasi Auditee', 'Bukti/Link Realisasi', 'Waktu Realisasi', 'Catatan SPI', 'Verifikasi SPI',
        ]], $rows), null, 'A1', true);
        $path = tempnam(sys_get_temp_dir(), 'tl').'.xlsx';
        (new Xlsx($book))->save($path);

        return new UploadedFile($path, 'Tindak Lanjut SPI - Divisi Sekretaris Perusahaan 26.xlsx', null, null, true);
    }

    public function test_struktur_unit_sesuai_organisasi(): void
    {
        $this->assertNull(Unit::find('TI'));
        $this->assertNull(Unit::find('OPS'));
        $this->assertNotNull(Unit::find('SEKPER'));
        $this->assertNotNull(Unit::find('SPB'));
        $this->assertSame(0, Penugasan::whereIn('unit_code', ['TI', 'OPS'])->count());
        // Pengadaan → SDM & Umum, Hukum & Kepatuhan → Sekretaris Perusahaan
        $this->assertNull(Unit::find('PGD'));
        $this->assertNull(Unit::find('HKM'));
        $this->assertSame(0, Penugasan::whereIn('unit_code', ['PGD', 'HKM'])->count());
        $this->assertSame(['ENM', 'KEU', 'MUJI', 'ONWJ', 'SDM', 'SEKPER', 'SPB'], Unit::orderBy('code')->pluck('code')->all());
    }

    public function test_baca_waktu_pelaksanaan(): void
    {
        $this->assertSame('2026-12-31', WaktuTarget::baca('TW 4 2026')->toDateString());
        $this->assertSame('2026-09-30', WaktuTarget::baca('September2026')->toDateString());
        $this->assertSame('2026-10-07', WaktuTarget::baca('7 Oktober 2026')->toDateString());
        $this->assertSame('2026-12-31', WaktuTarget::baca('November-Desember 2026')->toDateString());
        $this->assertSame('2027-02-28', WaktuTarget::baca('Desember 2026 - Februari 2027')->toDateString());
        $this->assertSame('2026-12-31', WaktuTarget::baca("MUJI Desember 2026,\nENM Oktober 2026")->toDateString());
        $this->assertNull(WaktuTarget::baca('Telah Dilaksanakan'));
    }

    public function test_impor_sheet_lalu_impor_ulang_tidak_dobel(): void
    {
        $this->actingAs($this->user('spi'));
        $rows = [
            ['1', 'Div Sekper', 'Evaluasi GCG : Komitmen', 'Tim GCG', "SK Tim GCG. Tim GCG yang dibentuk pada tahun 2023 masih mencantumkan anggota tidak aktif.\n\n5. SK Tim GCG.pdf",
                'Risiko tidak efektifnya fungsi pengawasan kepatuhan GCG.', 'Agar Div Sekper melakukan pembaruan susunan keanggotaan Tim GCG.',
                'SK Tim GCG belum diperbaharui', 'Akan dilakukan pembaruan SK Tim GCG', 'November 2026', '', '', '', '', ''],
            ['2', 'Div Sekper ( MR)', 'Evaluasi Manajemen Risiko', '', 'Risk Appetite dan Risk Tolerance. Belum ditetapkan.', 'Risiko pengelolaan risiko tidak terarah.',
                'Agar Departemen MR menyusun Risk Appetite.', 'MR akan menyusun', 'Menyusun draft', 'Oktober 2026', 'Sudah disusun draft', 'https://drive.google.com/x', '2026-10-20', 'OK', 'Sesuai'],
            ['', '', '', '', '', '', '', '', '', '', '', '', '', '', ''], // baris kosong
        ];

        $this->post(route('tindak-lanjut.import'), ['unit_code' => 'SEKPER', 'file' => $this->fileSheet($rows)])
            ->assertRedirect(route('tindak-lanjut.index', ['unit' => 'SEKPER']))
            ->assertSessionHas('success', fn ($m) => str_contains($m, '2 baris baru'));

        $gcg = Rekomendasi::where('unit_code', 'SEKPER')->where('no_urut', 1)->firstOrFail();
        $this->assertSame('Evaluasi GCG : Komitmen', $gcg->pemeriksaan);
        $this->assertSame('Div Sekper', $gcg->user_pic);
        $this->assertSame('SK Tim GCG belum diperbaharui', $gcg->tanggapan);
        $this->assertSame('2026-11-30', $gcg->jatuh_tempo->toDateString());
        $this->assertSame('BTL', $gcg->status);
        $this->assertSame('SK Tim GCG', $gcg->judul());

        $mr = Rekomendasi::where('unit_code', 'SEKPER')->where('no_urut', 2)->firstOrFail();
        $this->assertSame('S', $mr->status);
        $this->assertSame('2026-10-20', $mr->waktu_realisasi->toDateString());

        // auditee sudah mengisi realisasi di aplikasi, lalu SPI impor ulang file yang sama → tidak dobel & tidak menimpa isian auditee
        $gcg->update(['realisasi' => 'SK baru terbit', 'tanggapan' => 'Diperbarui di aplikasi']);
        $this->post(route('tindak-lanjut.import'), ['unit_code' => 'SEKPER', 'file' => $this->fileSheet($rows)])->assertSessionHas('success', fn ($m) => str_contains($m, '0 baris baru'));
        $this->assertSame(2, Rekomendasi::where('unit_code', 'SEKPER')->whereNotNull('no_urut')->count());
        $this->assertSame('Diperbarui di aplikasi', $gcg->fresh()->tanggapan);
    }

    public function test_seeder_data_google_sheets_58_baris_tidak_dobel(): void
    {
        $this->seed(TindakLanjutSpi2026Seeder::class);
        $q = fn () => Rekomendasi::query()->where('created_at', '>=', now()->subMinute())->whereNotNull('no_urut');
        $this->assertSame(58, $q()->count());
        $this->assertSame(['KEU' => 14, 'SDM' => 24, 'SEKPER' => 18, 'SPB' => 2], $q()->selectRaw('unit_code, count(*) n')->groupBy('unit_code')->orderBy('unit_code')->pluck('n', 'unit_code')->map(fn ($n) => (int) $n)->all());

        $bpjs = Rekomendasi::where('unit_code', 'SDM')->where('no_urut', 1)->where('pemeriksaan', 'Reviu Laporan Keuangan - Vouching')->firstOrFail();
        $this->assertSame('Perhitungan BPJS atas Penangguhan Gaji', $bpjs->judul());
        $this->assertSame('2026-12-31', $bpjs->jatuh_tempo->toDateString());
        $this->assertSame('BTL', $bpjs->status);
        $this->assertSame('2026-09-30', $bpjs->histori->first()->tanggal->toDateString());

        $this->seed(TindakLanjutSpi2026Seeder::class);
        $this->assertSame(58, $q()->count());
    }

    public function test_impor_dengan_no_laporan(): void
    {
        $this->actingAs($this->user('spi'));
        $rows = [['1', 'Div SPB', 'Evaluasi SPI', '', 'Kondisi uji. Detail.', 'Risiko', 'Rekomendasi uji', '', '', 'Desember 2026', '', '', '', '', '']];
        $lap = Laporan::create(['nomor' => '090/LHE/SPI/MUJ/XI/2026', 'jenis' => 'LHE', 'judul' => 'LHE uji', 'status' => 'Terbit']);
        $this->post(route('tindak-lanjut.import'), ['unit_code' => 'SPB', 'laporan_id' => $lap->id, 'file' => $this->fileSheet($rows)])->assertRedirect();
        $r = Rekomendasi::where('temuan', 'Kondisi uji. Detail.')->firstOrFail();
        $this->assertSame($lap->id, $r->laporan_id);
        $this->assertSame('090/LHE/SPI/MUJ/XI/2026', $r->nomorLaporan());
        $this->get(route('tindak-lanjut.index', ['q' => '090/LHE']))->assertSee('090/LHE/SPI/MUJ/XI/2026');
    }

    public function test_impor_tolak_file_tanpa_header(): void
    {
        $this->actingAs($this->user('spi'));
        $book = new Spreadsheet;
        $book->getActiveSheet()->fromArray([['a', 'b'], ['1', '2']]);
        $path = tempnam(sys_get_temp_dir(), 'x').'.xlsx';
        (new Xlsx($book))->save($path);

        $this->from(route('tindak-lanjut.index'))
            ->post(route('tindak-lanjut.import'), ['unit_code' => 'KEU', 'file' => new UploadedFile($path, 'x.xlsx', null, null, true)])
            ->assertSessionHas('error');
    }

    public function test_ekspor_format_15_kolom_dan_auditee_hanya_unitnya(): void
    {
        $this->actingAs($this->user('keu'));
        $res = $this->get(route('tindak-lanjut.export', ['unit' => 'all']))->assertOk();
        $path = tempnam(sys_get_temp_dir(), 'ex').'.xlsx';
        file_put_contents($path, $res->streamedContent());
        $ws = IOFactory::load($path)->getActiveSheet();

        $this->assertSame('No. Laporan', $ws->getCell('B1')->getValue());
        $this->assertSame('Kondisi', $ws->getCell('F1')->getValue());
        $this->assertSame('Verifikasi SPI', $ws->getCell('P1')->getValue());
        $jumlahKeu = Rekomendasi::where('unit_code', 'KEU')->count();
        $this->assertSame($jumlahKeu + 1, $ws->getHighestDataRow());
    }

    public function test_spi_tambah_ubah_hapus_temuan(): void
    {
        $this->actingAs($this->user('spi'));
        $this->get(route('tindak-lanjut.create'))->assertOk()->assertSee('Tambah Temuan');
        $p = Penugasan::where('uid', 'P_MUJI')->first();
        $this->get(route('tindak-lanjut.create', ['penugasan' => $p->id]))->assertOk()->assertSee($p->judul);

        $this->post(route('tindak-lanjut.store'), [
            'unit_code' => 'SPB', 'no_urut' => 3, 'user_pic' => 'Div SPB', 'pemeriksaan' => 'Evaluasi Sistem Pengendalian Internal',
            'temuan' => 'Monitoring Anak Perusahaan. Belum ada panduan.', 'uraian_risiko' => 'Pengawasan lemah',
            'rekomendasi' => 'Agar Divisi SPB menyusun mekanisme monitoring.', 'waktu_pelaksanaan' => 'Desember 2026',
        ])->assertRedirect();
        $r = Rekomendasi::where('unit_code', 'SPB')->where('no_urut', 3)->firstOrFail();
        $this->assertSame('2026-12-31', $r->jatuh_tempo->toDateString());

        $this->get(route('tindak-lanjut.edit', $r))->assertOk();
        $this->put(route('tindak-lanjut.update', $r), ['unit_code' => 'SPB', 'temuan' => 'Monitoring AP. Diubah.', 'rekomendasi' => 'Rekomendasi diubah'])->assertRedirect();
        $this->assertSame('Rekomendasi diubah', $r->fresh()->rekomendasi);

        $this->delete(route('tindak-lanjut.destroy', $r))->assertRedirect(route('tindak-lanjut.index'));
        $this->assertModelMissing($r);
    }

    public function test_auditee_isi_tanggapan_ajukan_lalu_spi_verifikasi(): void
    {
        $r = Rekomendasi::where('unit_code', 'KEU')->where('status', 'BTL')->firstOrFail();

        // auditee unit lain tidak boleh
        $this->actingAs($this->user('enm'));
        $this->get(route('tindak-lanjut.show', $r))->assertForbidden();
        $this->put(route('tindak-lanjut.tanggapan', $r), ['tanggapan' => 'x', 'rencana_aksi' => 'y', 'waktu_pelaksanaan' => 'Oktober 2026'])->assertForbidden();

        $this->actingAs($this->user('keu'));
        $this->get(route('tindak-lanjut.show', $r))->assertOk()->assertSee('Isi tindak lanjut auditee');

        // simpan draf (tanpa realisasi)
        $this->from(route('tindak-lanjut.show', $r))->put(route('tindak-lanjut.tanggapan', $r), [
            'aksi' => 'simpan', 'tanggapan' => 'Akan direkonsiliasi', 'rencana_aksi' => 'Rapat dengan bank', 'waktu_pelaksanaan' => 'Desember 2026',
        ])->assertRedirect(route('tindak-lanjut.show', $r));
        $r->refresh();
        $this->assertSame('BTL', $r->status);
        $this->assertSame('2026-12-31', $r->jatuh_tempo->toDateString());

        // ajukan tanpa bukti → ditolak
        $this->from(route('tindak-lanjut.show', $r))->put(route('tindak-lanjut.tanggapan', $r), [
            'aksi' => 'ajukan', 'tanggapan' => 'Akan direkonsiliasi', 'rencana_aksi' => 'Rapat', 'waktu_pelaksanaan' => 'Desember 2026', 'realisasi' => 'Sudah',
        ])->assertSessionHasErrors(['bukti_link', 'waktu_realisasi']);

        // ajukan lengkap
        $this->put(route('tindak-lanjut.tanggapan', $r), [
            'aksi' => 'ajukan', 'tanggapan' => 'Akan direkonsiliasi', 'rencana_aksi' => 'Rapat', 'waktu_pelaksanaan' => 'Desember 2026',
            'realisasi' => 'Rekonsiliasi selesai', 'bukti_link' => 'https://drive.google.com/abc', 'waktu_realisasi' => today()->toDateString(),
        ])->assertRedirect(route('tindak-lanjut.index'));
        $this->assertSame('VERIF', $r->fresh()->status);

        // SPI: Belum Sesuai wajib catatan, lalu Sesuai
        $this->actingAs($this->user('spi'));
        $this->get(route('tindak-lanjut.show', $r))->assertOk()->assertSee('Verifikasi SPI');
        $this->post(route('tindak-lanjut.verifikasi', $r), ['hasil' => 'BS'])->assertSessionHasErrors('catatan_spi');
        $this->post(route('tindak-lanjut.verifikasi', $r), ['hasil' => 'S', 'catatan_spi' => 'Bukti memadai'])->assertRedirect(route('tindak-lanjut.show', $r));
        $r->refresh();
        $this->assertSame('S', $r->status);
        $this->assertSame('Bukti memadai', $r->catatan_spi);
        $this->assertSame('Diverifikasi: Sesuai', $r->histori()->reorder()->latest('id')->first()->aksi);

        // setelah Sesuai, auditee tidak bisa mengubah lagi
        $this->actingAs($this->user('keu'));
        $this->put(route('tindak-lanjut.tanggapan', $r), ['tanggapan' => 'x', 'rencana_aksi' => 'y', 'waktu_pelaksanaan' => 'z'])->assertStatus(422);
    }

    public function test_filter_unit_dari_form_dengan_isian_kosong(): void
    {
        // form mengirim semua isian, termasuk yang kosong: ?st=all&unit=SEKPER&pemeriksaan=&q=
        $this->seed(TindakLanjutSpi2026Seeder::class);
        $this->actingAs($this->user('spi'));
        $jumlah = Rekomendasi::where('unit_code', 'SEKPER')->count();
        $this->assertGreaterThan(0, $jumlah);

        $this->get('/tindak-lanjut?st=all&unit=SEKPER&pemeriksaan=&q=')->assertOk()
            ->assertSee('SEKPER — Divisi Sekretaris Perusahaan')
            ->assertViewHas('list', fn ($l) => $l->count() === $jumlah && $l->every(fn ($r) => $r->unit_code === 'SEKPER'))
            ->assertSee($jumlah.' rekomendasi')
            ->assertViewHas('total', $jumlah);   // kartu "Semua" ikut unit terpilih

        // filter pemeriksaan + unit
        $this->get('/tindak-lanjut?st=all&unit=SEKPER&pemeriksaan='.urlencode('Evaluasi Manajemen Risiko').'&q=')
            ->assertViewHas('list', fn ($l) => $l->isNotEmpty() && $l->every(fn ($r) => $r->pemeriksaan === 'Evaluasi Manajemen Risiko'));

        // halaman lain dengan pencarian kosong tetap menampilkan semua
        $this->get('/penugasan?kat=all&tw=all&jenis=all&unit=SDM&q=')->assertRedirect();
        $this->get('/rkat-pkat?tahun=2026&kat=all&tw=all&jenis=all&unit=SDM&q=')->assertViewHas('list', fn ($l) => $l->isNotEmpty() && $l->every(fn ($p) => $p->unit_code === 'SDM'));
    }

    public function test_kolom_realisasi_bukti_waktu_tampil_sebelum_verifikasi(): void
    {
        $r = Rekomendasi::where('unit_code', 'KEU')->firstOrFail();
        $r->update(['realisasi' => 'Rekening dormant sudah ditutup', 'bukti_link' => "https://drive.google.com/file/abc\nBA-Penutupan-01",
            'jatuh_tempo' => '2026-10-31', 'waktu_realisasi' => '2026-11-03', 'status' => 'VERIF']);

        $this->actingAs($this->user('spi'));
        $html = $this->get(route('tindak-lanjut.index', ['unit' => 'KEU']))->assertOk()
            ->assertSeeInOrder(['Tanggapan &amp; rencana aksi', 'Target', 'Realisasi auditee', 'Bukti / link realisasi', 'Waktu realisasi', 'Verifikasi SPI'], false)
            ->assertSee('Rekening dormant sudah ditutup')
            ->assertSee('href="https://drive.google.com/file/abc"', false)
            ->assertSee('BA-Penutupan-01')
            ->assertSee('03 Nov 2026')
            ->assertSee('lewat target 3 hari')
            ->getContent();
        $this->assertStringNotContainsString('3.0 hari', $html);
    }

    public function test_halaman_tl_tampil_per_peran(): void
    {
        $this->actingAs($this->user('keu'));
        $this->get(route('tindak-lanjut.index'))->assertOk()->assertSee('Unduh Excel')->assertDontSee('Impor Excel');
        $this->get(route('tindak-lanjut.create'))->assertForbidden();

        $this->actingAs($this->user('spi'));
        $this->get(route('tindak-lanjut.index', ['st' => 'BELUM']))->assertOk()->assertSee('Impor Excel')->assertSee('Realisasi belum diisi');
        $this->get(route('tindak-lanjut.index', ['unit' => 'KEU', 'st' => 'OD']))->assertOk();
    }

    public function test_kelola_akun_auditee(): void
    {
        $this->actingAs($this->user('spi'));
        $this->get(route('pengguna.index'))->assertOk()->assertSee('keu');
        $this->post(route('pengguna.store'), [
            'name' => 'PIC Sekper', 'email' => 'sekper@spi.local', 'role' => 'AUDITEE',
        ])->assertSessionHasErrors('unit_code');
        $this->post(route('pengguna.store'), [
            'name' => 'PIC Sekper', 'email' => 'Sekper@spi.local', 'role' => 'AUDITEE', 'unit_code' => 'SEKPER',
            'password' => 'diabaikan', // SPI tidak bisa mengisi password sendiri
        ])->assertRedirect(route('pengguna.index'));

        $u = User::where('email', 'sekper@spi.local')->firstOrFail();
        $this->assertTrue($u->wajib_ganti_password);
        $this->assertTrue(Hash::check('12345', $u->password));
        $this->get(route('pengguna.index'))->assertSee($u->password)->assertDontSee('diabaikan');   // hanya hash yang tampil
        $this->get(route('pengguna.edit', $u))->assertOk()->assertSee($u->password);
        $this->put(route('pengguna.update', $u), ['name' => 'PIC Sekretaris Perusahaan', 'email' => 'sekper@spi.local', 'role' => 'AUDITEE', 'unit_code' => 'SEKPER'])
            ->assertRedirect(route('pengguna.index'));

        // masuk dengan password standar → wajib membuat password baru sebelum membuka halaman lain
        $this->post('/logout');
        $this->post('/login', ['email' => 'sekper@spi.local', 'password' => '12345'])->assertRedirect(route('home'));
        $this->get(route('tindak-lanjut.index'))->assertRedirect(route('password.edit'));
        $this->get(route('password.edit'))->assertOk()->assertSee('Buat password baru')->assertDontSee('Password lama');
        $this->put(route('password.update'), ['password' => '12345', 'password_confirmation' => '12345'])->assertSessionHasErrors('password');
        $this->put(route('password.update'), ['password' => 'Sek#26', 'password_confirmation' => 'Sek#27'])->assertSessionHasErrors('password');
        $this->put(route('password.update'), ['password' => 'Sek#26', 'password_confirmation' => 'Sek#26'])->assertRedirect(route('home'));
        $this->assertFalse($u->fresh()->wajib_ganti_password);

        $this->post('/logout');
        $this->post('/login', ['email' => 'sekper@spi.local', 'password' => '12345'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'sekper@spi.local', 'password' => 'Sek#26'])->assertRedirect(route('home'));
        $this->get(route('tindak-lanjut.index'))->assertOk()->assertSee('Divisi Sekretaris Perusahaan');
        $this->get(route('pengguna.index'))->assertForbidden();

        // ganti password sendiri (tidak wajib) → perlu password lama
        $this->put(route('password.update'), ['password' => 'Baru#1', 'password_confirmation' => 'Baru#1'])->assertSessionHasErrors('password_lama');
        $this->put(route('password.update'), ['password_lama' => 'Sek#26', 'password' => 'Baru#1', 'password_confirmation' => 'Baru#1'])->assertRedirect(route('home'));

        // SPI reset ke password standar → wajib ganti lagi
        $this->post('/logout');
        $this->actingAs($this->user('spi'));
        $this->put(route('pengguna.update', $u), ['name' => 'PIC Sekretaris Perusahaan', 'email' => 'sekper@spi.local', 'role' => 'AUDITEE', 'unit_code' => 'SEKPER', 'reset_password' => '1'])
            ->assertRedirect(route('pengguna.index'));
        $this->assertTrue($u->fresh()->wajib_ganti_password);
        $this->assertTrue(Hash::check('12345', $u->fresh()->password));
    }
}
