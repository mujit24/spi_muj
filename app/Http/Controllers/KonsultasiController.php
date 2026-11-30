<?php

namespace App\Http\Controllers;

use App\Models\Spi\Penugasan;
use App\Services\Spi\PenugasanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Auditee: ajukan konsultasi ke SPI & lihat riwayatnya. */
class KonsultasiController extends Controller
{
    public function index(Request $request): View
    {
        return view('konsultasi.index', [
            'list' => Penugasan::query()->where('kategori', 'KS')->where('unit_code', $request->user()->unit_code)->latest('mulai')->get(),
        ]);
    }

    public function create(): View
    {
        return view('konsultasi.create');
    }

    public function store(Request $request, PenugasanService $svc): RedirectResponse
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:500'],
            'bentuk' => ['required', 'string', 'max:100'],
            'target' => ['required', 'date', 'after_or_equal:today'],
            'topik' => ['required', 'string', 'max:5000'],
            'link' => ['nullable', 'url', 'max:500'],
        ]);
        $svc->ajukanKonsultasi($data, $request->user());

        return redirect()->route('konsultasi.index')->with('success', 'Permintaan konsultasi terkirim ke SPI.');
    }
}
