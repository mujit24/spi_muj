<?php

namespace App\Http\Controllers;

use App\Models\Spi\Penugasan;
use App\Models\Spi\Rekomendasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** Halaman awal sesuai peran: auditee langsung ke Tindak Lanjut. */
    public function home(Request $request): RedirectResponse
    {
        return redirect()->route($request->user()->role === 'AUDITEE' ? 'tindak-lanjut.index' : 'dashboard');
    }

    public function index(): View
    {
        $pk = Penugasan::query()->tahunIni()->with('unit')->get();
        $rs = Rekomendasi::query()->with(['unit', 'penugasan', 'laporan'])->get();

        $status = collect(array_keys(config('spi.status_tl')))->mapWithKeys(fn ($s) => [$s => $rs->where('status', $s)->count()]);
        $basis = $rs->count() - $status['TPTD'];
        $twNow = intdiv(now()->month - 1, 3) + 1;

        return view('dashboard.index', [
            'pk' => $pk,
            'rs' => $rs,
            'status' => $status,
            'pctSesuai' => $basis ? (int) round($status['S'] / $basis * 100) : 0,
            'lewatTempo' => $rs->filter->lewatTempo(),
            'risiko' => collect(config('spi.risiko'))->mapWithKeys(fn ($r) => [$r => $rs->where('risiko', $r)->count()]),
            'twNow' => $twNow,
            'berjalan' => $pk->where('triwulan', $twNow)->sortBy('mulai')->take(6),
            'mendesak' => $rs->reject->selesai()->sortBy('jatuh_tempo')->take(6),
        ]);
    }
}
