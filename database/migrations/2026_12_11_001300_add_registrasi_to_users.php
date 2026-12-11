<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Registrasi mandiri auditee (form /daftar) + verifikasi SPI.
 *   nik            NIK pegawai (data identitas; masuk memakai email)
 *   bagian         divisi/bagian (Holding: nama divisi; AP: diisi bebas)
 *   peran_unit     USER (pengisi tindak lanjut) | ADMIN (approval sebelum ke SPI) — 1 akun per peran per divisi/AP
 *   status_akun    MENUNGGU (belum diverifikasi SPI) | AKTIF | DITOLAK — hanya AKTIF yang bisa masuk
 * Akun yang sudah ada tetap AKTIF; auditee lama menjadi peran USER.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('nik', 30)->nullable()->unique()->after('username');
            $t->string('bagian', 150)->nullable()->after('unit_code');
            $t->string('peran_unit', 10)->nullable()->after('bagian');
            $t->string('status_akun', 10)->default('AKTIF')->index()->after('peran_unit');
            $t->foreignId('diverifikasi_oleh')->nullable()->after('status_akun')->constrained('users')->nullOnDelete();
            $t->timestamp('diverifikasi_at')->nullable()->after('diverifikasi_oleh');
            $t->string('catatan_verifikasi', 500)->nullable()->after('diverifikasi_at');
        });
        DB::table('users')->where('role', 'AUDITEE')->whereNull('peran_unit')->update(['peran_unit' => 'USER']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('diverifikasi_oleh');
            $t->dropUnique(['nik']);
            $t->dropIndex(['status_akun']);
            $t->dropColumn(['nik', 'bagian', 'peran_unit', 'status_akun', 'diverifikasi_at', 'catatan_verifikasi']);
        });
    }
};
