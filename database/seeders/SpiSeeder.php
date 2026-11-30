<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/** Master data + penugasan contoh — dipakai test otomatis. */
class SpiSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([MasterDataSeeder::class, DemoPenugasanSeeder::class]);
    }
}
