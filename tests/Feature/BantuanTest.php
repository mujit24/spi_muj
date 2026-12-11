<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\SpiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Bantuan & FAQ (sesuai peran) + unduh panduan PDF. */
class BantuanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SpiSeeder::class);
    }

    private function user(string $u): User
    {
        return User::where('username', $u)->firstOrFail();
    }

    public function test_faq_sesuai_peran(): void
    {
        $this->actingAs($this->user('spi'))->get(route('bantuan.index'))->assertOk()
            ->assertSee('Bantuan &amp; FAQ', false)->assertSee('Bagaimana memverifikasi pendaftaran auditee?')
            ->assertSee(route('bantuan.panduan', 'spi'))->assertSee(route('bantuan.panduan', 'auditee'));

        $this->actingAs($this->user('keu'))->get(route('bantuan.index'))->assertOk()
            ->assertSee('Apa beda tombol')->assertDontSee('Bagaimana memverifikasi pendaftaran auditee?')
            ->assertSee(route('bantuan.panduan', 'auditee'))->assertDontSee(route('bantuan.panduan', 'spi'));

        $this->actingAs($this->user('pimpinan'))->get(route('bantuan.index'))->assertOk()->assertDontSee('Bagaimana me-reset password pengguna?');
        $this->get(route('dashboard'))->assertSee(route('bantuan.index'));   // menu sidebar
    }

    public function test_unduh_panduan_pdf(): void
    {
        // panduan auditee dapat diunduh dari halaman masuk tanpa login
        $this->get(route('login'))->assertSee(route('bantuan.panduan', 'auditee'));
        $r = $this->get(route('bantuan.panduan', 'auditee'))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $r->getContent());
        $this->assertStringContainsString('Panduan-Portal-SPI-Auditee.pdf', $r->headers->get('content-disposition'));

        // panduan SPI hanya untuk SPI & Pimpinan
        $this->get(route('bantuan.panduan', 'spi'))->assertForbidden();
        $this->actingAs($this->user('keu'))->get(route('bantuan.panduan', 'spi'))->assertForbidden();
        $this->actingAs($this->user('spi'))->get(route('bantuan.panduan', 'spi'))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get('/panduan/lain.pdf')->assertNotFound();
    }
}
