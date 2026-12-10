<?php

namespace App\Http\Controllers;

use App\Models\Spi\Tugas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Papan (kanban) agenda kerja: geser kartu antar kolom To Do / Dikerjakan / Selesai.
 * Dipanggil lewat fetch() dari resources/views/tugas/_papan.blade.php, membalas HTML kartu terbaru.
 *  - ke Selesai     → tugas selesai; sub-tugas yang belum dicentang ikut dicentang
 *  - keluar Selesai → dibuka lagi tanpa mengubah centang sub-tugas
 */
class TugasPapanController extends Controller
{
    public function pindah(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tugas_id' => ['required', 'integer', 'exists:spi_tugas,id'],
            'kolom' => ['required', Rule::in(array_keys(Tugas::KOLOM_PAPAN))],
            'urutan' => ['nullable', 'array'],
            'urutan.*' => ['integer'],
        ]);
        $t = Tugas::with('sub')->findOrFail($data['tugas_id']);
        $user = $request->user();
        $asal = $t->kolomPapan();
        $ke = $data['kolom'];

        DB::transaction(function () use ($t, $asal, $ke, $data, $user) {
            if ($asal !== $ke) {
                if ($ke === 'selesai') {
                    $t->sub()->whereNull('selesai_at')->update(['selesai_at' => now(), 'selesai_oleh' => $user->id]);
                    $t->update(['selesai_at' => now()]);
                } else {
                    $t->update(['tahap' => $ke, 'selesai_at' => null]
                        + ($asal === 'selesai' && $t->progres_manual >= 100 ? ['progres_manual' => 90] : []));
                }
                $t->unsetRelation('sub');
                $t->updates()->create(['user_id' => $user->id, 'progres' => $t->progres(), 'catatan' => 'Dipindah ke '.Tugas::KOLOM_PAPAN[$ke].' (papan).']);
            }

            // urutan kartu di kolom tujuan
            foreach (array_values($data['urutan'] ?? []) as $i => $id) {
                Tugas::query()->whereKey($id)->update(['urut' => $i + 1]);
            }
        });

        $t->refresh()->load(['sub', 'pic', 'penugasan'])->loadCount('dokumen');

        return response()->json([
            'kolom' => $t->kolomPapan(),
            'pesan' => $asal === $ke ? 'Urutan disimpan.' : '"'.$t->judul.'" → '.Tugas::KOLOM_PAPAN[$t->kolomPapan()].' ('.$t->progres().'%).',
            'html' => view('tugas._kartu', ['t' => $t, 'spi' => true])->render(),
        ]);
    }
}
