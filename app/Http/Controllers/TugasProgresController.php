<?php

namespace App\Http\Controllers;

use App\Models\Spi\Tugas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Update progres pekerjaan (dari daftar maupun detail tugas):
 * - tugas dengan sub-tugas  → centang sub-tugas yang sudah selesai
 * - tugas tanpa sub-tugas   → geser persentase (100% = selesai)
 * Setiap update + catatan masuk riwayat (spi_tugas_update).
 * Views: resources/views/tugas/_modal_progres.blade.php, _riwayat.blade.php
 */
class TugasProgresController extends Controller
{
    public function update(Request $request, Tugas $tugas): RedirectResponse
    {
        $data = $request->validate([
            'progres' => ['nullable', 'integer', 'min:0', 'max:100'],
            'sub' => ['nullable', 'array'],
            'sub.*' => ['integer'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ]);
        $sebelum = $tugas->progres();
        $user = $request->user();

        DB::transaction(function () use ($tugas, $data, $user) {
            $sub = $tugas->sub()->get();
            if ($sub->isNotEmpty()) {
                $selesai = array_map('intval', $data['sub'] ?? []);
                foreach ($sub as $s) {
                    $harus = in_array($s->id, $selesai, true);
                    if ($harus && ! $s->selesai_at) {
                        $s->update(['selesai_at' => now(), 'selesai_oleh' => $user->id]);
                    } elseif (! $harus && $s->selesai_at) {
                        $s->update(['selesai_at' => null, 'selesai_oleh' => null]);
                    }
                }
            } elseif (isset($data['progres'])) {
                $p = (int) $data['progres'];
                $tugas->update([
                    'progres_manual' => $p,
                    'selesai_at' => $p >= 100 ? ($tugas->selesai_at ?? now()) : null,
                ]);
            }
        });

        $tugas->refresh();
        $sesudah = $tugas->progres();
        $catatan = trim((string) ($data['catatan'] ?? ''));
        if ($sesudah === $sebelum && $catatan === '') {
            return back()->with('success', 'Tidak ada perubahan progres.');
        }
        $tugas->catatUpdate($user->id, $catatan ?: null);

        $pesan = $tugas->selesai()
            ? '"'.$tugas->judul.'" selesai (100%).'
            : 'Progres "'.$tugas->judul.'" '.($sesudah === $sebelum ? 'tetap '.$sesudah.'%' : $sebelum.'% → '.$sesudah.'%').($catatan ? ' · catatan tersimpan' : '').'.';

        return back()->with('success', $pesan);
    }
}
