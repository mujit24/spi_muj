<?php

namespace Tests\Feature;

use App\Models\Spi\Laporan;
use App\Models\Spi\Penugasan;
use App\Models\Spi\Rkat;
use App\Models\User;
use Database\Seeders\DataRealSpi2026Seeder;
use Database\Seeders\DemoPenugasanSeeder;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RkatSpi2026Seeder;
use Database\Seeders\TindakLanjutSpi2026Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** RKAT 2026 dari sheet "RKAT Rev 26" + realisasinya, dan laporan 2026 yang ditautkan ke kegiatan RKAT. */
class RkatSpi2026Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        if (! is_file(database_path('seeders/data/rkat_spi_2026.json'))) {
            $this->markTestSkipped('Data RKAT 2026 (seeders/data) tidak tersedia.');
        }
        $this->seed([MasterDataSeeder::class, DemoPenugasanSeeder::class, TindakLanjutSpi2026Seeder::class, DataRealSpi2026Seeder::class, RkatSpi2026Seeder::class]);
    }

    private function kegiatan(string $pola): Rkat
    {
        return Rkat::where('tahun', 2026)->where('nama_kegiatan', 'like', $pola)->with('baris.realisasi')->firstOrFail();
    }

    private function kegiatanLaporan(string $nomor): ?string
    {
        return Laporan::where('nomor', $nomor)->first()?->rkat?->nama_kegiatan;
    }

    public function test_rkat_2026_dan_realisasi_dari_sheet(): void
    {
        $this->assertSame(13, Rkat::where('tahun', 2026)->count());

        $kas = $this->kegiatan('Pemeriksaan Kas dan Bank%')->baris->first();
        $this->assertSame(5.0, $kas->target);
        $this->assertSame(4.0, $kas->realisasiSampai(6));
        $this->assertSame(5.0, $kas->realisasiSampai(11));
        $this->assertSame('SELESAI', $kas->statusSampai(11));
        $this->assertStringContainsString('Target awal RKAT 2026: 8 Kegiatan', $kas->catatan);

        $kons = $this->kegiatan('Konsultansi')->baris->first();
        $this->assertTrue($kons->persen());
        $this->assertSame(100, $kons->capaian(11));

        $this->assertSame(0.0, $this->kegiatan('Reviu TJSL')->baris->first()->realisasiSampai(11));
        $this->assertSame(1.0, $this->kegiatan('Pendampingan Auditor Eksternal')->baris->first()->realisasiSampai(11));

        // dijalankan ulang tidak dobel
        $this->seed(RkatSpi2026Seeder::class);
        $this->assertSame(13, Rkat::where('tahun', 2026)->count());
    }

    public function test_laporan_2026_tertaut_ke_kegiatan_rkat(): void
    {
        $this->assertStringStartsWith('Pemeriksaan Kas dan Bank', $this->kegiatanLaporan('067/LHA/SPI/MUJ/X/2026'));
        $this->assertStringStartsWith('Pemeriksaan Kas dan Bank', $this->kegiatanLaporan('003/LHA/MUJ/SPI/I/2026'));
        $this->assertSame('Pemeriksaan Aset Tetap', $this->kegiatanLaporan('068/LHA/SPI/MUJ/X/2026'));
        $this->assertSame('Reviu atas Laporan Keuangan', $this->kegiatanLaporan('070/LHR/SPI/MUJ/X/2026'));
        $this->assertSame('Evaluasi Sistem Pengendalian Internal', $this->kegiatanLaporan('069/LHE/SPI/MUJ/X/2026'));
        $this->assertSame('Evaluasi Manajemen Risiko', $this->kegiatanLaporan('071/LHE/SPI/MUJ/X/2026'));
        $this->assertSame('Evaluasi Good Corporate Governance (GCG)', $this->kegiatanLaporan('072/LHE/SPI/MUJ/X/2026'));
        $this->assertSame('Pendampingan Auditor Eksternal', Penugasan::where('judul', 'like', 'Pendampingan Audit Eksternal%')->first()->rkat->nama_kegiatan);
        $this->assertSame(0, Laporan::where('tahun', 2026)->whereNull('rkat_id')->count(), 'semua laporan 2026 tertaut');

        $spi = User::where('username', 'spi')->firstOrFail();
        $this->actingAs($spi)->get(route('rkat.index', ['tahun' => 2026, 'bulan' => 11]))->assertOk()
            ->assertSee('Pemeriksaan Kas dan Bank')->assertSee('067/LHA/SPI/MUJ/X/2026')->assertSee('Laporan 2026');
        $this->get(route('rkat.realisasi', ['tahun' => 2026, 'bulan' => 8]))->assertOk()->assertSee('067/LHA/SPI/MUJ/X/2026');
        $this->get(route('rkat.laporan', ['tahun' => 2026, 'bulan' => 11]))->assertOk()
            ->assertSee('IV. Laporan Hasil Pengawasan s.d. November 2026')->assertSee('068/LHA/SPI/MUJ/X/2026');
        $this->get(route('rkat.laporan.unduh', ['format' => 'xlsx', 'tahun' => 2026, 'bulan' => 11]))->assertOk();

        // pilihan manual di form Laporan dipakai & tidak ditimpa
        $l = Laporan::where('nomor', '078/LHE/SPI/MUJ/X/2026')->firstOrFail();
        $kons = $this->kegiatan('Konsultansi');
        $this->get(route('laporan.edit', $l))->assertOk()->assertSee('Kegiatan RKAT yang direalisasikan');
        $this->put(route('laporan.update', $l), ['nomor' => $l->nomor, 'jenis' => $l->jenis, 'judul' => $l->judul, 'tanggal' => $l->tanggal->toDateString(),
            'status' => 'Terbit', 'rkat_id' => $kons->id])->assertRedirect();
        $this->assertSame($kons->id, $l->fresh()->rkat_id);
    }
}
