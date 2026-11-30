<?php

namespace App\Http\Controllers;

use App\Models\Spi\Rekomendasi;
use App\Models\Spi\Unit;
use App\Services\Spi\TindakLanjutExcel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Unduh / unggah Tindak Lanjut dalam format Google Sheets "TINDAK LANJUT SPI" (15 kolom). */
class TindakLanjutExcelController extends Controller
{
    public function __construct(private TindakLanjutExcel $excel) {}

    /** Unduh per unit (auditee: unitnya sendiri). File .xlsx bisa diunggah ke Google Drive. */
    public function export(Request $request): StreamedResponse
    {
        $user = $request->user();
        $unit = $user->role === 'AUDITEE' ? $user->unit_code : $request->query('unit', 'all');

        $rows = Rekomendasi::query()->with(['unit', 'penugasan', 'laporan'])
            ->when($unit !== 'all', fn ($q) => $q->where('unit_code', $unit))
            ->orderBy('unit_code')->orderBy('id')->get();

        $nama = $unit === 'all' ? 'Semua Unit' : (Unit::find($unit)?->name ?? $unit);
        $judul = 'Tindak Lanjut SPI - '.$nama.' '.substr((string) config('spi.tahun'), -2);
        $book = $this->excel->export($rows, $nama);

        return response()->streamDownload(function () use ($book) {
            (new Xlsx($book))->save('php://output');
            $book->disconnectWorksheets();
        }, $judul.'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /** SPI mengunggah file .xlsx (Google Sheets → File → Download → Microsoft Excel). */
    public function import(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'unit_code' => ['required', 'exists:spi_units,code'],
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:10240'],
            'laporan_id' => ['nullable', 'exists:spi_laporan,id'],
        ], ['file.mimes' => 'File harus .xlsx (Google Sheets: File → Download → Microsoft Excel).']);

        try {
            $h = $this->excel->import($request->file('file')->getRealPath(), $data['unit_code'], $request->user(), $data['laporan_id'] ?? null);
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Impor gagal: '.$e->getMessage());
        }

        return redirect()->route('tindak-lanjut.index', ['unit' => $data['unit_code']])->with('success',
            "Impor sheet \"{$h['sheet']}\" selesai: {$h['baru']} baris baru, {$h['diperbarui']} diperbarui, {$h['dilewati']} dilewati.");
    }
}
