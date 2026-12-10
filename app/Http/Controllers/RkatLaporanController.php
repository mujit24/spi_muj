<?php

namespace App\Http\Controllers;

use App\Models\Spi\Rkat;
use App\Models\Spi\RkatLaporan;
use App\Models\Spi\Setting;
use App\Services\Spi\DokumenData;
use App\Services\Spi\ExcelDokumen;
use App\Services\Spi\Fmt;
use App\Services\Spi\RkatRekap;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Laporan bulanan pelaksanaan RKAT SPI (Group / Holding / MUJI / ENM): pratinjau + narasi, unduh PDF/Excel.
 * Juga unduhan dokumen RKAT (format cetak sheet "PRINT FORMAT RKAT - PENUGASAN").
 */
class RkatLaporanController extends Controller
{
    public function __construct(private ExcelDokumen $excel) {}

    public function show(Request $request): View
    {
        $f = RkatController::filterRkat($request);

        return view('rkat.index', ['f' => $f, 'tab' => 'laporan'] + $this->data($f));
    }

    public function simpan(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'tahun' => ['required', 'integer'],
            'bulan' => ['required', 'integer', 'between:1,12'],
            'entitas' => ['required', Rule::in(RkatRekap::ENTITAS)],
            'pengantar' => ['nullable', 'string', 'max:5000'],
            'kendala' => ['nullable', 'string', 'max:5000'],
            'rencana' => ['nullable', 'string', 'max:5000'],
            'ttd_nama' => ['nullable', 'string', 'max:255'],
            'ttd_jabatan' => ['nullable', 'string', 'max:255'],
        ]);
        RkatLaporan::query()->updateOrCreate(
            ['tahun' => $d['tahun'], 'bulan' => $d['bulan'], 'entitas' => $d['entitas']],
            collect($d)->only(['pengantar', 'kendala', 'rencana', 'ttd_nama', 'ttd_jabatan'])->all(),
        );

        return redirect()->route('rkat.laporan', collect($d)->only(['tahun', 'bulan', 'entitas'])->all())
            ->with('success', 'Narasi laporan '.Rkat::labelEntitas($d['entitas']).' '.Fmt::BULAN[$d['bulan'] - 1].' '.$d['tahun'].' tersimpan.');
    }

    public function unduh(Request $request, string $format): Response|StreamedResponse
    {
        $f = RkatController::filterRkat($request);
        $D = $this->data($f);
        $nama = Fmt::namaFile('Laporan Bulanan RKAT SPI '.$D['labelEntitas'].' '.$D['periode']).'.'.$format;

        return $format === 'pdf'
            ? $this->pdf('dokumen.rkat-laporan', $D, $nama, 'Laporan Bulanan RKAT SPI '.$D['labelEntitas'].' · '.$D['periode'])
            : $this->xlsx($this->excel->rkatLaporan($D), $nama);
    }

    /** Dokumen RKAT (rencana) dalam format cetak sheet. */
    public function rencana(Request $request, string $format): Response|StreamedResponse
    {
        $f = RkatController::filterRkat($request);
        $D = RkatRekap::buat($f['tahun'], $f['bulan'], $f['entitas']) + ['cfg' => Setting::asConfig(), 'logo' => DokumenData::logoDataUri()];
        $nama = Fmt::namaFile('RKAT SPI '.$D['labelEntitas'].' '.$f['tahun']).'.'.$format;

        return $format === 'pdf'
            ? $this->pdf('dokumen.rkat-rencana', $D, $nama, 'RKAT SPI '.$D['labelEntitas'].' '.$f['tahun'])
            : $this->xlsx($this->excel->rkatRencana($D), $nama);
    }

    /** Data laporan + narasi bawaan bila belum diisi. */
    private function data(array $f): array
    {
        $D = RkatRekap::buat($f['tahun'], $f['bulan'], $f['entitas']);
        $cfg = Setting::asConfig();
        $n = $D['narasi'];
        $holding = in_array($f['entitas'], ['GROUP', 'HOLDING'], true);
        $r = $D['ringkas'];

        $D['teks'] = [
            'pengantar' => $n->pengantar ?: 'Laporan ini menyajikan pelaksanaan Rencana Kerja Audit Tahunan (RKAT) Satuan Pengawas Internal '
                .$D['labelEntitasLengkap'].' Tahun '.$f['tahun'].' sampai dengan bulan '.$D['periode'].'. '
                .'Dari '.$r['jumlah'].' rencana kegiatan, '.$r['selesai'].' telah selesai, '.$r['berjalan'].' sedang berjalan, dan '
                .($r['belum'] + $r['tunda']).' belum dilaksanakan/ditunda, dengan rata-rata capaian terhadap target tahunan sebesar '.$r['capaian'].'%.',
            'kendala' => $n->kendala ?: ($r['tertinggal']
                ? $r['tertinggal'].' kegiatan belum mencapai target kumulatif sesuai jadwal RKAT (rincian pada Bagian V).'
                : 'Tidak terdapat kendala yang berarti; seluruh kegiatan berjalan sesuai jadwal RKAT.'),
            'rencana' => $n->rencana ?: ($f['bulan'] < 12
                ? 'Melanjutkan kegiatan yang direncanakan pada bulan '.Fmt::BULAN[$f['bulan']].' '.$f['tahun'].' (rincian di bawah) serta menuntaskan kegiatan yang tertinggal dari jadwal.'
                : 'Menyusun laporan tahunan pelaksanaan RKAT '.$f['tahun'].' dan menyiapkan pelaksanaan RKAT '.($f['tahun'] + 1).'.'),
            'ttd_nama' => $n->ttd_nama ?: ($holding ? $cfg['ttdNama'] : ''),
            'ttd_jabatan' => $n->ttd_jabatan ?: ($holding ? $cfg['ttdJabatan'] : 'Kepala SPI '.$D['labelEntitas']),
        ];

        return $D + ['cfg' => $cfg, 'logo' => DokumenData::logoDataUri(), 'dicetak' => Fmt::tglPanjang(now())];
    }

    private function pdf(string $view, array $data, string $nama, string $footer): Response
    {
        $pdf = Pdf::loadView($view, $data)->setPaper('a4', 'landscape')
            ->setOption(['defaultFont' => 'times', 'isRemoteEnabled' => false, 'dpi' => 96]);
        $pdf->render();
        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();
        $canvas->page_text(36, $canvas->get_height() - 28, $footer.'  |  Halaman {PAGE_NUM} dari {PAGE_COUNT}',
            $dompdf->getFontMetrics()->getFont('times'), 7, [0.4, 0.4, 0.4]);

        return $pdf->download($nama);
    }

    private function xlsx($book, string $nama): StreamedResponse
    {
        return response()->streamDownload(function () use ($book) {
            (new Xlsx($book))->save('php://output');
            $book->disconnectWorksheets();
        }, $nama, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store',
        ]);
    }
}
