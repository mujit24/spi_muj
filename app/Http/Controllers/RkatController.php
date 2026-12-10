<?php

namespace App\Http\Controllers;

use App\Models\Spi\Rkat;
use App\Models\Spi\RkatBaris;
use App\Services\Spi\RkatRekap;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Penyusunan RKAT SPI MUJ Group: kegiatan + rencana per entitas (Holding / MUJI / ENM).
 * Tampilan: resources/views/rkat/*. Realisasi → RkatRealisasiController, laporan bulanan → RkatLaporanController.
 */
class RkatController extends Controller
{
    /** Filter bersama (tahun, entitas, bulan) untuk semua tab RKAT. */
    public static function filterRkat(Request $request): array
    {
        $daftar = Rkat::daftarTahun();
        $tahun = (int) $request->query('tahun', $daftar[0]);
        $entitas = strtoupper((string) $request->query('entitas', 'GROUP'));
        $bulan = (int) $request->query('bulan', RkatRekap::bulanBawaan($tahun));

        return [
            'tahun' => $tahun,
            'entitas' => in_array($entitas, RkatRekap::ENTITAS, true) ? $entitas : 'GROUP',
            'bulan' => max(1, min(12, $bulan)),
            'daftarTahun' => array_values(array_unique(array_merge($daftar, [$tahun]))),
        ];
    }

    public function index(Request $request): View
    {
        $f = static::filterRkat($request);

        return view('rkat.index', ['f' => $f, 'tab' => 'rencana'] + RkatRekap::buat($f['tahun'], $f['bulan'], $f['entitas']));
    }

    public function create(Request $request): View
    {
        $f = static::filterRkat($request);
        $k = new Rkat(['tahun' => $f['tahun']]);
        $baris = collect(array_keys(config('spi.rkat_entitas')))
            ->when($f['entitas'] !== 'GROUP', fn ($c) => $c->filter(fn ($e) => $e === $f['entitas']))
            ->map(fn ($e) => new RkatBaris(['entitas' => $e, 'pic' => config('spi.rkat_entitas.'.$e)[2], 'target' => 1, 'satuan' => 'Kegiatan', 'bulan_mulai' => 1, 'bulan_selesai' => 12]));
        $k->setRelation('baris', $baris->values());

        return view('rkat.create', ['k' => $k, 'f' => $f]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);
        $k = DB::transaction(function () use ($data) {
            $k = Rkat::create(collect($data)->except('baris')->all() + [
                'urut' => (int) Rkat::query()->where('tahun', $data['tahun'])->max('urut') + 1,
            ]);
            $this->simpanBaris($k, $data['baris']);

            return $k;
        });

        return redirect()->route('rkat.index', ['tahun' => $k->tahun])->with('success', 'Kegiatan RKAT "'.$k->nama_kegiatan.'" ditambahkan.');
    }

    public function edit(Request $request, Rkat $rkat): View
    {
        $rkat->load('baris');

        return view('rkat.edit', ['k' => $rkat, 'f' => static::filterRkat($request->merge(['tahun' => $rkat->tahun]))]);
    }

    public function update(Request $request, Rkat $rkat): RedirectResponse
    {
        $data = $this->validasi($request);
        DB::transaction(function () use ($rkat, $data) {
            $rkat->update(collect($data)->except('baris')->all());
            $this->simpanBaris($rkat, $data['baris']);
        });

        return redirect()->route('rkat.index', ['tahun' => $rkat->tahun])->with('success', 'Kegiatan RKAT "'.$rkat->nama_kegiatan.'" diperbarui.');
    }

    public function destroy(Rkat $rkat): RedirectResponse
    {
        $rkat->delete();

        return redirect()->route('rkat.index', ['tahun' => $rkat->tahun])->with('success', 'Kegiatan RKAT "'.$rkat->nama_kegiatan.'" dihapus.');
    }

    /** Baris lama yang tidak dikirim lagi dihapus (beserta realisasinya); baris dengan id diperbarui. */
    private function simpanBaris(Rkat $k, array $baris): void
    {
        $simpan = [];
        foreach (array_values($baris) as $i => $b) {
            [$m, $s] = filled($b['bulan_mulai'] ?? null) ? [(int) $b['bulan_mulai'], (int) $b['bulan_selesai']] : RkatBaris::bulanDariWaktu($b['waktu'] ?? null);
            $isi = collect($b)->except('id')->all() + ['bulan_mulai' => $m, 'bulan_selesai' => max($m, $s), 'urut' => $i + 1];
            $row = filled($b['id'] ?? null) ? $k->baris()->whereKey($b['id'])->first() : null;
            $row ? $row->update($isi) : $row = $k->baris()->create($isi);
            $simpan[] = $row->id;
        }
        $k->baris()->whereNotIn('id', $simpan)->delete();
    }

    private function validasi(Request $request): array
    {
        // baris tanpa auditee & PIC dianggap kosong
        $request->merge(['baris' => array_values(array_filter((array) $request->input('baris', []), fn ($b) => filled($b['auditee'] ?? null) || filled($b['pic'] ?? null)))]);

        return $request->validate([
            'tahun' => ['required', 'integer', 'between:2020,2100'],
            'no' => ['nullable', 'string', 'max:10'],
            'nama_risiko' => ['nullable', 'string', 'max:255'],
            'nama_kegiatan' => ['required', 'string', 'max:255'],
            'tujuan' => ['nullable', 'string', 'max:2000'],
            'output' => ['nullable', 'string', 'max:2000'],
            'baris' => ['required', 'array', 'min:1'],
            'baris.*.id' => ['nullable', 'integer'],
            'baris.*.entitas' => ['required', Rule::in(array_keys(config('spi.rkat_entitas')))],
            'baris.*.auditee' => ['nullable', 'string', 'max:255'],
            'baris.*.pic' => ['nullable', 'string', 'max:60'],
            'baris.*.anggaran' => ['nullable', 'integer', 'min:0'],
            'baris.*.anggaran_ket' => ['nullable', 'string', 'max:60'],
            'baris.*.durasi_hari' => ['nullable', 'integer', 'min:0', 'max:366'],
            'baris.*.waktu' => ['nullable', 'string', 'max:60'],
            'baris.*.bulan_mulai' => ['nullable', 'integer', 'between:1,12'],
            'baris.*.bulan_selesai' => ['nullable', 'integer', 'between:1,12'],
            'baris.*.satuan' => ['nullable', 'string', 'max:60'],
            'baris.*.target' => ['required', 'numeric', 'min:0', 'max:999999'],
            'baris.*.catatan' => ['nullable', 'string', 'max:1000'],
        ], [
            'baris.required' => 'Isi minimal satu baris rencana entitas (auditee / PIC).',
        ], [
            'nama_kegiatan' => 'nama kegiatan', 'baris.*.target' => 'target', 'baris.*.entitas' => 'entitas',
            'baris.*.anggaran' => 'anggaran', 'baris.*.durasi_hari' => 'durasi',
        ]);
    }
}
