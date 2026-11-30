<?php

namespace App\Services\Spi;

use App\Models\Spi\Laporan;
use App\Models\Spi\Rekomendasi;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as XlsDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

/**
 * Import/Export Tindak Lanjut dalam format Google Sheets "TINDAK LANJUT SPI 26"
 * (15 kolom sheet + kolom tambahan "No. Laporan").
 */
class TindakLanjutExcel
{
    /** header → atribut model (urutan = urutan kolom ekspor) */
    public const KOLOM = [
        'No' => 'no_urut',
        'No. Laporan' => 'no_laporan',
        'User' => 'user_pic',
        'Pemeriksaaan' => 'pemeriksaan',
        'Keterangan' => 'keterangan',
        'Kondisi' => 'temuan',
        'Risiko' => 'uraian_risiko',
        'Rekomendasi' => 'rekomendasi',
        'Tanggapan Auditee' => 'tanggapan',
        'Rencana Aksi' => 'rencana_aksi',
        'Waktu Pelaksanaan' => 'waktu_pelaksanaan',
        'Realisasi Auditee' => 'realisasi',
        'Bukti/Link Realisasi' => 'bukti_link',
        'Waktu Realisasi' => 'waktu_realisasi',
        'Catatan SPI' => 'catatan_spi',
        'Verifikasi SPI' => 'status',
    ];

    private const LEBAR = [5, 22, 22, 26, 30, 50, 40, 45, 45, 38, 18, 40, 30, 16, 32, 20];

    // ===================== EXPORT =====================
    public function export(Collection $rows, string $judulSheet): Spreadsheet
    {
        $book = new Spreadsheet();
        $book->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);
        $ws = $book->getActiveSheet();
        $ws->setTitle(mb_substr(preg_replace('/[\\\\\/?*\[\]:]/', '-', $judulSheet), 0, 31));

