<?php

namespace App\Http\Controllers;

use App\Models\Spi\Penugasan;
use App\Models\Spi\Rekomendasi;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** Halaman awal sesuai peran: auditee ke dashboard unitnya. */
    public function home(Request $request): RedirectResponse
    {
        return redirect()->route($request->user()->role === 'AUDITEE' ? 'dashboard.unit' : 'dashboard');
    }

    /**
     * Dashboard auditee: tindak lanjut unitnya — divisi (MUJ Holding) atau seluruh anak perusahaan (AP).
     * Admin unit juga melihat antrean approval-nya. View: dashboard/unit.blade.php
     */
    public function unit(Request $request): View
    {
        $user = $request->user()->load('unit');
        $rs = Rekomendasi::query()->terlihatOleh($user)->with(['laporan', 'penugasan'])->orderBy('jatuh_tempo')->orderBy('id')->get();
        $status = collect(array_keys(config('spi.status_tl')))->mapWithKeys(fn ($s) => [$s => $rs->where('status', $s)->count()]);
        $basis = $rs->count() - $status['TPTD'];

        return view('dashboard.unit', [
            'user' => $user,
            'rs' => $rs,
            'status' => $status,
            'pctSesuai' => $basis ? (int) round($status['S'] / $basis * 100) : 0,
            'lewatTempo' => $rs->filter->lewatTempo()->values(),
            // perlu diisi/dilengkapi oleh User: belum ditindaklanjuti atau dikembalikan (Belum Sesuai)
            'perluIsi' => $rs->whereIn('status', ['BTL', 'BS'])->values(),
            'menungguApproval' => $rs->where('status', 'APRV')->values(),
            'perPemeriksaan' => $rs->groupBy(fn (Rekomendasi $r) => $r->namaPemeriksaan())
                ->map(fn ($g) => ['total' => $g->count(), 'sesuai' => $g->where('status', 'S')->count(), 'nomor' => $g->first()->nomorLaporan()])
                ->sortByDesc('total'),
            'adaAdmin' => User::adaAdminAktif($user->unit_code),
        ]);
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
