<?php

namespace App\Http\Controllers;

use App\Models\Spi\Laporan;
use App\Models\Spi\Penugasan;
use App\Models\Spi\Rkat;
use App\Models\Spi\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Laporan hasil pengawasan (LHA/LHR/LHE/LP/LAP) — bersumber dari penugasan (Surat Tugas).
 * Views: resources/views/laporan/*
 */
class LaporanController extends Controller
{
    public function index(Request $request): View
    {
        $f = $this->filter($request, ['jenis' => 'all', 'q' => '']);

        return view('laporan.index', [
            'filter' => $f,
            'list' => Laporan::query()->tahunIni()->with(['penugasan', 'unit'])->withCount('rekomendasi')
                ->when($f['jenis'] !== 'all', fn ($q) => $q->where('jenis', $f['jenis']))
                ->when($f['q'] !== '', fn ($q) => $q->where(fn ($w) => $w->where('nomor', 'like', "%{$f['q']}%")->orWhere('judul', 'like', "%{$f['q']}%")))
                ->orderByDesc('tanggal')->orderByDesc('nomor')->get(),
            'perJenis' => Laporan::query()->tahunIni()->selectRaw('jenis, count(*) n')->groupBy('jenis')->pluck('n', 'jenis'),
        ]);
    }

    public function show(Laporan $laporan): View
    {
        $laporan->load(['penugasan.ketua', 'unit', 'rekomendasi.unit', 'rekomendasi.penugasan', 'rekomendasi.laporan']);

        return view('laporan.show', ['l' => $laporan]);
    }

    public function create(Request $request): View
    {
        $p = $request->query('penugasan') ? Penugasan::find($request->query('penugasan')) : null;

        return view('laporan.create', $this->formData() + ['l' => new Laporan([
            'penugasan_id' => $p?->id,
            'unit_code' => $p?->unit_code,
            'entitas' => $p ? ($p->unit?->type === 'Anak Perusahaan' ? $p->unit_code : 'MUJ') : 'MUJ',
            'tanggal' => today(),
            'status' => 'Terbit',
            'judul' => $p?->judul,
        ])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $l = Laporan::create($this->validasi($request) + ['created_by' => $request->user()->id]);
        $this->sinkronPenugasan($l);

        return redirect()->route('laporan.show', $l)->with('success', 'Laporan '.$l->nomor.' tersimpan & tercatat di Register Nomor SPI.');
    }

    public function edit(Laporan $laporan): View
    {
        return view('laporan.edit', $this->formData() + ['l' => $laporan]);
    }

    public function update(Request $request, Laporan $laporan): RedirectResponse
    {
        $laporan->update($this->validasi($request, $laporan));
        $this->sinkronPenugasan($laporan);

        return redirect()->route('laporan.show', $laporan)->with('success', 'Laporan '.$laporan->nomor.' diperbarui.');
    }

    public function destroy(Laporan $laporan): RedirectResponse
    {
        $nomor = $laporan->nomor;
        $laporan->delete();

        return redirect()->route('laporan.index')->with('success', 'Laporan '.$nomor.' dihapus (nomor tetap ada di register).');
    }

    private function validasi(Request $request, ?Laporan $l = null): array
    {
        $data = $request->validate([
            'nomor' => ['required', 'string', 'max:100', Rule::unique('spi_laporan', 'nomor')->ignore($l?->id)],
            'jenis' => ['required', Rule::in(array_keys(config('spi.jenis_laporan')))],
            'tanggal' => ['nullable', 'date'],
            'judul' => ['required', 'string', 'max:500'],
            'entitas' => ['nullable', 'string', 'max:100'],
            'unit_code' => ['nullable', 'exists:spi_units,code'],
            'penugasan_id' => ['nullable', 'exists:spi_penugasan,id'],
            'rkat_id' => ['nullable', 'exists:spi_rkat,id'],
            'status' => ['required', Rule::in(['Terbit', 'Draft', 'Tidak Dibuat'])],
            'link' => ['nullable', 'url:http,https', 'max:1000'],
            'keterangan' => ['nullable', 'string', 'max:3000'],
        ], ['link.url' => 'Link laporan harus berupa alamat lengkap, mis. https://drive.google.com/file/d/…/view']);
        $data['link'] = Laporan::rapikanLink($data['link'] ?? null);

        return $data;
    }

    /** No. laporan & tahap penugasan mengikuti laporan yang terbit. */
    private function sinkronPenugasan(Laporan $l): void
    {
        $p = $l->penugasan;
        if (! $p || $l->status !== 'Terbit') {
            return;
        }
        $p->update([
            'no_laporan' => $p->laporan()->where('status', 'Terbit')->orderBy('tanggal')->value('nomor'),
            'tahap' => in_array($p->tahap, ['RENCANA', 'LAKSANA', 'LAPOR'], true) ? 'SELESAI' : $p->tahap,
            'real_selesai' => $p->real_selesai ?? $l->tanggal,
        ]);
    }

    private function formData(): array
    {
        return [
            'penugasan' => Penugasan::query()->tahunIni()->orderBy('st_no')->get(['id', 'kode', 'judul', 'st_no', 'unit_code']),
            'rkatList' => Rkat::query()->where('tahun', '>=', (int) config('spi.tahun') - 1)->orderByDesc('tahun')->orderBy('urut')->get(['id', 'tahun', 'no', 'nama_kegiatan']),
            'units' => Unit::query()->where('aktif', true)->orderBy('type')->orderBy('name')->get(),
        ];
    }
}
