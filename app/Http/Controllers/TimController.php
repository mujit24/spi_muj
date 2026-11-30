<?php

namespace App\Http\Controllers;

use App\Models\Spi\Penugasan;
use App\Models\Spi\TimAuditor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Anggota Tim SPI (NIK & jabatan tampil di Surat Tugas). Tampil di halaman Pengaturan. */
class TimController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nik' => ['nullable', 'string', 'max:30'],
            'nama' => ['required', 'string', 'max:150'],
            'jabatan' => ['required', 'string', 'max:200'],
        ]);

        TimAuditor::create([
            'kode' => 'T'.Str::lower(Str::random(8)),
            'nik' => $data['nik'] ?: null,
            'nama' => trim($data['nama']),
            'jabatan' => trim($data['jabatan']),
        ]);

        return back()->with('success', 'Anggota tim ditambahkan.');
    }

    public function destroy(string $kode): RedirectResponse
    {
        $t = TimAuditor::query()->where('kode', $kode)->firstOrFail();
        if ($t->is_kepala) {
            return back()->with('error', 'Penandatangan tidak dapat dihapus.');
        }
        $dipakai = Penugasan::query()->where('ketua_id', $t->id)->exists()
            || DB::table('spi_penugasan_anggota')->where('tim_id', $t->id)->exists();
        if ($dipakai) {
            return back()->with('error', $t->nama.' masih tercatat di penugasan — tidak dihapus.');
        }
        $t->delete();

        return back()->with('success', 'Anggota tim dihapus.');
    }
}
