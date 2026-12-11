<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * wajib_ganti_password: true bila akun memakai password standar dari SPI (akun baru / reset)
 * → saat masuk, pengguna wajib membuat password baru (middleware WajibGantiPassword).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->boolean('wajib_ganti_password')->default(false)->after('password');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn('wajib_ganti_password');
        });
    }
};
