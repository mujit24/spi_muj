<?php

namespace App\Http\Controllers;

use App\Http\Requests\TindakLanjutRequest;
use App\Models\Spi\Laporan;
use App\Models\Spi\Penugasan;
use App\Models\Spi\Rekomendasi;
use App\Models\Spi\Unit;
use App\Services\Spi\WaktuTarget;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Daftar & CRUD baris Tindak Lanjut (format sheet "TINDAK LANJUT SPI").
 *  - index/show : semua peran (auditee hanya unitnya)
 *  - create/store/edit/update/destroy : SPI
 * Pengisian auditee & verifikasi SPI: TindakLanjutProsesController · Excel: TindakLanjutExcelController
 * Views: resources/views/tindak_lanjut/*
 */
class TindakLanjutController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $f = $this->filter($request, ['unit' => 'all', 'kat' => 'all', 'st' => 'all', 'q' => '', 'pemeriksaan' => '']);

        // dasar: rekomendasi yang boleh dilihat + unit terpilih → dipakai daftar DAN kartu ringkasan
        $semua = Rekomendasi::query()->terlihatOleh($user)
            ->when($f['unit'] !== 'all' && $user->role !== 'AUDITEE', fn ($q) => $q->where('unit_code', $f['unit']));
        $list = (clone $semua)->with(['unit', 'penugasan', 'laporan'])
            ->when($f['kat'] !== 'all', fn ($q) => $q->whereHas('penugasan', fn ($p) => $p->where('kategori', $f['kat'])))
            ->when($f['pemeriksaan'] !== '', fn ($q) => $q->where('pemeriksaan', $f['pemeriksaan']))
            ->when($f['st'] === 'OD', fn ($q) => $q->lewatTempo())
            ->when($f['st'] === 'BELUM', fn ($q) => $q->whereNull('realisasi')->whereNotIn('status', Rekomendasi::SELESAI))
            ->when(! in_array($f['st'], ['all', 'OD', 'BELUM'], true), fn ($q) => $q->where('status', $f['st']))
            ->when($f['q'] !== '', fn ($q) => $q->where(fn ($w) => $w->where('temuan', 'like', "%{$f['q']}%")
                ->orWhere('rekomendasi', 'like', "%{$f['q']}%")->orWhere('kode', 'like', "%{$f['q']}%")->orWhere('pemeriksaan', 'like', "%{$f['q']}%")->orWhere('no_laporan', 'like', "%{$f['q']}%")))
            ->orderBy('unit_code')->orderBy('id')
            ->get();

        return view('tindak_lanjut.index', [
            'filter' => $f,
            'list' => $list,
            'hitung' => (clone $semua)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
            'total' => (clone $semua)->count(),
            'lewatTempo' => (clone $semua)->lewatTempo()->count(),
            'belumDiisi' => (clone $semua)->whereNull('realisasi')->whereNotIn('status', Rekomendasi::SELESAI)->count(),
            'pemeriksaanList' => (clone $semua)->whereNotNull('pemeriksaan')->distinct()->orderBy('pemeriksaan')->pluck('pemeriksaan'),
            'units' => Unit::query()->where('aktif', true)->orderBy('type')->orderBy('name')->get(),
            'laporanList' => Laporan::query()->tahunIni()->where('status', 'Terbit')->orderBy('nomor')->get(['id', 'nomor', 'judul']),
            'auditee' => $user->role === 'AUDITEE',
        ]);
    }

    public function show(Request $request, Rekomendasi $rekomendasi): View
    {
        $this->bolehLihat($request, $rekomendasi);
        $rekomendasi->load(['unit', 'penugasan', 'laporan', 'histori']);
        $user = $request->user();

        return view('tindak_lanjut.show', [
            'r' => $rekomendasi,
            // Admin unit: tindak lanjut yang menunggu approval-nya
            'bisaApprove' => $bisaApprove = $user->adminUnit() && $rekomendasi->unit_code === $user->unit_code && $rekomendasi->status === 'APRV',
            // auditee unit ybs boleh mengisi selama belum dinyatakan Sesuai/TPTD
            'bisaIsi' => ! $bisaApprove && $user->role === 'AUDITEE' && $rekomendasi->unit_code === $user->unit_code && ! $rekomendasi->selesai(),
            // SPI memverifikasi setelah disetujui Admin unit (status bukan lagi Menunggu Approval)
            'bisaVerifikasi' => $user->role === 'SPI' && ! $rekomendasi->selesai() && $rekomendasi->status !== 'APRV' && $rekomendasi->sudahDitanggapi(),
        ]);
    }

    public function create(Request $request): View
    {
        // dari halaman laporan / detail penugasan: laporan, unit, penugasan & nama pemeriksaan terisi otomatis
        $lap = $request->query('laporan') ? Laporan::find($request->query('laporan')) : null;
        $p = $lap?->penugasan ?? ($request->query('penugasan') ? Penugasan::find($request->query('penugasan')) : null);

        return view('tindak_lanjut.create', $this->formData() + [
            'r' => new Rekomendasi([
                'unit_code' => $request->query('unit', $lap?->unit_code ?? $p?->unit_code),
                'penugasan_id' => $p?->id,
                'laporan_id' => $lap?->id ?? $p?->laporan()->where('status', 'Terbit')->value('id'),
                'pemeriksaan' => $p?->judul,
                'no_laporan' => $p?->no_laporan,
                'waktu_pelaksanaan' => null,
            ]),
        ]);
    }

    public function store(TindakLanjutRequest $request): RedirectResponse
    {
        $data = $this->lengkapiDariLaporan($request->validated());
        $rek = DB::transaction(function () use ($data, $request) {
            $rek = Rekomendasi::create($data + [
                'kode' => Rekomendasi::kodeBaru(),
                'jatuh_tempo' => $data['jatuh_tempo'] ?? WaktuTarget::baca($data['waktu_pelaksanaan'] ?? null),
                'status' => 'BTL',
                'created_by' => $request->user()->id,
            ]);
            $rek->histori()->create(['tanggal' => today(), 'oleh' => $request->user()->name, 'user_id' => $request->user()->id,
                'aksi' => 'Rekomendasi diterbitkan', 'catatan' => $rek->namaPemeriksaan()]);

            return $rek;
        });

        return redirect()->route('tindak-lanjut.show', $rek)->with('success', 'Rekomendasi '.$rek->kode.' tersimpan & tampil di Tindak Lanjut auditee.');
    }

    public function edit(Rekomendasi $rekomendasi): View
    {
        return view('tindak_lanjut.edit', $this->formData() + ['r' => $rekomendasi]);
    }

    public function update(TindakLanjutRequest $request, Rekomendasi $rekomendasi): RedirectResponse
    {
        $data = $this->lengkapiDariLaporan($request->validated());
        $data['jatuh_tempo'] = $data['jatuh_tempo'] ?? WaktuTarget::baca($data['waktu_pelaksanaan'] ?? null);
        $rekomendasi->update($data);

        return redirect()->route('tindak-lanjut.show', $rekomendasi)->with('success', 'Rekomendasi '.$rekomendasi->kode.' diperbarui.');
    }

    public function destroy(Rekomendasi $rekomendasi): RedirectResponse
    {
        $kode = $rekomendasi->kode;
        $rekomendasi->delete();

        return redirect()->route('tindak-lanjut.index')->with('success', 'Rekomendasi '.$kode.' dihapus.');
    }

    /** Laporan dipilih → penugasan & no. laporan ikut dari laporan. */
    private function lengkapiDariLaporan(array $data): array
    {
        if (! empty($data['laporan_id']) && $lap = Laporan::find($data['laporan_id'])) {
            $data['penugasan_id'] = $data['penugasan_id'] ?? $lap->penugasan_id;
            $data['no_laporan'] = $lap->nomor;
        }

        return $data;
    }

    private function formData(): array
    {
        return [
            'laporan' => Laporan::query()->tahunIni()->orderBy('nomor')->get(['id', 'nomor', 'judul', 'unit_code']),
            'units' => Unit::query()->where('aktif', true)->orderBy('type')->orderBy('name')->get(),
            'penugasan' => Penugasan::query()->tahunIni()->orderBy('kode')->get(['id', 'kode', 'judul', 'unit_code']),
        ];
    }

    private function bolehLihat(Request $request, Rekomendasi $r): void
    {
        $u = $request->user();
        abort_if($u->role === 'AUDITEE' && $u->unit_code !== $r->unit_code, 403);
    }
}
