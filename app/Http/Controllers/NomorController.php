<?php

namespace App\Http\Controllers;

use App\Models\Spi\Laporan;
use App\Models\Spi\NomorSpi;
use App\Models\Spi\Penugasan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Register Nomor SPI (sheet "8. Nomor SPI"). Nomor ST/PKA/laporan tercatat otomatis;
 * surat lain (PEMB, KONF, ND, …) dicatat lewat halaman ini.
 * Views: resources/views/nomor/*
 */
class NomorController extends Controller
{
    public function index(Request $request): View
    {
        $f = $this->filter($request, ['kategori' => 'all', 'q' => '']);
        $list = NomorSpi::query()->tahunIni()->with('penugasan')
            ->when($f['kategori'] !== 'all', fn ($q) => $q->where('kategori', $f['kategori']))
            ->when($f['q'] !== '', fn ($q) => $q->where(fn ($w) => $w->where('nomor', 'like', "%{$f['q']}%")->orWhere('keterangan', 'like', "%{$f['q']}%")->orWhere('entitas', 'like', "%{$f['q']}%")))
            ->orderBy('urut')->orderBy('sub')->get();

        return view('nomor.index', [
            'filter' => $f,
            'list' => $list,
            // nomor laporan → laporannya (untuk tombol "Lihat" link dokumen)
            'laporan' => Laporan::query()->whereIn('nomor', $list->pluck('nomor'))->get()->keyBy('nomor'),
            'perKategori' => NomorSpi::query()->tahunIni()->selectRaw('kategori, count(*) n')->groupBy('kategori')->pluck('n', 'kategori'),
            'berikutnya' => NomorSpi::berikutnya(),
        ]);
    }

    public function create(): View
    {
        return view('nomor.create', $this->formData() + ['n' => new NomorSpi(['tanggal' => today(), 'entitas' => 'MUJ', 'kategori' => 'PEMB'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $n = NomorSpi::create($this->validasi($request) + ['created_by' => $request->user()->id]);

        return redirect()->route('nomor.index')->with('success', 'Nomor '.$n->nomor.' dicatat.');
    }

    public function edit(NomorSpi $nomor): View
    {
        return view('nomor.edit', $this->formData() + ['n' => $nomor]);
    }

    public function update(Request $request, NomorSpi $nomor): RedirectResponse
    {
        $nomor->update($this->validasi($request, $nomor));

        return redirect()->route('nomor.index')->with('success', 'Nomor '.$nomor->nomor.' diperbarui.');
    }

    public function destroy(NomorSpi $nomor): RedirectResponse
    {
        $teks = $nomor->nomor;
        $nomor->delete();

        return redirect()->route('nomor.index')->with('success', 'Nomor '.$teks.' dihapus dari register.');
    }

    private function validasi(Request $request, ?NomorSpi $n = null): array
    {
        return $request->validate([
            'nomor' => ['required', 'string', 'max:100', 'regex:/^\d{1,4}(\.\d+)?\//', Rule::unique('spi_nomor', 'nomor')->ignore($n?->id), $this->urutBelumDipakai($n)],
            'kategori' => ['required', Rule::in(array_keys(config('spi.kategori_nomor')))],
            'tanggal' => ['nullable', 'date'],
            'entitas' => ['nullable', 'string', 'max:100'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
            'status' => ['nullable', 'string', 'max:50'],
            'penugasan_id' => ['nullable', 'exists:spi_penugasan,id'],
        ], ['nomor.regex' => 'Nomor harus diawali angka urut, mis. 081/PEMB/SPI/MUJ/XI/2026.']);
    }

    /** Angka urut (mis. 081 / 077.1) tidak boleh dipakai dua kali dalam satu tahun. */
    private function urutBelumDipakai(?NomorSpi $n): \Closure
    {
        return function (string $attr, mixed $v, \Closure $fail) use ($n) {
            [$urut, $sub, , $thn] = NomorSpi::urai((string) $v);
            if (! $urut) {
                return;
            }
            $dipakai = NomorSpi::query()->where('tahun', $thn ?? config('spi.tahun'))->where('urut', $urut)
                ->when($sub, fn ($q) => $q->where('sub', $sub), fn ($q) => $q->whereNull('sub'))
                ->when($n, fn ($q) => $q->whereKeyNot($n->id))->value('nomor');
            if ($dipakai) {
                $fail('Angka urut '.sprintf('%03d', $urut).$sub.' sudah dipakai ('.$dipakai.'). Nomor berikutnya: '.sprintf('%03d', NomorSpi::berikutnya()).'.');
            }
        };
    }

    private function formData(): array
    {
        return [
            'penugasan' => Penugasan::query()->tahunIni()->orderBy('st_no')->get(['id', 'kode', 'judul', 'st_no']),
            'berikutnya' => NomorSpi::berikutnya(),
        ];
    }
}
