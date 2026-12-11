<?php

namespace Database\Seeders;

use App\Models\Spi\Setting;
use App\Models\Spi\TimAuditor;
use App\Models\Spi\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Master data Portal SPI: unit, tim SPI, pengaturan, akun awal.
 * Aman dijalankan ulang: data dicocokkan berdasarkan kode/username.
 */
class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(file_get_contents(__DIR__.'/data/spi_seed.json'), true);

        DB::transaction(function () use ($data) {
            foreach ($data['units'] as $u) {
                Unit::updateOrCreate(['code' => $u['code']], ['name' => $u['name'], 'type' => $u['type']]);
            }

            $tim = [];
            foreach ($data['team'] as $t) {
                $tim[$t['id']] = TimAuditor::updateOrCreate(['kode' => $t['id']], [
                    'nik' => $t['nik'] ?: null,
                    'nama' => $t['nama'],
                    'jabatan' => $t['jabatan'],
                    'is_kepala' => ! empty($t['kepala']),
                ])->id;
            }

            foreach ($data['cfg'] as $k => $v) {
                Setting::put($k, $v);
            }

            // Akun awal. Password TIDAK disimpan di kode (repo publik):
            // diambil dari SPI_SEED_PASSWORD di .env, atau dibuat acak & ditampilkan sekali di terminal.
            $akun = [
                ['spi', 'Admin SPI', 'SPI', null],
                ['kaspi', 'Kepala SPI', 'SPI', null],
                ['pimpinan', 'Direksi / Komite Audit', 'PIMPINAN', null],
                ['keu', 'PIC Divisi Keuangan', 'AUDITEE', 'KEU'],
                ['enm', 'PIC PT ENM', 'AUDITEE', 'ENM'],
            ];
            foreach ($akun as [$u, $nama, $role, $unit]) {
                $user = User::firstOrNew(['username' => $u]);
                $user->fill(['name' => $nama, 'email' => $u.'@spi.local', 'role' => $role, 'unit_code' => $unit, 'peran_unit' => $role === 'AUDITEE' ? 'USER' : null]);
                if (! $user->exists) {
                    $pass = env('SPI_SEED_PASSWORD') ?: Str::password(14, symbols: false);
                    $user->password = $pass;   // di-hash otomatis (cast 'hashed')
                    $this->command?->info("Akun baru {$u} — password: ".(env('SPI_SEED_PASSWORD') ? '(SPI_SEED_PASSWORD)' : $pass));
                }
                $user->save();
            }
        });
    }
}
