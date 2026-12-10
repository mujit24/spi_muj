<?php

namespace Tests\Feature;

use App\Models\Spi\Tugas;
use App\Models\User;
use Database\Seeders\AgendaSpiDesember2026Seeder;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Agenda Kerja SPI: tugas, sub-tugas & progres, Gantt, pengingat, link dokumen. */
class AgendaKerjaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-08 09:00:00');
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

    private function buatTugas(array $ubah = []): Tugas
    {
        $this->actingAs($this->user('spi'))->post(route('tugas.store'), array_merge([
            'judul' => 'Pedoman & SOP SPI 2026', 'kategori' => 'Pedoman & SOP', 'prioritas' => 'Tinggi',
            'pic_id' => $this->user('spi')->id, 'mulai' => '2026-12-14', 'tenggat' => '2026-12-18', 'ingatkan_hari' => 3,
            'sub' => [['judul' => 'Reviu Komite', 'tenggat' => '2026-12-15'], ['judul' => 'Persetujuan Direksi', 'tenggat' => ''], ['judul' => '', 'tenggat' => '']],
        ], $ubah))->assertRedirect();

        return Tugas::latest('id')->firstOrFail();
    }

    public function test_tambah_tugas_dengan_sub_tugas_dan_progres_naik_saat_dicentang(): void
    {
        $t = $this->buatTugas();
        $this->assertCount(2, $t->sub, 'baris sub-tugas kosong diabaikan');
        $this->assertSame(0, $t->progres());

        $this->post(route('tugas.sub.store', $t), ['judul' => 'Sosialisasi'])->assertRedirect();
        [$a, $b, $c] = $t->fresh()->sub->all();

        $this->post(route('tugas.sub.centang', $a))->assertSessionHas('success', 'Progres tugas 33%.');
        $this->assertSame(33, $t->fresh()->progres());
        $this->assertFalse($t->fresh()->selesai());

        $this->post(route('tugas.sub.centang', $b));
        $this->post(route('tugas.sub.centang', $c))->assertSessionHas('success', 'Semua sub-tugas selesai — tugas otomatis ditandai Selesai.');
        $this->assertSame(100, $t->fresh()->progres());
        $this->assertTrue($t->fresh()->selesai(), 'semua sub-tugas dicentang → tugas selesai');

        // batal centang → tugas terbuka lagi
        $this->post(route('tugas.sub.centang', $c));
        $this->assertSame(67, $t->fresh()->progres());
        $this->assertFalse($t->fresh()->selesai());

        // hapus sub yang belum selesai → sisanya selesai semua → tugas selesai
        $this->delete(route('tugas.sub.destroy', $c));
        $this->assertTrue($t->fresh()->selesai());

        $this->get(route('tugas.show', $t))->assertOk()->assertSee('100%')->assertSee('Reviu Komite');
    }

    public function test_tandai_selesai_tanpa_sub_dan_dengan_sub(): void
    {
        $t = $this->buatTugas(['judul' => 'Internal Audit Charter (IAC)', 'sub' => []]);
        $this->post(route('tugas.selesai', $t));
        $this->assertSame(100, $t->fresh()->progres());
        $this->post(route('tugas.selesai', $t));
        $this->assertSame(0, $t->fresh()->progres());

        $u = $this->buatTugas();
        $this->post(route('tugas.selesai', $u));
        $this->assertSame(100, $u->fresh()->progres(), 'semua sub-tugas ikut dicentang');
        $this->assertSame(2, $u->fresh()->sub->whereNotNull('selesai_oleh')->count());
    }

    public function test_link_dokumen_dirapikan_dan_terbuka_di_tab_baru(): void
    {
        $t = $this->buatTugas();
        $this->post(route('tugas.dokumen.store', $t), ['jenis' => 'Notulen', 'judul' => 'Notulen Rapat Komite', 'link' => 'https://drive.google.com/open?id=1NotulenKomite12345&usp=drive_fs'])
            ->assertRedirect();
        $d = $t->dokumen()->firstOrFail();
        $this->assertSame('https://drive.google.com/file/d/1NotulenKomite12345/view', $d->link);

        $html = $this->get(route('tugas.show', $t))->assertOk()->assertSee('Notulen Rapat Komite')->getContent();
        $this->assertMatchesRegularExpression('#<a href="https://drive\.google\.com/file/d/1NotulenKomite12345/view"[^>]*target="_blank"#', $html);

        $this->post(route('tugas.dokumen.store', $t), ['jenis' => 'Laporan', 'judul' => 'x', 'link' => 'bukan link'])->assertSessionHasErrorsIn('dokumen', 'link');
        $this->delete(route('tugas.dokumen.destroy', $d))->assertRedirect();
        $this->assertSame(0, $t->dokumen()->count());
    }

    public function test_pengingat_status_dan_badge_menu(): void
    {
        $this->buatTugas(['judul' => 'Laporan TRUBA', 'mulai' => '2026-12-01', 'tenggat' => '2026-12-07', 'sub' => []]);     // terlambat 1 hari
        $this->buatTugas(['judul' => 'Konfirmasi TMS MUJI', 'mulai' => '2026-12-01', 'tenggat' => '2026-12-10', 'sub' => []]); // H-2 (≤ 3)
        $this->buatTugas(['judul' => 'Laporan Akhir', 'mulai' => '2026-12-28', 'tenggat' => '2026-12-31', 'sub' => []]);       // belum
        $this->buatTugas(['judul' => 'Draft BA', 'mulai' => '2026-12-01', 'tenggat' => '2026-12-30',
            'sub' => [['judul' => 'Draft B.A.', 'tenggat' => '2026-12-04']]]);                                                 // sub terlambat

        $p = Tugas::pengingat();
        $this->assertSame(['Draft B.A.', 'Laporan TRUBA', 'Konfirmasi TMS MUJI'], $p->pluck('judul')->all());
        $this->assertSame([-4, -1, 2], $p->pluck('sisa')->all());

        $this->assertSame('Terlambat 1 hari', Tugas::where('judul', 'Laporan TRUBA')->first()->status()[1]);
        $this->assertSame('H-2', Tugas::where('judul', 'Konfirmasi TMS MUJI')->first()->status()[1]);
        $this->assertSame('Belum mulai', Tugas::where('judul', 'Laporan Akhir')->first()->status()[1]);

        $this->get(route('tugas.index'))->assertOk()->assertSee('Pengingat (3)')->assertSee('data-notif-tugas="3"', false);
        $this->get(route('dashboard'))->assertOk()->assertSee('Pengingat Agenda Kerja');
        $this->get(route('tugas.index', ['status' => 'terlambat']))->assertSee('Laporan TRUBA')->assertDontSee('Laporan Akhir</span>', false);
    }

    public function test_gantt_dan_data_papan_tulis(): void
    {
        $this->seed(AgendaSpiDesember2026Seeder::class);
        $this->seed(AgendaSpiDesember2026Seeder::class); // dijalankan ulang tidak dobel
        $this->assertSame(11, Tugas::count());
        $kap = Tugas::where('judul', 'like', 'Cek Permintaan KAP%')->firstOrFail();
        $this->assertSame(13, $kap->sub()->count());

        $this->actingAs($this->user('spi'));
        $html = $this->get(route('tugas.index', ['tampilan' => 'gantt']))->assertOk()
            ->assertSee('Desember 2026')->assertSee('Februari 2027')->assertSee('Pedoman &amp; SOP SPI 2026', false)->getContent();
        $this->assertStringContainsString('data-gantt-hari-ini=', $html);
        $this->get(route('tugas.index', ['tampilan' => 'gantt', 'skala' => 'minggu']))->assertOk();
        $this->get(route('tugas.index', ['status' => 'semua', 'pic' => 'saya', 'kategori' => 'Laporan', 'q' => 'TRUBA']))->assertOk();
    }

    public function test_kalender_bulan_dan_minggu(): void
    {
        $t = $this->buatTugas(['mulai' => '2026-12-10', 'tenggat' => '2026-12-22']); // lintas 3 minggu
        $this->buatTugas(['judul' => 'Rapat Komite', 'mulai' => '2027-01-05', 'tenggat' => '2027-01-05', 'sub' => []]);

        $data = $this->get(route('tugas.index', ['tampilan' => 'kalender', 'bulan' => '2026-12']))->assertOk()
            ->assertSee('Desember 2026')->assertSee('Pedoman &amp; SOP SPI 2026', false)->assertSee('Reviu Komite')
            ->viewData('kalender');
        $this->assertCount(5, $data['minggu']); // 30 Nov – 3 Jan
        $hari = collect($data['minggu'])->flatMap(fn ($m) => $m['hari'])
            ->mapWithKeys(fn ($h) => [$h['tgl']->format('Y-m-d') => collect($h['tugas'])]);
        $this->assertFalse($hari->flatten(1)->contains(fn ($r) => $r['t']->judul === 'Rapat Komite'));
        // tugas 10–22 Des ditulis di tiap hari kerja (+ tanpa Sabtu/Minggu di tengah rentang)
        $ada = $hari->filter(fn ($l) => $l->contains(fn ($r) => $r['t']->id === $t->id))->keys()->all();
        $this->assertSame(['2026-12-10', '2026-12-11', '2026-12-14', '2026-12-15', '2026-12-16', '2026-12-17', '2026-12-18', '2026-12-21', '2026-12-22'], $ada);
        $akhir = $hari['2026-12-22']->firstWhere('t.id', $t->id);
        $this->assertSame([true, 9 + 4, 13], [$akhir['tenggat'], $akhir['ke'], $akhir['dari']]);
        $this->assertTrue($hari['2026-12-10']->firstWhere('t.id', $t->id)['mulai']);

        $this->get(route('tugas.index', ['tampilan' => 'kalender', 'bulan' => '2027-01']))->assertSee('Rapat Komite');
        $minggu = $this->get(route('tugas.index', ['tampilan' => 'kalender', 'mode' => 'minggu', 'bulan' => '2027-01-07']))->assertOk()->viewData('kalender');
        $this->assertCount(1, $minggu['minggu']);
        $this->assertSame('2026-12-28', $minggu['sebelum']);
        $this->get(route('tugas.index', ['tampilan' => 'kalender', 'bulan' => 'ngawur']))->assertOk();

        // klik + di tanggal → form tugas satu hari di tanggal itu
        $this->get(route('tugas.create', ['tanggal' => '2026-12-24']))->assertOk()->assertSee('value="2026-12-24"', false);
        $this->actingAs($this->user('pimpinan'))->get(route('tugas.index', ['tampilan' => 'kalender']))->assertOk()
            ->assertDontSee(route('tugas.create', ['tanggal' => today()->format('Y-m-d')]), false);
    }

    public function test_update_progres_manual_dengan_catatan_dan_riwayat(): void
    {
        $t = $this->buatTugas(['judul' => 'Internal Audit Charter (IAC)', 'sub' => []]);

        $this->from(route('tugas.index'))->post(route('tugas.progres', $t), ['progres' => 40, 'catatan' => 'Draft IAC selesai disusun'])
            ->assertRedirect(route('tugas.index'))->assertSessionHas('success', 'Progres "Internal Audit Charter (IAC)" 0% → 40% · catatan tersimpan.');
        $this->assertSame(40, $t->fresh()->progres());
        $this->assertFalse($t->fresh()->selesai());

        // tanpa perubahan & tanpa catatan → tidak dicatat
        $this->post(route('tugas.progres', $t), ['progres' => 40])->assertSessionHas('success', 'Tidak ada perubahan progres.');
        $this->assertSame(1, $t->updates()->count());

        // 100% → selesai; buka lagi → 90%
        $this->post(route('tugas.progres', $t), ['progres' => 100]);
        $this->assertTrue($t->fresh()->selesai());
        $this->post(route('tugas.selesai', $t));
        $this->assertSame(90, $t->fresh()->progres());

        $html = $this->get(route('tugas.show', $t))->assertOk()->assertSee('Riwayat progres (3)')->assertSee('Draft IAC selesai disusun')
            ->assertSee('Dibuka kembali.')->assertSee('Update progres')->getContent();
        $this->assertStringContainsString('name="progres"', $html, 'tanpa sub-tugas → slider persentase');
    }

    public function test_update_progres_lewat_centang_sub_tugas(): void
    {
        $t = $this->buatTugas();
        [$a, $b] = $t->sub->all();

        $this->post(route('tugas.progres', $t), ['sub' => [$a->id], 'catatan' => 'Komite sudah reviu'])->assertSessionHas('success', 'Progres "Pedoman & SOP SPI 2026" 0% → 50% · catatan tersimpan.');
        $this->assertSame(50, $t->fresh()->progres());
        $this->assertNotNull($a->fresh()->selesai_oleh);

        $this->post(route('tugas.progres', $t), ['sub' => [$a->id, $b->id]]);
        $this->assertTrue($t->fresh()->selesai(), 'semua sub dicentang → selesai');

        $this->post(route('tugas.progres', $t), ['sub' => []]);
        $this->assertSame(0, $t->fresh()->progres());
        $this->assertFalse($t->fresh()->selesai());
        $this->assertSame([0, 100, 50], $t->updates()->pluck('progres')->all());
    }

    public function test_ubah_dari_daftar_kembali_ke_daftar(): void
    {
        $t = $this->buatTugas();
        $html = $this->get(route('tugas.index'))->assertOk()->getContent();
        $this->assertStringContainsString('data-modal-open="ubah-'.$t->id.'"', $html);
        $this->assertStringContainsString('id="progres-'.$t->id.'"', $html);
        $this->assertStringContainsString('data-hitung-progres', $html, 'ada sub-tugas → centang di jendela progres');

        $data = ['dari' => 'daftar', 'judul' => 'Pedoman & SOP SPI 2026 (revisi)', 'prioritas' => 'Sedang', 'mulai' => '2026-12-14', 'tenggat' => '2026-12-22', 'ingatkan_hari' => 2];
        $this->from(route('tugas.index', ['status' => 'aktif']))->put(route('tugas.update', $t), $data)
            ->assertRedirect(route('tugas.index', ['status' => 'aktif']));
        $this->assertSame('Pedoman & SOP SPI 2026 (revisi)', $t->fresh()->judul);
        $this->assertSame('2026-12-22', $t->fresh()->tenggat->toDateString());

        // isian salah → dibawa ke halaman Ubah dengan pesan error
        $this->from(route('tugas.index'))->put(route('tugas.update', $t), ['tenggat' => '2026-12-01'] + $data)
            ->assertRedirect(route('tugas.edit', $t))->assertSessionHasErrors('tenggat');

        // dari halaman Ubah biasa → ke detail
        $this->put(route('tugas.update', $t), ['dari' => ''] + $data)->assertRedirect(route('tugas.show', $t));
    }

    public function test_papan_geser_kartu_antar_kolom(): void
    {
        $a = $this->buatTugas();                                                         // 2 sub-tugas
        $b = $this->buatTugas(['judul' => 'Internal Audit Charter (IAC)', 'sub' => []]);
        $c = $this->buatTugas(['judul' => 'Laporan Akhir SPI 2026', 'sub' => []]);
        $this->assertSame('todo', $a->kolomPapan());

        $html = $this->get(route('tugas.index', ['tampilan' => 'papan', 'status' => 'aktif']))->assertOk()
            ->assertSee('To Do')->assertSee('Dikerjakan')->assertSee('Selesai')->assertSee('Sortable.min.js', false)->getContent();
        $this->assertStringContainsString('data-kolom="todo"', $html);
        $this->assertSame(3, substr_count($html, 'class="kartu-tugas'));

        // To Do → Dikerjakan, dengan urutan kolom tujuan
        $this->postJson(route('tugas.papan.pindah'), ['tugas_id' => $b->id, 'kolom' => 'progres', 'urutan' => [$b->id]])
            ->assertOk()->assertJson(['kolom' => 'progres', 'pesan' => '"Internal Audit Charter (IAC)" → Dikerjakan (0%).'])
            ->assertJsonPath('html', fn ($h) => str_contains($h, 'data-id="'.$b->id.'"'));
        $this->assertSame('progres', $b->fresh()->kolomPapan());

        // → Selesai: sub-tugas tersisa ikut dicentang
        $this->postJson(route('tugas.papan.pindah'), ['tugas_id' => $a->id, 'kolom' => 'selesai', 'urutan' => [$a->id]])->assertJson(['kolom' => 'selesai']);
        $this->assertTrue($a->fresh()->selesai());
        $this->assertSame(100, $a->fresh()->progres());

        // keluar dari Selesai: dibuka lagi tanpa membatalkan centang sub-tugas
        $this->postJson(route('tugas.papan.pindah'), ['tugas_id' => $a->id, 'kolom' => 'todo', 'urutan' => [$c->id, $a->id]])->assertJson(['kolom' => 'todo']);
        $this->assertFalse($a->fresh()->selesai());
        $this->assertSame(2, $a->fresh()->sub->whereNotNull('selesai_at')->count());
        $this->assertSame([1, 2], [$c->fresh()->urut, $a->fresh()->urut], 'urutan kartu tersimpan');

        // ubah urutan dalam kolom yang sama tidak dicatat sebagai riwayat
        $n = $c->updates()->count();
        $this->postJson(route('tugas.papan.pindah'), ['tugas_id' => $c->id, 'kolom' => 'todo', 'urutan' => [$a->id, $c->id]])->assertJson(['pesan' => 'Urutan disimpan.']);
        $this->assertSame($n, $c->updates()->count());

        // update progres > 0 di To Do → otomatis pindah ke Dikerjakan
        $this->post(route('tugas.progres', $c), ['progres' => 20]);
        $this->assertSame('progres', $c->fresh()->kolomPapan());

        $this->postJson(route('tugas.papan.pindah'), ['tugas_id' => $c->id, 'kolom' => 'arsip'])->assertUnprocessable();
    }

    public function test_hak_akses(): void
    {
        $t = $this->buatTugas();
        $this->actingAs($this->user('pimpinan'));
        $this->get(route('tugas.index'))->assertOk();
        $this->get(route('tugas.show', $t))->assertOk()->assertDontSee('Tandai selesai');
        $this->get(route('tugas.create'))->assertForbidden();
        $this->get(route('tugas.index'))->assertDontSee('data-modal-open="progres-', false);
        $this->post(route('tugas.progres', $t), ['progres' => 50])->assertForbidden();
        $this->post(route('tugas.sub.centang', $t->sub->first()))->assertForbidden();
        $this->get(route('tugas.index', ['tampilan' => 'papan']))->assertOk()->assertDontSee('Sortable.min.js', false);
        $this->postJson(route('tugas.papan.pindah'), ['tugas_id' => $t->id, 'kolom' => 'selesai'])->assertForbidden();

        $this->actingAs($this->user('keu'));
        $this->get(route('tugas.index'))->assertForbidden();
    }
}
