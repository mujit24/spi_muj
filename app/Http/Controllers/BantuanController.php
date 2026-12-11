<?php

namespace App\Http\Controllers;

use App\Services\Spi\DokumenData;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Bantuan: FAQ di dalam aplikasi (isi: config/spi_bantuan.php) + panduan penggunaan PDF (dompdf).
 * Panduan auditee boleh diunduh tanpa masuk (dipakai sebelum mendaftar); panduan SPI hanya untuk SPI & Pimpinan.
 * Views: resources/views/bantuan/{index,panduan}.blade.php
 */
class BantuanController extends Controller
{
    public const PANDUAN = ['spi' => 'Admin SPI', 'auditee' => 'Auditee'];

    public function index(Request $request): View
    {
        $role = $request->user()->role;

        return view('bantuan.index', [
            'faq' => collect(config('spi_bantuan.faq'))->filter(fn ($k) => in_array($role, $k['untuk'], true))->values(),
            'panduan' => $role === 'AUDITEE' ? ['auditee'] : ['spi', 'auditee'],
        ]);
    }

    public function panduan(Request $request, string $untuk): Response
    {
        abort_if($untuk === 'spi' && ! in_array($request->user()?->role, ['SPI', 'PIMPINAN'], true), 403, 'Panduan ini khusus SPI.');

        $pdf = Pdf::loadView('bantuan.panduan', [
            'untuk' => $untuk, 'judul' => self::PANDUAN[$untuk],
            'logo' => DokumenData::logoDataUri(), 'perusahaan' => config('spi.settings_default.perusahaan'),
            'tanggal' => now()->locale('id')->translatedFormat('j F Y'),
            'status' => config('spi.status_tl'),
        ])->setPaper('a4')->setOption(['defaultFont' => 'DejaVu Sans', 'isRemoteEnabled' => false, 'dpi' => 96]);

        $pdf->render();
        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();
        $canvas->page_text(40, $canvas->get_height() - 28, 'Panduan Portal SPI — '.self::PANDUAN[$untuk].'   |   Halaman {PAGE_NUM} dari {PAGE_COUNT}',
            $dompdf->getFontMetrics()->getFont('DejaVu Sans'), 7, [0.45, 0.45, 0.45]);

        return $pdf->download('Panduan-Portal-SPI-'.str_replace(' ', '-', self::PANDUAN[$untuk]).'.pdf');
    }
}
