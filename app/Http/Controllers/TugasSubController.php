<?php

namespace App\Http\Controllers;

use App\Models\Spi\Tugas;
use App\Models\Spi\TugasSub;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Sub-tugas (checklist) di halaman detail tugas. Setiap perubahan memperbarui progres & status tugas induk.
 * Views: resources/views/tugas/_sub.blade.php
 */
class TugasSubController extends Controller
{
    public function store(Request $request, Tugas $tugas): RedirectResponse
    {
        $data = $this->validasi($request);
        $tugas->sub()->create($data + ['urut' => (int) $tugas->sub()->max('urut') + 1]);

        return $this->kembali($tugas, 'Sub-tugas ditambahkan.');
    }

    public function update(Request $request, TugasSub $sub): RedirectResponse
    {
        $sub->update($this->validasi($request));

        return $this->kembali($sub->tugas, 'Sub-tugas diperbarui.');
    }

    /** Centang / batal centang. */
    public function centang(Request $request, TugasSub $sub): RedirectResponse
    {
        $sub->update($sub->selesai_at
            ? ['selesai_at' => null, 'selesai_oleh' => null]
            : ['selesai_at' => now(), 'selesai_oleh' => $request->user()->id]);

        $t = $sub->tugas->fresh('sub');
        $t->catatUpdate($request->user()->id, ($sub->selesai_at ? '✓ ' : '↺ Batal: ').$sub->judul);
        $pesan = $t->selesai() ? 'Semua sub-tugas selesai — tugas otomatis ditandai Selesai.' : 'Progres tugas '.$t->progres().'%.';

        return $this->kembali($t, $pesan);
    }

    public function destroy(TugasSub $sub): RedirectResponse
    {
        $t = $sub->tugas;
        $sub->delete();

        return $this->kembali($t, 'Sub-tugas dihapus.');
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'tenggat' => ['nullable', 'date'],
        ]);
    }

    private function kembali(Tugas $t, string $pesan): RedirectResponse
    {
        return redirect()->to(route('tugas.show', $t).'#sub-tugas')->with('success', $pesan);
    }
}