        $headers = array_keys(self::KOLOM);
        $col = fn (string $attr) => Coordinate::stringFromColumnIndex(array_search($attr, array_values(self::KOLOM), true) + 1);
        foreach ($headers as $i => $h) {
            $c = Coordinate::stringFromColumnIndex($i + 1);
            $ws->setCellValue($c.'1', $h);
            $ws->getColumnDimension($c)->setWidth(self::LEBAR[$i]);
        }
        $last = Coordinate::stringFromColumnIndex(count($headers));
        $ws->getStyle("A1:{$last}1")->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D9D9D9']],
            'alignment' => ['horizontal' => 'center', 'vertical' => 'center', 'wrapText' => true],
        ]);
        // warna header: kuning = diisi auditee, hijau = diisi SPI
        $ws->getStyle($col('tanggapan').'1:'.$col('waktu_realisasi').'1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFE699');
        $ws->getStyle($col('catatan_spi').'1:'.$col('status').'1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('C6E0B4');

        $label = collect(config('spi.status_tl'))->map(fn ($s) => $s['l']);
        $r = 1;
        foreach ($rows->values() as $i => $x) {
            $r++;
            $nilai = [
                'no_urut' => $x->no_urut ?? $i + 1,
                'no_laporan' => $x->nomorLaporan(),
                'user_pic' => $x->user_pic ?: ($x->unit?->name ?? $x->unit_code),
                'pemeriksaan' => $x->namaPemeriksaan(),
                'waktu_realisasi' => $x->waktu_realisasi ? Fmt::tglPanjang($x->waktu_realisasi) : null,
                'status' => in_array($x->status, ['S', 'BS', 'TPTD'], true) ? $label[$x->status] : null,
            ];
            foreach (array_values(self::KOLOM) as $c => $attr) {
                $v = array_key_exists($attr, $nilai) ? $nilai[$attr] : $x->{$attr};
                if ($v !== null && $v !== '') {
                    $ws->setCellValueExplicit(Coordinate::stringFromColumnIndex($c + 1).$r, (string) $v, $attr === 'no_urut' ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
                }
            }
        }
        if ($r > 1) {
            $ws->getStyle("A2:{$last}{$r}")->applyFromArray([
                'alignment' => ['vertical' => Alignment::VERTICAL_TOP, 'wrapText' => true],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'BFBFBF']]],
            ]);
            $ws->getStyle("A2:A{$r}")->getAlignment()->setHorizontal('center');
            $dv = new DataValidation();
            $dv->setType(DataValidation::TYPE_LIST)->setAllowBlank(true)->setShowDropDown(true)
                ->setFormula1('"'.implode(',', [$label['S'], $label['BS'], $label['TPTD']]).'"');
            $ws->setDataValidation($col('status')."2:{$col('status')}{$r}", $dv);
        }
        $ws->getRowDimension(1)->setRowHeight(30);
        $ws->freezePane($col('temuan').'2');
        $ws->setAutoFilter("A1:{$last}".max($r, 1));

        return $book;
    }

    // ===================== IMPORT =====================
    /**
     * Impor satu file .xlsx (unduhan Google Sheets) ke satu unit.
     *
     * @return array{baru:int, diperbarui:int, dilewati:int, sheet:string}
     */
    public function import(string $path, string $unit, User $user, ?int $laporanId = null): array
    {
        $book = IOFactory::load($path);
        $ws = $book->getSheet(0);
        $data = $ws->toArray(null, true, false, false);

        [$hr, $map] = $this->cariHeader($data);
        if ($hr === null) {
            throw new \RuntimeException('Header tidak ditemukan. Pastikan baris judul memuat kolom "Kondisi" dan "Rekomendasi" (format Tindak Lanjut SPI).');
        }

        $rows = [];
        foreach (array_slice($data, $hr + 1) as $baris) {
            $v = [];
            foreach ($map as $idx => $attr) {
                $v[$attr] = $attr === 'waktu_realisasi' ? $this->tanggal($baris[$idx] ?? null) : $this->bersih($baris[$idx] ?? null);
            }
            $rows[] = $v;
        }

        return $this->importRows($rows, $unit, $user, ['laporan_id' => $laporanId, 'sumber' => 'impor Excel']) + ['sheet' => $ws->getTitle()];
    }

    /**
     * Simpan baris-baris TL (atribut model; 'status' boleh berisi label "Sesuai" dsb).
     * Dicocokkan lewat sidik (unit + kondisi + rekomendasi):
     *  - baru  → dibuat; status dari Verifikasi SPI, atau VERIF bila realisasi terisi, selain itu BTL
     *  - ada   → kolom SPI diperbarui; kolom auditee hanya diisi bila di aplikasi masih kosong
     *
     * $opsi: laporan_id (laporan sumber semua baris), tanggal (tgl histori), sumber (teks histori)
     *
     * @return array{baru:int, diperbarui:int, dilewati:int}
     */
    public function importRows(array $rows, string $unit, User $user, array $opsi = []): array
    {
        $statusDari = collect(config('spi.status_tl'))->mapWithKeys(fn ($s, $k) => [mb_strtolower($s['l']) => $k])
            ->merge(['sesuai' => 'S', 'belum sesuai' => 'BS', 'tptd' => 'TPTD', 'tidak dapat ditindaklanjuti' => 'TPTD']);
        $tanggal = $opsi['tanggal'] ?? today()->toDateString();
        $sumber = $opsi['sumber'] ?? 'impor';
        $hasil = ['baru' => 0, 'diperbarui' => 0, 'dilewati' => 0];
        $lap = ! empty($opsi['laporan_id']) ? Laporan::find($opsi['laporan_id']) : null;

        DB::transaction(function () use ($rows, $unit, $user, $statusDari, $tanggal, $sumber, $lap, &$hasil) {
            foreach ($rows as $v) {
                $v = array_map(fn ($x) => is_string($x) ? $this->bersih($x) : $x, $v);
                if (blank($v['temuan'] ?? null) && blank($v['rekomendasi'] ?? null)) {
                    $hasil['dilewati']++;

                    continue;
                }
                $v['no_urut'] = is_numeric($v['no_urut'] ?? null) ? (int) $v['no_urut'] : null;
                $v['no_laporan'] = $lap?->nomor ?? (($v['no_laporan'] ?? null) ?: null);
                if ($lap) {
                    $v['laporan_id'] = $lap->id;
                    $v['penugasan_id'] = $lap->penugasan_id;
                }
                $verif = $statusDari[mb_strtolower((string) ($v['status'] ?? ''))] ?? null;
                unset($v['status']);

                $rek = Rekomendasi::query()->where('sidik', Rekomendasi::hitungSidik($unit, $v['temuan'] ?? '', $v['rekomendasi'] ?? ''))->first();

                if (! $rek) {
                    $rek = Rekomendasi::create(array_merge($v, [
                        'kode' => Rekomendasi::kodeBaru(),
                        'unit_code' => $unit,
                        'temuan' => $v['temuan'] ?? '',
                        'rekomendasi' => $v['rekomendasi'] ?? '',
                        'jatuh_tempo' => WaktuTarget::baca($v['waktu_pelaksanaan'] ?? null),
                        'status' => $verif ?? (filled($v['realisasi'] ?? null) ? 'VERIF' : 'BTL'),
                        'created_by' => $user->id,
                    ]));
                    $rek->histori()->create(['tanggal' => $tanggal, 'oleh' => $user->name, 'user_id' => $user->id,
                        'aksi' => 'Rekomendasi diterbitkan ('.$sumber.')', 'catatan' => $v['pemeriksaan'] ?? null]);
                    if (filled($v['tanggapan'] ?? null)) {
                        $rek->histori()->create(['tanggal' => $tanggal, 'oleh' => $v['user_pic'] ?? 'Auditee', 'aksi' => 'Tanggapan & rencana aksi auditee ('.$sumber.')',
                            'catatan' => trim(($v['tanggapan'] ?? '')."\n\nRencana aksi: ".($v['rencana_aksi'] ?? '-'))]);
                    }
                    $hasil['baru']++;

                    continue;
                }

                // sudah ada: perbarui kolom SPI, isi kolom auditee yang masih kosong
                $ubah = collect($v)->only(['no_urut', 'no_laporan', 'laporan_id', 'penugasan_id', 'user_pic', 'pemeriksaan', 'keterangan', 'uraian_risiko', 'catatan_spi'])->filter(fn ($x) => $x !== null)->all();
                foreach (Rekomendasi::KOLOM_AUDITEE as $k) {
                    if (blank($rek->{$k}) && filled($v[$k] ?? null)) {
                        $ubah[$k] = $v[$k];
                    }
                }
                if (isset($ubah['waktu_pelaksanaan'])) {
                    $ubah['jatuh_tempo'] = WaktuTarget::baca($ubah['waktu_pelaksanaan']);
                }
                if ($verif && $verif !== $rek->status) {
                    $ubah['status'] = $verif;
                }
                $rek->fill($ubah);
                if ($rek->isDirty()) {
                    $rek->save();
                    $hasil['diperbarui']++;
                } else {
                    $hasil['dilewati']++;
                }
            }
        });

        return $hasil;
    }

    /** Cari baris header (10 baris pertama) dan petakan indeks kolom → atribut. */
    private function cariHeader(array $data): array
    {
        $norm = fn ($s) => preg_replace('/[^a-z]/', '', mb_strtolower((string) $s));
        $kunci = [];
        foreach (self::KOLOM as $h => $attr) {
            $kunci[$norm($h)] = $attr;
        }
        $kunci += ['pemeriksaan' => 'pemeriksaan', 'buktilink' => 'bukti_link', 'buktirealisasi' => 'bukti_link',
            'nomorlaporan' => 'no_laporan', 'nolap' => 'no_laporan'];

        foreach (array_slice($data, 0, 10, true) as $i => $row) {
            $map = [];
            foreach ($row as $c => $cell) {
                if (isset($kunci[$norm($cell)])) {
                    $map[$c] = $kunci[$norm($cell)];
                }
            }
            if (in_array('temuan', $map, true) && in_array('rekomendasi', $map, true)) {
                return [$i, $map];
            }
        }

        return [null, []];
    }

    private function bersih($v): ?string
    {
        if ($v === null) {
            return null;
        }
        // rapikan karakter tak terlihat dari Google Sheets (word joiner, nbsp) & "1.⁠ ⁠Pedoman"
        $v = str_replace(["\r\n", "\u{2060}", "\u{00A0}"], ["\n", '', ' '], (string) $v);
        $v = preg_replace('/[ \t]+\n/u', "\n", $v);
        $v = trim(preg_replace('/(\d\.) {2,}/u', '$1 ', $v));

        return $v === '' ? null : $v;
    }

    private function tanggal($v): ?string
    {
        if ($v === null || $v === '') {
            return null;
        }
        if (is_numeric($v)) {
            return XlsDate::excelToDateTimeObject((float) $v)->format('Y-m-d');
        }

        return WaktuTarget::baca((string) $v)?->toDateString();
    }
}
