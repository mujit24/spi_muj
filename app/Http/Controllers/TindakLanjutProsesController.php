<?php

namespace App\Http\Controllers;

use App\Models\Spi\Rekomendasi;
use App\Services\Spi\WaktuTarget;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Alur tindak lanjut:
 *   Auditee mengisi Tanggapan, Rencana Aksi, Waktu Pelaksanaan, Realisasi, Bukti/Link, Waktu Realisasi
 *     → "Simpan" (draf) atau "Simpan & ajukan verifikasi" (status Menunggu Verifikasi)
 *   SPI mengisi Catatan SPI + Verifikasi SPI (Sesuai / Belum Sesuai / TPTD)
 */
class TindakLanjutProsesController extends Controller
{
    public function tanggapan(Request $request, Rekomendasi $rekomendasi): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->unit_code === $rekomendasi->unit_code, 403);
        abort_if($rekomendasi->selesai(), 422, 'Rekomendasi ini sudah selesai diverifikasi SPI.');

        $ajukan = $request->input('aksi') === 'ajukan';
        $data = $request->validate([
            'tanggapan' => ['required', 'string', 'max:10000'],
            'rencana_aksi' => ['required', 'string', 'max:10000'],
            'waktu_pelaksanaan' => ['required', 'string', 'max:255'],
            'realisasi' => [$ajukan ? 'required' : 'nullable', 'string', 'max:10000'],
            'bukti_link' => [$ajukan ? 'required' : 'nullable', 'string', 'max:2000'],
            'waktu_realisasi' => [$ajukan ? 'required' : 'nullable', 'date', 'before_or_equal:today'],
        ], [
            'realisasi.required' => 'Isi Realisasi Auditee sebelum mengajukan verifikasi.',
            'bukti_link.required' => 'Lampirkan Bukti/Link Realisasi (mis. link Google Drive) sebelum mengajukan verifikasi.',
            'waktu_realisasi.required' => 'Isi Waktu Realisasi sebelum mengajukan verifikasi.',
            'waktu_realisasi.before_or_equal' => 'Waktu Realisasi tidak boleh melewati hari ini.',
        ]);

        DB::transaction(function () use ($rekomendasi, $data, $user, $ajukan) {
            $sebelum = $rekomendasi->only(array_keys($data));
            $rekomendasi->fill($data + ['diperbarui_auditee_at' => now()]);
            if ($rekomendasi->isDirty('waktu_pelaksanaan') || ! $rekomendasi->jatuh_tempo) {
                $rekomendasi->jatuh_tempo = WaktuTarget::baca($data['waktu_pelaksanaan'], now()) ?? $rekomendasi->jatuh_tempo;
            }
            if ($ajukan) {
                $rekomendasi->status = 'VERIF';
            }
            $berubah = $rekomendasi->isDirty();
            $rekomendasi->save();

            if ($ajukan || $berubah) {
                $rekomendasi->histori()->create([
                    'tanggal' => today(), 'oleh' => $user->name, 'user_id' => $user->id,
                    'aksi' => $ajukan ? 'Tindak lanjut diajukan untuk verifikasi' : 'Tanggapan/realisasi diperbarui',
                    'catatan' => $ajukan ? $data['realisasi'] : (filled($data['realisasi'] ?? null) && ($sebelum['realisasi'] ?? null) !== $data['realisasi'] ? $data['realisasi'] : null),
                    'bukti' => $data['bukti_link'] ?? null,
                ]);
            }
        });

        return $ajukan
            ? redirect()->route('tindak-lanjut.index')->with('success', 'Tindak lanjut '.$rekomendasi->kode.' terkirim ke SPI untuk verifikasi.')
            : back()->with('success', 'Tanggapan '.$rekomendasi->kode.' tersimpan. Klik "Simpan & ajukan verifikasi" bila realisasi sudah selesai.');
    }

    public function verifikasi(Request $request, Rekomendasi $rekomendasi): RedirectResponse
    {
        abort_if($rekomendasi->selesai(), 422, 'Rekomendasi ini sudah selesai.');

        $data = $request->validate([
            'hasil' => ['required', Rule::in(['S', 'BS', 'TPTD'])],
            'catatan_spi' => ['nullable', 'required_if:hasil,BS', 'string', 'max:5000'],
        ], ['catatan_spi.required_if' => 'Catatan SPI wajib diisi untuk hasil Belum Sesuai.']);

        $aksi = ['S' => 'Diverifikasi: Sesuai', 'BS' => 'Diverifikasi: Belum Sesuai', 'TPTD' => 'Ditetapkan: Tidak Dapat Ditindaklanjuti'][$data['hasil']];
        DB::transaction(function () use ($rekomendasi, $data, $aksi, $request) {
            $rekomendasi->update(['status' => $data['hasil'], 'catatan_spi' => $data['catatan_spi'] ?? $rekomendasi->catatan_spi]);
            $rekomendasi->histori()->create([
                'tanggal' => today(), 'oleh' => $request->user()->name, 'user_id' => $request->user()->id,
                'aksi' => $aksi, 'catatan' => $data['catatan_spi'] ?? null,
            ]);
        });

        return redirect()->route('tindak-lanjut.show', $rekomendasi)->with('success', 'Verifikasi SPI: '.config('spi.status_tl.'.$data['hasil'].'.l'));
    }
}
