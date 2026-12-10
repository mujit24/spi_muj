<?php

namespace App\Http\Controllers;

use App\Models\Spi\Tugas;
use App\Models\Spi\TugasDokumen;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Dokumen tugas berupa link (Google Drive/Docs/Sheets, dll.) — tanpa upload berkas agar ringan.
 * Views: resources/views/tugas/_dokumen.blade.php
 */
class TugasDokumenController extends Controller
{
    public function store(Request $request, Tugas $tugas): RedirectResponse
    {
        $data = $request->validateWithBag('dokumen', [
            'jenis' => ['required', Rule::in(config('spi.tugas_dokumen'))],
            'judul' => ['required', 'string', 'max:255'],
            'link' => ['required', 'url:http,https', 'max:1000'],
        ], ['link.url' => 'Link harus alamat lengkap yang diawali https://, mis. https://drive.google.com/file/d/…/view']);

        $tugas->dokumen()->create($data + ['created_by' => $request->user()->id]);

        return redirect()->to(route('tugas.show', $tugas).'#dokumen')->with('success', 'Dokumen "'.$data['judul'].'" ditambahkan.');
    }

    public function destroy(TugasDokumen $dokumen): RedirectResponse
    {
        $t = $dokumen->tugas;
        $dokumen->delete();

        return redirect()->to(route('tugas.show', $t).'#dokumen')->with('success', 'Link dokumen dihapus.');
    }
}
