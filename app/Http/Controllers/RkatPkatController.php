<?php

namespace App\Http\Controllers;

use App\Models\Spi\Laporan;
use App\Models\Spi\Penugasan;
use App\Models\Spi\Rkat;
use App\Models\Spi\Unit;
use App\Services\Spi\RkatTautan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Tab "PKAT & Laporan" di RKAT MUJ Group: penugasan (PKAT & non-PKAT) per tahun beserta
 * nomor laporan hasil & link dokumennya. Filter entitas mengikuti tab RKAT lain.
 * Entitas penugasan/laporan ditentukan dari unit: ENM → ENM, MUJI → MUJI, selainnya → MUJ Holding.
 */
class RkatPkatController extends Controller
{
    public function index(Request $request): View
    {
        $f = RkatController::filterRkat($request);
        $filter = $this->filter($request, ['kat' => 'all', 'tw' => 'all', 'unit' => 'all', 'jenis' => 'all', 'q' => '']);
        $kode = fn (?string $unit, ?string $teks = null) => RkatTautan::entitas($unit, $teks);
        $cocok = fn (string $e) => $f['entitas'] === 'GROUP' || $f['entitas'] === $e;

        $ambil = fn (array $flt) => Penugasan::query()->where('tahun', $f['tahun'])->filter($flt)->with(['unit', 'ketua', 'laporan'])
            ->orderBy('triwulan')->orderBy('mulai')->get()
            ->filter(fn (Penugasan $p) => $cocok($kode($p->unit_code)))->values();
        $semua = $ambil([]);
        $list = $ambil($filter);

        // laporan tahun ini yang tidak terkait penugasan (mis. laporan khusus) tetap ditampilkan
        $lain = Laporan::query()->where('tahun', $f['tahun'])->whereNull('penugasan_id')->orderBy('tanggal')->orderBy('nomor')->get()
            ->filter(fn (Laporan $l) => $cocok($kode($l->unit_code, $l->entitas)))->values();

        $lapSemua = $semua->flatMap->laporan->concat($lain);

        return view('rkat.index', [
            'f' => $f, 'tab' => 'pkat', 'filter' => $filter,
            'labelEntitas' => Rkat::labelEntitas($f['entitas']),
            'list' => $list, 'lain' => $lain,
            'perKategori' => $semua->countBy('kategori'),
            'units' => Unit::query()->orderBy('type')->orderBy('name')->get(),
            'ringkasPkat' => [
                'penugasan' => $semua->count(),
                'selesai' => $semua->where('tahap', 'SELESAI')->count(),
                'laporan' => $lapSemua->count(),
                'berlink' => $lapSemua->filter(fn (Laporan $l) => $l->urlLihat())->count(),
            ],
        ]);
    }

    /** Halaman lama "PKAT {tahun}" → tab PKAT di RKAT MUJ Group (filter dibawa). */
    public function lama(Request $request): RedirectResponse
    {
        return redirect()->route('rkat.pkat', ['tahun' => config('spi.tahun'), 'entitas' => 'GROUP'] + $request->only(['kat', 'tw', 'unit', 'jenis', 'q']));
    }
}
