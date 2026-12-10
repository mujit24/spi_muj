<?php

namespace App\Http\Controllers;

use App\Models\Spi\Penugasan;
use App\Models\Spi\Setting;
use App\Services\Spi\DokumenData;
use App\Services\Spi\ExcelDokumen;
use App\Services\Spi\Fmt;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Unduhan dokumen per pemeriksaan:
 *   Surat Tugas  → PDF / Excel
 *   PKA          → PDF / Excel
 *   KKP          → Excel (Indeks, DPD, KKP per prosedur, Ringkasan Temuan)
 * dan rekap PKAT tahunan → PDF / Excel.
 */
class DokumenController extends Controller
{
    public function __construct(private ExcelDokumen $excel) {}

    public function suratTugas(Penugasan $penugasan, string $format): Response|StreamedResponse
    {
        $D = DokumenData::dari($penugasan);
        $nama = DokumenData::namaFile('ST', $penugasan, $format);

        return $format === 'pdf'
            ? $this->pdf('dokumen.surat-tugas', $D, $nama, 'portrait')
            : $this->xlsx($this->excel->suratTugas($D), $nama);
    }

    public function pka(Penugasan $penugasan, string $format): Response|StreamedResponse
    {
        $D = DokumenData::dari($penugasan);
        $nama = DokumenData::namaFile('PKA', $penugasan, $format);

        return $format === 'pdf'
            ? $this->pdf('dokumen.pka', $D, $nama, 'portrait', $D['pka']['no'].'  |  Halaman {PAGE_NUM} dari {PAGE_COUNT}')
            : $this->xlsx($this->excel->pka($D), $nama);
    }

    public function kkp(Penugasan $penugasan): StreamedResponse
    {
        $D = DokumenData::dari($penugasan);

        return $this->xlsx($this->excel->kkp($D), DokumenData::namaFile('KKP', $penugasan, 'xlsx'));
    }

    public function pkat(string $format): Response|StreamedResponse
    {
        $tahun = (int) request()->query('tahun', config('spi.tahun'));
        $rows = Penugasan::query()->with(['unit', 'ketua', 'anggota'])->where('tahun', $tahun)
            ->orderBy('triwulan')->orderBy('mulai')->get();
        $cfg = Setting::asConfig();
        $nama = "Rekap PKAT $tahun.$format";

        if ($format === 'xlsx') {
            return $this->xlsx($this->excel->pkatRekap($rows, $cfg, $tahun), $nama);
        }

        return $this->pdf('dokumen.pkat-rekap', [
            'rows' => $rows, 'cfg' => $cfg, 'tahun' => $tahun, 'logo' => DokumenData::logoDataUri(),
            'kategori' => config('spi.kategori'), 'tahap' => config('spi.tahap'),
            'dicetak' => Fmt::tglPanjang(now()),
        ], $nama, 'landscape', 'Rekap PKAT '.$tahun.'  |  Halaman {PAGE_NUM} dari {PAGE_COUNT}');
    }

    private function pdf(string $view, array $data, string $nama, string $orientasi, ?string $footer = null): Response
    {
        $pdf = Pdf::loadView($view, $data)->setPaper('a4', $orientasi)
            ->setOption(['defaultFont' => 'times', 'isRemoteEnabled' => false, 'dpi' => 96]);

        if ($footer) {
            $pdf->render();   // render lewat wrapper agar tidak dirender ulang saat download()
            $dompdf = $pdf->getDomPDF();
            $canvas = $dompdf->getCanvas();
            $font = $dompdf->getFontMetrics()->getFont('times');
            $canvas->page_text(45, $canvas->get_height() - 28, $footer, $font, 7, [0.4, 0.4, 0.4]);
        }

        return $pdf->download($nama);
    }

    private function xlsx(Spreadsheet $book, string $nama): StreamedResponse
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
