<?php

namespace App\Http\Controllers;

use App\Models\Spi\RkatBaris;
use App\Models\Spi\RkatRealisasi;
use App\Services\Spi\Fmt;
use App\Services\Spi\RkatRekap;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Input realisasi RKAT per bulan (semua baris entitas terpilih dalam satu form). */
class RkatRealisasiController extends Controller
{
    public function index(Request $request): View
    {
        $f = RkatController::filterRkat($request);

        return view('rkat.index', ['f' => $f, 'tab' => 'realisasi'] + RkatRekap::buat($f['tahun'], $f['bulan'], $f['entitas']));
    }

    public function simpan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tahun' => ['required', 'integer'],
            'bulan' => ['required', 'integer', 'between:1,12'],
            'entitas' => ['required', Rule::in(RkatRekap::ENTITAS)],
            'r' => ['array'],
            'r.*.jumlah' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'r.*.biaya' => ['nullable', 'integer', 'min:0'],
            'r.*.status' => ['nullable', Rule::in(array_keys(config('spi.rkat_status')))],
            'r.*.keterangan' => ['nullable', 'string', 'max:2000'],
            'r.*.link' => ['nullable', 'string', 'max:1000'],
        ], [], ['r.*.jumlah' => 'realisasi', 'r.*.biaya' => 'biaya', 'r.*.link' => 'link dokumen']);

        $bulan = (int) $data['bulan'];
        $ids = RkatBaris::query()->whereIn('id', array_keys($data['r'] ?? []))
            ->whereHas('rkat', fn ($q) => $q->where('tahun', $data['tahun']))->pluck('id')->all();

        $n = 0;
        DB::transaction(function () use ($data, $ids, $bulan, $request, &$n) {
            foreach ($ids as $id) {
                $r = $data['r'][$id];
                // status kosong ("tidak berubah") / "Belum mulai" tanpa isian lain = tidak ada realisasi
                $kosong = ! filled($r['jumlah'] ?? null) && ! filled($r['biaya'] ?? null) && ! filled($r['keterangan'] ?? null)
                    && ! filled($r['link'] ?? null) && in_array($r['status'] ?? '', ['', 'BELUM'], true);
                $lama = RkatRealisasi::query()->where('baris_id', $id)->where('bulan', $bulan)->first();
                if ($kosong) {
                    $lama?->delete();

                    continue;
                }
                $isi = [
                    'jumlah' => (float) ($r['jumlah'] ?? 0), 'biaya' => filled($r['biaya'] ?? null) ? (int) $r['biaya'] : null,
                    'status' => ($r['status'] ?? null) ?: ($lama?->status ?? ((float) ($r['jumlah'] ?? 0) > 0 ? 'BERJALAN' : 'BELUM')), 'keterangan' => $r['keterangan'] ?? null, 'link' => $r['link'] ?? null,
                ];
                $lama ??= new RkatRealisasi(['baris_id' => $id, 'bulan' => $bulan]);
                $lama->fill($isi);
                if ($lama->isDirty()) {
                    $lama->updated_by = $request->user()->id;
                    $lama->save();
                    $n++;
                }
            }
        });

        return redirect()->route('rkat.realisasi', ['tahun' => $data['tahun'], 'bulan' => $bulan, 'entitas' => $data['entitas']])
            ->with('success', $n ? 'Realisasi '.Fmt::BULAN[$bulan - 1]." {$data['tahun']}: {$n} baris tersimpan." : 'Tidak ada perubahan realisasi.');
    }
}
