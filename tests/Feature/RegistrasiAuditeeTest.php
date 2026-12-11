<?php

namespace Tests\Feature;

use App\Models\Spi\Rekomendasi;
use App\Models\User;
use Database\Seeders\RekomendasiSeeder;
use Database\Seeders\SpiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Registrasi auditee → verifikasi SPI → login → dashboard & tindak lanjut unit;
 * alur TL: User isi → Admin unit approve → SPI verifikasi. Kuota 1 User + 1 Admin per divisi / AP.
 */
class RegistrasiAuditeeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([SpiSeeder::class, RekomendasiSeeder::class]);
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    private function daftar(array $ubah = []): TestResponse
    {
        return $this->post(route('daftar.store'), array_merge([
            'entitas' => 'HOLDING', 'divisi' => 'SDM', 'peran_unit' => 'USER', 'name' => 'Budi SDM', 'nik' => '1987001',
            'email' => 'budi@contoh.id', 'password' => 'Sdm#26', 'password_confirmation' => 'Sdm#26',
        ], $ubah));
    }

    private function aktifkan(string $nik): User
    {
        $u = User::where('nik', $nik)->firstOrFail();
        $u->update(['status_akun' => 'AKTIF']);

        return $u;
    }

    public function test_form_dan_aturan_password(): void
    {
        $this->get(route('daftar'))->assertOk()->assertSee('Daftar akun tindak lanjut')->assertSee('MUJ Holding')->assertSee('PT ENM');
        $this->get(route('login'))->assertSee('Daftar di sini');

        foreach (['Ab1!' => 'min', 'Abcdef1!x' => 'max', 'abc1!' => 'huruf besar', 'Abcde!' => 'angka', 'Abcde1' => 'simbol'] as $pw => $alasan) {
            $this->daftar(['password' => $pw, 'password_confirmation' => $pw])->assertSessionHasErrors('password');
        }
        $this->daftar(['password_confirmation' => 'Sdm#27'])->assertSessionHasErrors('password');
        $this->daftar(['divisi' => ''])->assertSessionHasErrors('divisi');
        $this->daftar(['entitas' => 'MUJI', 'divisi' => '', 'bagian' => ''])->assertSessionHasErrors('bagian');
        $this->daftar(['entitas' => 'XYZ'])->assertSessionHasErrors('entitas');
        $this->assertSame(0, User::where('status_akun', 'MENUNGGU')->count());
    }

    public function test_daftar_menunggu_verifikasi_spi_lalu_bisa_masuk(): void
    {
        $this->daftar()->assertRedirect(route('login'))->assertSessionHas('success');
        $u = User::where('nik', '1987001')->firstOrFail();
        $this->assertSame(['AUDITEE', 'SDM', 'USER', 'MENUNGGU', 'Divisi SDM & Umum'], [$u->role, $u->unit_code, $u->peran_unit, $u->status_akun, $u->bagian]);

        // belum diverifikasi → tidak bisa masuk
        $this->post('/login', ['email' => 'budi@contoh.id', 'password' => 'Sdm#26'])->assertSessionHasErrors(['email' => 'Akun Anda belum diverifikasi SPI. Silakan tunggu konfirmasi dari SPI.']);
        $this->assertGuest();

        // kuota: User SDM sudah terisi, Admin SDM masih boleh
        $this->daftar(['nik' => '1987002', 'email' => 'lain@contoh.id'])->assertSessionHasErrors('peran_unit');
        $this->daftar(['nik' => '1987002', 'email' => 'admin@contoh.id', 'peran_unit' => 'ADMIN', 'name' => 'Admin SDM'])->assertRedirect(route('login'));
        $this->daftar(['nik' => '1987001', 'email' => 'x@contoh.id', 'divisi' => 'KEU'])->assertSessionHasErrors('nik');

        // SPI memverifikasi di menu Pengguna
        $this->actingAs(User::where('username', 'spi')->first());
        $this->get(route('pengguna.index'))->assertOk()->assertSee('Menunggu verifikasi SPI (2)')->assertSee('Budi SDM');
        $this->post(route('pengguna.verifikasi', $u), ['aksi' => 'tolak'])->assertSessionHasErrors('catatan');
        $this->post(route('pengguna.verifikasi', $u), ['aksi' => 'setujui'])->assertSessionHas('success');
        $admin = User::where('nik', '1987002')->first();
        $this->post(route('pengguna.verifikasi', $admin), ['aksi' => 'tolak', 'catatan' => 'Bukan PIC divisi'])->assertSessionHas('success');
        $this->post('/logout');

        // ditolak → alasan tampil saat login
        $this->post('/login', ['email' => 'admin@contoh.id', 'password' => 'Sdm#26'])->assertSessionHasErrors('email');
        $this->assertGuest();

        // aktif → masuk dengan email (bukan NIK) → dashboard unit
        $this->post('/login', ['email' => '1987001', 'password' => 'Sdm#26'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'budi@contoh.id', 'password' => 'Sdm#26'])->assertRedirect(route('home'));
        $this->get('/')->assertRedirect(route('dashboard.unit'));
        $this->get(route('dashboard.unit'))->assertOk()->assertSee('Tindak Lanjut Divisi SDM &amp; Umum', false)->assertSee('Perlu diisi / dilengkapi');
        $this->get(route('dashboard'))->assertForbidden();
        $this->get(route('pengguna.index'))->assertForbidden();
    }

    public function test_alur_user_isi_admin_approve_spi_verifikasi(): void
    {
        $r = Rekomendasi::where('unit_code', 'KEU')->where('status', 'BTL')->firstOrFail();
        $isi = ['aksi' => 'ajukan', 'tanggapan' => 'Setuju', 'rencana_aksi' => 'Rekonsiliasi', 'waktu_pelaksanaan' => 'Desember 2026',
            'realisasi' => 'Sudah direkonsiliasi', 'bukti_link' => 'https://drive.google.com/x', 'waktu_realisasi' => today()->toDateString()];

        // unit belum punya Admin → langsung ke SPI
        $this->actingAs(User::where('username', 'keu')->first())->put(route('tindak-lanjut.tanggapan', $r), $isi);
        $this->assertSame('VERIF', $r->fresh()->status);
        $r->update(['status' => 'BTL']);

        // Admin KEU terdaftar & aktif
        $this->post('/logout');
        $this->daftar(['divisi' => 'KEU', 'peran_unit' => 'ADMIN', 'name' => 'Admin Keuangan', 'nik' => '55501', 'email' => 'adm.keu@contoh.id']);
        $admin = $this->aktifkan('55501');

        // User mengajukan → menunggu approval Admin; SPI belum bisa verifikasi
        $this->actingAs(User::where('username', 'keu')->first());
        $this->get(route('tindak-lanjut.show', $r))->assertSee('Simpan &amp; ajukan ke Admin', false);
        $this->put(route('tindak-lanjut.tanggapan', $r), $isi);
        $this->assertSame('APRV', $r->fresh()->status);
        $this->post(route('tindak-lanjut.approval', $r), ['aksi' => 'setujui'])->assertForbidden();   // user bukan admin

        $this->actingAs(User::where('username', 'spi')->first());
        $this->get(route('tindak-lanjut.show', $r))->assertSee('Menunggu approval Admin');
        $this->get(route('tindak-lanjut.index', ['st' => 'APRV']))->assertOk()->assertSee($r->kode);

        // Admin mengembalikan (catatan wajib) → User melengkapi lagi
        $this->actingAs($admin);
        $this->get(route('dashboard.unit'))->assertOk()->assertSee('Menunggu approval Anda')->assertSee($r->kode);
        $this->get(route('tindak-lanjut.show', $r))->assertSee('Approval Admin');
        $this->post(route('tindak-lanjut.approval', $r), ['aksi' => 'kembalikan'])->assertSessionHasErrors('catatan_admin');
        $this->post(route('tindak-lanjut.approval', $r), ['aksi' => 'kembalikan', 'catatan_admin' => 'Lengkapi bukti'])->assertRedirect();
        $this->assertSame('BTL', $r->fresh()->status);

        // diajukan lagi → Admin setujui → Menunggu verifikasi SPI → SPI verifikasi Sesuai
        $this->actingAs(User::where('username', 'keu')->first())->put(route('tindak-lanjut.tanggapan', $r), $isi);
        $this->actingAs($admin)->post(route('tindak-lanjut.approval', $r), ['aksi' => 'setujui']);
        $this->assertSame('VERIF', $r->fresh()->status);
        $this->actingAs(User::where('username', 'spi')->first())->post(route('tindak-lanjut.verifikasi', $r), ['hasil' => 'S']);
        $this->assertSame('S', $r->fresh()->status);
        $aksi = $r->histori()->pluck('aksi')->all();
        foreach (['Tindak lanjut diajukan ke Admin unit untuk approval', 'Dikembalikan Admin unit ke User untuk dilengkapi',
            'Disetujui Admin unit, diteruskan ke SPI untuk verifikasi', 'Diverifikasi: Sesuai'] as $a) {
            $this->assertContains($a, $aksi);
        }
    }

    public function test_anak_perusahaan_melihat_seluruh_tl_entitasnya(): void
    {
        $r = Rekomendasi::first();
        $r->update(['unit_code' => 'MUJI']);
        $this->daftar(['entitas' => 'MUJI', 'divisi' => '', 'bagian' => 'Keuangan & Umum', 'nik' => '77701', 'email' => 'muji@contoh.id']);
        $u = $this->aktifkan('77701');
        $this->assertSame(['MUJI', 'Keuangan & Umum'], [$u->unit_code, $u->bagian]);

        $this->actingAs($u)->get(route('tindak-lanjut.index'))->assertOk()->assertSee($r->kode);
        $this->get(route('dashboard.unit'))->assertOk()->assertSee('Seluruh divisi/bagian');
        $lain = Rekomendasi::where('unit_code', '!=', 'MUJI')->first();
        $this->get(route('tindak-lanjut.show', $lain))->assertForbidden();
    }
}
