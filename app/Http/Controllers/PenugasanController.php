<?php

namespace App\Http\Controllers;

use App\Http\Requests\PenugasanRequest;
use App\Models\Spi\Penugasan;
use App\Models\Spi\Setting;
use App\Models\Spi\TimAuditor;
use App\Models\Spi\Unit;
use App\Services\Spi\DokumenDefault;
use App\Services\Spi\PenugasanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Menu "PKAT 2026" (daftar) + "Input Penugasan" (create/edit).
 * Views: resources/views/penugasan/{index,create,edit,show,_form,_table,_filter,...}.blade.php
 */
class PenugasanController extends Controller
{
    public function __construct(private PenugasanService $svc) {}

    public function index(Request $request): View
    {
        $filter = $this->filter($request, ['kat' => 'all', 'tw' => 'all', 'unit' => 'all', 'jenis' => 'all', 'q' => '']);

        return view('penugasan.index', [
            'filter' => $filter,
            'list' => Penugasan::query()->tahunIni()->with(['unit', 'ketua'])->filter($filter)->orderBy('triwulan')->orderBy('mulai')->get(),
            'perKategori' => Penugasan::query()->tahunIni()->selectRaw('kategori, count(*) as n')->groupBy('kategori')->pluck('n', 'kategori'),
            'total' => Penugasan::query()->tahunIni()->count(),
            'units' => Unit::query()->orderBy('type')->orderBy('name')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $kat = $request->query('kat', 'AO');
        $kat = array_key_exists($kat, config('spi.kategori')) ? $kat : 'AO';
        $ctx = ['kat' => $kat, 'judul' => '', 'unit' => null, 'mulai' => today()->toDateString(), 'selesai' => today()->addDays(27)->toDateString(), 'det' => []];

        return view('penugasan.create', $this->formData() + [
            'penugasan' => new Penugasan(['kategori' => $kat, 'sumber' => $kat === 'AH' ? 'Non-PKAT' : 'PKAT', 'triwulan' => intdiv(now()->month - 1, 3) + 1,
                'mulai' => $ctx['mulai'], 'selesai' => $ctx['selesai'], 'hp' => $kat === 'KS' ? 10 : 40, 'tahap' => 'RENCANA', 'pka_metode' => array_keys(config('spi.metode'))]),
            'st' => DokumenDefault::st($ctx),
            'pka' => DokumenDefault::pka($ctx),
        ]);
    }

    public function store(PenugasanRequest $request): RedirectResponse
    {
        $pen = $this->svc->simpan($request->validated(), null, $request->user());

        return redirect()->route('penugasan.show', $pen)->with('success', 'Penugasan '.$pen->kode.' terdaftar. Surat Tugas, PKA & KKP siap diunduh.')->with('bukaDokumen', true);
    }

    public function show(Penugasan $penugasan): View
    {
        $penugasan->load(['unit', 'ketua', 'anggota', 'prosedur', 'rekomendasi', 'laporan']);

        return view('penugasan.show', ['p' => $penugasan]);
    }

    public function edit(Penugasan $penugasan): View
    {
        $penugasan->load(['anggota', 'prosedur']);

        return view('penugasan.edit', $this->formData() + [
            'penugasan' => $penugasan,
            'st' => ['no' => $penugasan->st_no, 'tgl' => $penugasan->st_tgl?->toDateString(), 'dasar' => $penugasan->st_dasar, 'maksud' => $penugasan->st_maksud, 'hari' => $penugasan->st_hari],
            'pka' => ['no' => $penugasan->pka_no, 'tgl' => $penugasan->pka_tgl?->toDateString(), 'tpl' => $penugasan->pka_template, 'lingkup' => $penugasan->pka_lingkup,
                'tujuan' => $penugasan->pka_tujuan, 'kriteria' => $penugasan->pka_kriteria ?? [], 'metode' => $penugasan->pka_metode ?? [],
                'prosedur' => $penugasan->prosedur->map(fn ($x) => ['judul' => $x->judul, 'uraian' => $x->uraian, 'langkah' => $x->langkah ?? []])->all()],
        ]);
    }

    public function update(PenugasanRequest $request, Penugasan $penugasan): RedirectResponse
    {
        $this->svc->simpan($request->validated(), $penugasan, $request->user());

        return redirect()->route('penugasan.show', $penugasan)->with('success', 'Perubahan tersimpan. Unduh ulang dokumen untuk versi terbaru.');
    }

    public function destroy(Penugasan $penugasan): RedirectResponse
    {
        $kode = $penugasan->kode;
        $penugasan->delete();

        return redirect()->route('penugasan.index')->with('success', 'Penugasan '.$kode.' dihapus.');
    }

    /** Ubah tahapan cepat dari halaman detail. */
    public function tahap(Request $request, Penugasan $penugasan): RedirectResponse
    {
        $data = $request->validate(['tahap' => ['required', Rule::in(array_keys(config('spi.tahap')))]]);
        $penugasan->update([
            'tahap' => $data['tahap'],
            'real_selesai' => $data['tahap'] === 'SELESAI' ? ($penugasan->real_selesai ?? today()) : $penugasan->real_selesai,
            'updated_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Tahapan: '.config('spi.tahap.'.$data['tahap']));
    }

    /** Data bersama untuk create & edit. */
    private function formData(): array
    {
        return [
            'units' => Unit::query()->where('aktif', true)->orderBy('type')->orderBy('name')->get(),
            'tim' => TimAuditor::query()->where('aktif', true)->where('is_kepala', false)->orderBy('id')->get(),
            'cfg' => Setting::asConfig(),
        ];
    }
}
