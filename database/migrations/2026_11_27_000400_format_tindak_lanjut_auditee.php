<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Format Tindak Lanjut SPI (sesuai Google Sheets "TINDAK LANJUT SPI 26"):
 *   No · User · Pemeriksaan · Keterangan · Kondisi · Risiko · Rekomendasi ·
 *   Tanggapan Auditee · Rencana Aksi · Waktu Pelaksanaan · Realisasi Auditee ·
 *   Bukti/Link Realisasi · Waktu Realisasi · Catatan SPI · Verifikasi SPI
 *
 * + penyesuaian unit: Divisi TI & Divisi Operasi dihapus (TI → Divisi SDM & Umum,
 *   Operasi → Divisi SPB), ditambah Divisi Sekretaris Perusahaan & Divisi SPB.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spi_rekomendasi', function (Blueprint $table) {
            // temuan dari entry meeting/pemeriksaan di luar aplikasi tidak selalu punya penugasan
            $table->foreignId('penugasan_id')->nullable()->change();
            $table->enum('risiko', ['Tinggi', 'Sedang', 'Rendah'])->nullable()->change();   // level risiko (opsional)
            $table->date('jatuh_tempo')->nullable()->change();                               // hasil baca "Waktu Pelaksanaan"

            $table->unsignedSmallInteger('no_urut')->nullable()->after('kode');
            $table->string('user_pic', 150)->nullable()->after('unit_code');                 // kolom "User", mis. Div. SDM & Umum (Umum)
            $table->string('pemeriksaan', 255)->nullable()->after('user_pic');
            $table->text('keterangan')->nullable()->after('pemeriksaan');
            $table->text('uraian_risiko')->nullable()->after('temuan');                      // kolom "Risiko" (uraian)

            // diisi auditee
            $table->text('tanggapan')->nullable()->after('rekomendasi');
            $table->text('rencana_aksi')->nullable()->after('tanggapan');
            $table->string('waktu_pelaksanaan', 255)->nullable()->after('rencana_aksi');
            $table->text('realisasi')->nullable()->after('waktu_pelaksanaan');
            $table->text('bukti_link')->nullable()->after('realisasi');
            $table->date('waktu_realisasi')->nullable()->after('bukti_link');

            // diisi SPI
            $table->text('catatan_spi')->nullable()->after('waktu_realisasi');

            $table->timestamp('diperbarui_auditee_at')->nullable();
            $table->string('sidik', 40)->nullable()->index();                                // hash kondisi+rekomendasi untuk import ulang
        });

        // ---- unit ----
        $now = now();
        foreach ([['SEKPER', 'Divisi Sekretaris Perusahaan'], ['SPB', 'Divisi Strategis & Pengembangan Bisnis']] as [$code, $name]) {
            DB::table('spi_units')->updateOrInsert(['code' => $code], ['name' => $name, 'type' => 'Divisi', 'aktif' => true, 'created_at' => $now, 'updated_at' => $now]);
        }
        foreach (['TI' => 'SDM', 'OPS' => 'SPB'] as $lama => $baru) {
            if (! DB::table('spi_units')->where('code', $lama)->exists()) {
                continue;
            }
            DB::table('spi_penugasan')->where('unit_code', $lama)->update(['unit_code' => $baru]);
            DB::table('spi_rekomendasi')->where('unit_code', $lama)->update(['unit_code' => $baru]);
            DB::table('users')->where('unit_code', $lama)->update(['unit_code' => $baru]);
            DB::table('spi_units')->where('code', $lama)->delete();
        }
    }

    public function down(): void
    {
        Schema::table('spi_rekomendasi', function (Blueprint $table) {
            $table->dropIndex(['sidik']);
            $table->dropColumn(['no_urut', 'user_pic', 'pemeriksaan', 'keterangan', 'uraian_risiko', 'tanggapan', 'rencana_aksi',
                'waktu_pelaksanaan', 'realisasi', 'bukti_link', 'waktu_realisasi', 'catatan_spi', 'diperbarui_auditee_at', 'sidik']);
        });
        // unit TI/OPS tidak dikembalikan otomatis (data sudah dipindah ke SDM/SPB)
    }
};
