<?php

namespace App\Http\Controllers;

use App\Models\Spi\Penugasan;
use App\Models\Spi\Rekomendasi;
use App\Models\Spi\Unit;
use Illuminate\View\View;

/** Matriks tindak lanjut per unit (laporan ke Direksi / Komite Audit). */
class MatriksController extends Controller
{
    public function index(): View
    {
        $rs = Rekomendasi::query()->get()->groupBy('unit_code');
        $pk = Penugasan::query()->tahunIni()->selectRaw('unit_code, count(*) as n')->groupBy('unit_code')->pluck('n', 'unit_code');
        $kodeStatus = array_keys(config('spi.status_tl'));

        $rows = Unit::query()->orderBy('type')->orderBy('name')->get()->map(function ($u) use ($rs, $pk, $kodeStatus) {
            $ur = $rs->get($u->code, collect());
            $c = collect($kodeStatus)->mapWithKeys(fn ($s) => [$s => $ur->where('status', $s)->count()]);
            $basis = $ur->count() - $c['TPTD'];

            return (object) [
                'unit' => $u, 'n' => $ur->count(), 'c' => $c, 'pk' => (int) ($pk[$u->code] ?? 0),
                'pct' => $basis ? (int) round($c['S'] / $basis * 100) : null,
                'od' => $ur->filter->lewatTempo()->count(),
            ];
        });

        return view('matriks.index', ['rows' => $rows, 'kodeStatus' => $kodeStatus]);
    }
}
