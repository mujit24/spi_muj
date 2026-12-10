<?php

namespace App\Services\Spi;

use App\Models\Spi\Rkat;
use App\Models\Spi\RkatBaris;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Dokumen Excel (.xlsx) — bisa langsung dibuka/diimpor di Google Sheets.
 *
 * Definisi sheet: ['name','cols'=>[lebar...],'rows'=>[[cell|null,...]|null,...],
 *   'merges'=>['A1:F1'],'dv'=>[['ref'=>'F5:F9','list'=>[...]]],'freeze'=>n,'ht'=>[rowIndex=>tinggi]]
 * Cell: ['v'=>nilai|RichText, 's'=>gaya, 'span'=>n]
 */
class ExcelDokumen
{
    // gaya (sama dengan nomor gaya pada prototipe): 1 judul, 2 tebal, 3 header, 4 isi, 5 isi tengah,
    // 6 isian (kuning), 7 seksi, 8 catatan, 9 nilai, 10 subjudul
    private function gaya(string $font): array
    {
        $b = ['borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]]];
        $wrap = ['wrapText' => true, 'vertical' => Alignment::VERTICAL_TOP];
        $fill = fn ($c) => ['fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $c]]];

        return [
            1 => ['font' => ['bold' => true, 'size' => 13, 'name' => $font], 'alignment' => ['horizontal' => 'center', 'vertical' => 'center', 'wrapText' => true]],
            2 => ['font' => ['bold' => true, 'name' => $font], 'alignment' => $wrap],
            3 => ['font' => ['bold' => true, 'name' => $font], 'alignment' => ['horizontal' => 'center', 'vertical' => 'center', 'wrapText' => true]] + $b + $fill('D9D9D9'),
            4 => ['alignment' => $wrap] + $b,
            5 => ['alignment' => ['horizontal' => 'center'] + $wrap] + $b,
            6 => ['alignment' => $wrap] + $b + $fill('FFF6D6'),
            7 => ['font' => ['bold' => true, 'name' => $font], 'alignment' => ['vertical' => 'center', 'wrapText' => true]] + $b + $fill('F2F2F2'),
            8 => ['font' => ['italic' => true, 'size' => 9, 'color' => ['rgb' => '666666'], 'name' => $font], 'alignment' => $wrap],
            9 => ['alignment' => $wrap],
            10 => ['font' => ['bold' => true, 'size' => 11, 'name' => $font], 'alignment' => ['horizontal' => 'center', 'vertical' => 'center', 'wrapText' => true]],
            // tambahan untuk Surat Tugas / PKA
            11 => ['alignment' => ['horizontal' => 'justify', 'vertical' => 'top', 'wrapText' => true]],
            12 => ['font' => ['bold' => true, 'underline' => true, 'name' => $font], 'alignment' => ['horizontal' => 'center']],
            13 => ['alignment' => ['horizontal' => 'center', 'vertical' => 'top', 'wrapText' => true]],
            14 => ['font' => ['bold' => true, 'name' => $font], 'alignment' => ['horizontal' => 'center', 'vertical' => 'top', 'wrapText' => true]] + $b,
            15 => ['font' => ['bold' => true, 'name' => $font], 'alignment' => ['vertical' => 'top', 'wrapText' => true]] + $b + $fill('D9D9D9'),
            16 => ['font' => ['underline' => true, 'bold' => true, 'name' => $font]],
            17 => ['alignment' => ['horizontal' => 'center', 'vertical' => 'center', 'wrapText' => true], 'font' => ['bold' => true, 'name' => $font]] + $b,
            18 => [] + $b + $fill('D9D9D9'),
        ];
    }

    private function buku(string $font, int $size): Spreadsheet
    {
        $s = new Spreadsheet;
        $s->getDefaultStyle()->getFont()->setName($font)->setSize($size);
        $s->getProperties()->setCreator('Portal SPI')->setCompany('Satuan Pengawas Internal');
        $s->removeSheetByIndex(0);

        return $s;
    }

    private function tulis(Spreadsheet $book, array $sh, string $font, float $lh = 13, float $cw = 1.05): Worksheet
    {
        $ws = new Worksheet($book, mb_substr($sh['name'], 0, 31));
        $book->addSheet($ws);
        $g = $this->gaya($font);
        $ws->setShowGridlines(false);
        foreach ($sh['cols'] as $i => $w) {
            $ws->getColumnDimension(Coordinate::stringFromColumnIndex($i + 1))->setWidth($w);
        }

        foreach ($sh['rows'] as $ri => $row) {
            $r = $ri + 1;
            if (! $row) {
                continue;
            }
            $est = 1;
            foreach ($row as $ci => $c) {
                if (! $c) {
                    continue;
                }
                $ref = Coordinate::stringFromColumnIndex($ci + 1).$r;
                $v = $c['v'] ?? null;
                if ($v instanceof RichText) {
                    $ws->getCell($ref)->setValue($v);
                    $txt = $v->getPlainText();
                } elseif ($v !== null && $v !== '') {
                    is_int($v) || is_float($v)
                        ? $ws->setCellValue($ref, $v)
                        : $ws->setCellValueExplicit($ref, (string) $v, DataType::TYPE_STRING);
                    $txt = (string) $v;
                } else {
                    $txt = '';
                }
                if (! empty($c['s']) && isset($g[$c['s']])) {
                    $span = $c['span'] ?? 1;
                    $to = Coordinate::stringFromColumnIndex($ci + $span).$r;
                    $ws->getStyle($span > 1 ? "$ref:$to" : $ref)->applyFromArray($g[$c['s']]);
                }
                if ($txt !== '') {
                    $w = 0;
                    for ($k = 0; $k < ($c['span'] ?? 1); $k++) {
                        $w += $sh['cols'][$ci + $k] ?? 10;
                    }
                    $lines = 0;
                    foreach (explode("\n", $txt) as $l) {
                        $lines += max(1, (int) ceil(mb_strlen($l) / ($w * $cw)));
                    }
                    $est = max($est, $lines);
                }
            }
            $ht = $sh['ht'][$ri] ?? ($ri === 0 ? 24 : ($ri === 1 ? 18 : max(15, $est * $lh + 3)));
            $ws->getRowDimension($r)->setRowHeight($ht);
        }

        foreach ($sh['merges'] ?? [] as $m) {
            $ws->mergeCells($m);
        }
        foreach ($sh['dv'] ?? [] as $d) {
            $dv = new DataValidation;
            $dv->setType(DataValidation::TYPE_LIST)->setAllowBlank(true)->setShowDropDown(true)
                ->setShowErrorMessage(false)->setFormula1('"'.str_replace('"', "'", implode(',', $d['list'])).'"');
            $ws->setDataValidation($d['ref'], $dv);
        }
        if (! empty($sh['freeze'])) {
            $ws->freezePane('A'.($sh['freeze'] + 1));
        }
        $ws->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4)->setFitToWidth(1)->setFitToHeight(0);
        $ws->getPageMargins()->setLeft(0.5)->setRight(0.5)->setTop(0.6)->setBottom(0.6);

        return $ws;
    }

    private function logo(Worksheet $ws, int $lebarPx, string $cell = 'A1'): void
    {
        $f = config('spi.logo');
        if (! is_file($f)) {
            return;
        }
        $d = new Drawing;
        $d->setPath($f)->setCoordinates($cell)->setWidth($lebarPx)->setOffsetX(4)->setOffsetY(4)->setWorksheet($ws);
    }

    private static function rich(array $parts): RichText
    {
        $rt = new RichText;
        foreach ($parts as [$t, $bold]) {
            $run = $rt->createTextRun($t);
            $run->getFont()->setBold($bold)->setName('Times New Roman')->setSize(12);
        }

        return $rt;
    }

    // ================= SURAT TUGAS =================
    public function suratTugas(array $D): Spreadsheet
    {
        $book = $this->buku('Times New Roman', 12);
        $st = $D['st'];
        $C = fn ($v, $s = 0, $span = 1) => ['v' => $v, 's' => $s, 'span' => $span];
        $rows = [null, null, null, null];
        $merges = [];
        $add = function (array $row, ?string $merge = null) use (&$rows, &$merges) {
            $rows[] = $row;
            if ($merge) {
                $merges[] = str_replace('#', (string) count($rows), $merge);
            }
        };
        $add([$C('SURAT TUGAS', 12, 4)], 'A#:D#');
        $add([$C('Nomor: '.$st['no'], 13, 4)], 'A#:D#');
        $add([null]);
        $add([$C($st['pembuka'], 11, 4)], 'A#:D#');
        $add([null]);
        $add([$C('No.', 3), $C('NIK', 3), $C('Nama', 3), $C('Jabatan', 3)]);
        foreach ($D['tim'] as $i => $t) {
            $add([$C(($i + 1).'.', 5), $C($t['nik'], 4), $C($t['nama'], 4), $C($t['jabatan'], 4)]);
        }
        $add([null]);
        $add([$C($st['maksud'], 11, 4)], 'A#:D#');
        $waktu = 'Penugasan ini dilaksanakan selama '.$st['hari'].' hari kerja mulai tanggal '.$st['mulai'].' s.d. '.$st['selesai'].'.';
        $add([['v' => self::rich([
            ['Penugasan ini dilaksanakan selama ', false], [$st['hari'].' hari kerja', true],
            [' mulai tanggal ', false], [$st['mulai'], true], [' s.d. ', false], [$st['selesai'], true], ['.', false],
        ]), 's' => 11, 'span' => 4, 'len' => $waktu]], 'A#:D#');
        $add([null]);
        $add([$C('Demikian surat tugas ini dibuat untuk dilaksanakan dengan penuh tanggung jawab.', 11, 4)], 'A#:D#');
        $add([null]);
        $add([null, null, $C($st['tglTeks'], 9, 2)], 'C#:D#');
        $add([null, null, $C($D['cfg']['perusahaan'].',', 9, 2)], 'C#:D#');
        $rows[] = null;
        $rows[] = null;
        $rows[] = null;
        $add([null, null, $C($D['cfg']['ttdNama'], 16, 2)], 'C#:D#');
        $add([null, null, $C($D['cfg']['ttdJabatan'], 9, 2)], 'C#:D#');

        $ws = $this->tulis($book, [
            'name' => 'Surat Tugas', 'cols' => [7, 15, 26, 40], 'rows' => $rows, 'merges' => $merges,
            'ht' => [0 => 18, 1 => 18, 2 => 18, 3 => 18],
        ], 'Times New Roman', 16, 1.0);
        $this->logo($ws, 200);
        $ws->getPageMargins()->setLeft(1.1)->setRight(1.1);

        return $book;
    }

    // ================= PROGRAM KERJA AUDIT =================
    public function pka(array $D): Spreadsheet
    {
        $book = $this->buku('Times New Roman', 10);
        $pka = $D['pka'];
        $C = fn ($v, $s = 0, $span = 1) => ['v' => $v, 's' => $s, 'span' => $span];
        $rows = [null, null, null];
        $merges = [];
        $ht = [0 => 16, 1 => 16, 2 => 16];
        $add = function (array $row, array $m = []) use (&$rows, &$merges) {
            $rows[] = $row;
            foreach ($m as $x) {
                $merges[] = str_replace('#', (string) count($rows), $x);
            }

            return count($rows);
        };
        $add([$C('PROGRAM KERJA AUDIT', 10, 5)], ['A#:E#']);
        $add([$C(mb_strtoupper($D['p']->judul), 10, 5)], ['A#:E#']);
        $add([null]);
        foreach ($pka['info'] as [$k, $v]) {
            $add([$C($k, 2, 2), null, $C(': '.str_replace("\n", "\n  ", $v), 9, 3)], ['A#:B#', 'C#:E#']);
        }
        $add([null]);
        $h1 = $add([$C('No', 3), $C('Uraian', 3), $C('Rencana', 3, 3), null, null], ['C#:E#']);
        $add([$C('', 3), $C('', 3), $C('Auditor', 3), $C('Alokasi Waktu', 3), $C('Reff KKA', 3)]);
        $merges[] = "A$h1:A".($h1 + 1);
        $merges[] = "B$h1:B".($h1 + 1);

        $sections = [['1', 'Uraian/Prosedur Audit :', $pka['prosedur']], ['2', 'Metode Audit :', $pka['metode']]];
        foreach ($sections as $si => [$no, $judul, $items]) {
            if ($si > 0) {
                $r = $add([$C('', 18), $C('', 18), $C('', 18), $C('', 18), $C('', 18)]);
                $ht[$r - 1] = 6;
            }
            $add([$C($no, 17), $C($judul, 15), $C('', 18), $C('', 18), $C('', 18)]);
            $start = count($rows) + 1;
            foreach ($items as $ii => $it) {
                $add([
                    $C($it['no'], 14),
                    ['v' => self::richSmall([[$it['judul']."\n", true], [(string) $it['uraian'], false]]), 's' => 4],
                    $C($ii === 0 ? implode("\n", $D['timNama']) : '', 5),
                    $C($ii === 0 ? $pka['waktu'] : '', 5),
                    $C($it['ref'] ?? '', 17),
                ]);
                $ht[count($rows) - 1] = max(28, (substr_count($it['judul'], "\n") + 1 + (int) ceil(mb_strlen((string) $it['uraian']) / 52) + 1) * 13 + 4);
            }
            $end = count($rows);
            if ($end > $start) {
                $merges[] = "C$start:C$end";
                $merges[] = "D$start:D$end";
            }
        }
        $add([null]);
        $add([null]);
        foreach ([$pka['kotaTgl'], 'Disetujui oleh,', $pka['perusahaanSingkat']] as $t) {
            $add([null, null, $C($t, 9, 3)], ['C#:E#']);
        }
        $rows[] = null;
        $rows[] = null;
        $rows[] = null;
        $add([null, null, $C($D['cfg']['ttdNama'], 16, 3)], ['C#:E#']);
        $add([null, null, $C($D['cfg']['ttdJabatan'], 9, 3)], ['C#:E#']);

        $ws = $this->tulis($book, [
            'name' => 'PKA', 'cols' => [7, 52, 18, 15, 12], 'rows' => $rows, 'merges' => $merges, 'ht' => $ht,
        ], 'Times New Roman', 13, 1.0);
        $this->logo($ws, 130);
        $ws->getHeaderFooter()->setOddFooter('&L&7'.$pka['no'].'  |  Halaman &P dari &N');

        return $book;
    }

    private static function richSmall(array $parts): RichText
    {
        $rt = new RichText;
        foreach ($parts as [$t, $bold]) {
            $rt->createTextRun($t)->getFont()->setBold($bold)->setName('Times New Roman')->setSize(10);
        }

        return $rt;
    }

    // ================= KERTAS KERJA PEMERIKSAAN =================
    public function kkp(array $D): Spreadsheet
    {
        $book = $this->buku('Arial', 10);
        $p = $D['p'];
        $pka = $D['pka'];
        $tim = implode(', ', $D['timNama']);
        $judul = mb_strtoupper($p->judul);
        $C = fn ($v, $s = 0) => ['v' => $v, 's' => $s];
        $kv = fn ($k, $v, $span) => [['v' => $k, 's' => 2, 'span' => 2], null, ['v' => $v, 's' => 9, 'span' => $span]];

        // INDEKS
        $rows = [[$C('INDEKS KERTAS KERJA PEMERIKSAAN (KKP)', 1)], [$C($judul, 10)], null];
        $merges = ['A1:F1', 'A2:F2'];
        foreach ([['Auditee', $D['unitNama']], ['Penugasan', $p->judul], ['No. Surat Tugas', $p->st_no], ['No. PKA', $p->pka_no],
            ['Periode pelaksanaan', $D['periode']], ['Tim pemeriksa', $tim]] as [$k, $v]) {
            $rows[] = $kv($k, $v, 4);
            $r = count($rows);
            array_push($merges, "A$r:B$r", "C$r:F$r");
        }
        $rows[] = null;
        $rows[] = array_map(fn ($h) => $C($h, 3), ['No', 'Ref', 'Prosedur', 'Uraian', 'Auditor', 'Status']);
        $r0 = count($rows) + 1;
        foreach ($pka['prosedur'] as $i => $x) {
            $rows[] = [$C($i + 1, 5), $C($x['ref'], 5), $C($x['judul'], 4), $C((string) $x['uraian'], 4), $C($tim, 4), $C('Belum dikerjakan', 6)];
        }
        $n = count($pka['prosedur']);
        $rows[] = [$C($n + 1, 5), $C('DPD', 5), $C('Daftar Permintaan Dokumen', 4), $C('Rekap dokumen yang diminta ke auditee', 4), $C('', 4), $C('', 6)];
        $rows[] = [$C($n + 2, 5), $C('RT', 5), $C('Ringkasan Temuan', 4), $C('Kompilasi temuan dari seluruh KKP', 4), $C('', 4), $C('', 6)];
        $this->tulis($book, ['name' => 'Indeks', 'cols' => [6, 12, 38, 60, 26, 18], 'rows' => $rows, 'merges' => $merges,
            'dv' => [['ref' => "F$r0:F".count($rows), 'list' => ['Belum dikerjakan', 'Dalam proses', 'Selesai', 'Sudah direviu']]]], 'Arial');

        // DPD
        $rows = [[$C('DAFTAR PERMINTAAN DOKUMEN (DPD)', 1)], [$C($judul, 10)],
            [['v' => 'Kepada: '.$D['unitNama'].'   |   No. ST: '.$p->st_no, 's' => 8, 'span' => 7]], null,
            array_map(fn ($h) => $C($h, 3), ['No', 'Dokumen yang diminta', 'Ref KKP', 'Tanggal diminta', 'Tanggal diterima', 'Status', 'Keterangan'])];
        $seen = [];
        foreach ($pka['prosedur'] as $x) {
            foreach ($x['langkah'] as $l) {
                foreach (array_filter(array_map('trim', explode(',', (string) ($l['d'] ?? '')))) as $doc) {
                    $k = mb_strtolower($doc);
                    $seen[$k] ??= ['d' => $doc, 'refs' => []];
                    $seen[$k]['refs'][$x['ref']] = true;
                }
            }
        }
        $no = 0;
        $tglMinta = Fmt::tglPanjang($p->mulai);
        foreach ($seen as $o) {
            $rows[] = [$C(++$no, 5), $C($o['d'], 4), $C(implode(', ', array_keys($o['refs'])), 5), $C($tglMinta, 5), $C('', 6), $C('', 6), $C('', 6)];
        }
        for ($i = 0; $i < 3; $i++) {
            $rows[] = [$C(++$no, 5), $C('', 6), $C('', 6), $C('', 6), $C('', 6), $C('', 6), $C('', 6)];
        }
        $this->tulis($book, ['name' => 'DPD', 'cols' => [6, 55, 10, 16, 16, 14, 30], 'rows' => $rows, 'merges' => ['A1:G1', 'A2:G2', 'A3:G3'],
            'freeze' => 5, 'dv' => [['ref' => 'F6:F'.count($rows), 'list' => ['Lengkap', 'Sebagian', 'Belum diterima', 'Tidak tersedia']]]], 'Arial');

        // KKP per prosedur
        $kriteriaTeks = collect($pka['kriteria'])->map(fn ($k, $j) => ($j + 1).'. '.$k)->implode("\n");
        foreach ($pka['prosedur'] as $i => $x) {
            $ref = $x['ref'];
            $rows = [[$C('KERTAS KERJA PEMERIKSAAN', 1)], [$C($judul, 10)], null];
            $merges = ['A1:I1', 'A2:I2'];
            foreach ([['Auditee', $D['unitNama']], ['No. Surat Tugas / PKA', $p->st_no.'  /  '.$p->pka_no], ['Ref. KKP', $ref.'  (PKA butir '.$x['no'].')'],
                ['Prosedur', $x['judul']], ['Uraian prosedur', (string) $x['uraian']], ['Kriteria', $kriteriaTeks],
                ['Disusun oleh / tanggal', $D['ketuaNama'].' / '], ['Direviu oleh / tanggal', $D['cfg']['ttdNama'].' / ']] as [$k, $v]) {
                $rows[] = $kv($k, $v, 7);
                $r = count($rows);
                array_push($merges, "A$r:B$r", "C$r:I$r");
            }
            $rows[] = null;
            $hr = count($rows) + 1;
            $rows[] = array_map(fn ($h) => $C($h, 3), ['No', 'Langkah Pemeriksaan', 'Dokumen / Sumber Bukti', 'Kriteria', 'Kondisi (Hasil Pemeriksaan)', 'Sebab', 'Akibat', 'Kesimpulan', 'Ref. Bukti']);
            foreach ($x['langkah'] as $j => $l) {
                $rows[] = [$C($j + 1, 5), $C($l['t'], 4), $C((string) ($l['d'] ?? ''), 4), $C($pka['kriteria'][0] ?? '', 4),
                    $C('', 6), $C('', 6), $C('', 6), $C('', 6), $C($ref.'.'.($j + 1), 5)];
            }
            $nl = count($x['langkah']);
            for ($j = 0; $j < 2; $j++) {
                $rows[] = [$C($nl + $j + 1, 5), $C('', 6), $C('', 6), $C('', 6), $C('', 6), $C('', 6), $C('', 6), $C('', 6), $C($ref.'.'.($nl + $j + 1), 5)];
            }
            $lastRow = count($rows);
            $rows[] = null;
            $ht = [];
            foreach (['Simpulan '.$ref, 'Usulan temuan (jika ada)', 'Catatan reviu'] as $lbl) {
                $rows[] = [['v' => $lbl, 's' => 7, 'span' => 2], null, ['v' => '', 's' => 6, 'span' => 7]];
                $r = count($rows);
                array_push($merges, "A$r:B$r", "C$r:I$r");
                $ht[$r - 1] = 40;
            }
            $rows[] = [['v' => 'Sel kuning diisi auditor saat pemeriksaan. Kesimpulan: pilih dari daftar.', 's' => 8, 'span' => 9]];
            $merges[] = 'A'.count($rows).':I'.count($rows);
            $this->tulis($book, ['name' => $ref, 'cols' => [5, 40, 24, 26, 34, 20, 20, 14, 10], 'rows' => $rows, 'merges' => $merges, 'ht' => $ht,
                'freeze' => $hr, 'dv' => [['ref' => 'H'.($hr + 1).":H$lastRow", 'list' => ['Sesuai', 'Tidak Sesuai', 'Perlu Klarifikasi']]]], 'Arial');
        }

        // Ringkasan Temuan
        $rows = [[$C('RINGKASAN TEMUAN PEMERIKSAAN', 1)], [$C($judul, 10)], null,
            array_map(fn ($h) => $C($h, 3), ['No', 'Ref KKP', 'Judul Temuan', 'Kondisi', 'Kriteria', 'Sebab', 'Akibat', 'Rekomendasi', 'Tanggapan Auditee', 'PIC', 'Target'])];
        for ($i = 0; $i < 10; $i++) {
            $rows[] = array_merge([$C($i + 1, 5)], array_fill(0, 10, $C('', 6)));
        }
        $this->tulis($book, ['name' => 'Ringkasan Temuan', 'cols' => [5, 10, 30, 36, 28, 24, 24, 34, 26, 16, 14], 'rows' => $rows,
            'merges' => ['A1:K1', 'A2:K2'], 'freeze' => 4, 'dv' => [['ref' => 'B5:B14', 'list' => array_column($pka['prosedur'], 'ref')]]], 'Arial');

        $book->setActiveSheetIndex(0);

        return $book;
    }

    // ================= REKAP PKAT =================
    public function pkatRekap(Collection $rows, array $cfg, int $tahun): Spreadsheet
    {
        $book = $this->buku('Arial', 10);
        $kat = config('spi.kategori');
        $tahap = config('spi.tahap');
        $C = fn ($v, $s = 0) => ['v' => $v, 's' => $s];
        $out = [[$C('PROGRAM KERJA AUDIT TAHUNAN (PKAT) '.$tahun, 1)], [$C('Satuan Pengawas Internal '.$cfg['perusahaan'], 10)], null,
            array_map(fn ($h) => $C($h, 3), ['No', 'Kode', 'Sumber', 'Kategori', 'Penugasan', 'Auditee', 'TW', 'Mulai', 'Selesai', 'Ketua Tim', 'Anggota', 'HP', 'No. Surat Tugas', 'No. PKA', 'Tahapan', 'No. Laporan'])];
        foreach ($rows->values() as $i => $p) {
            $tim = $p->timLengkap();
            $out[] = [$C($i + 1, 5), $C($p->kode, 4), $C($p->sumber, 5), $C($kat[$p->kategori] ?? $p->kategori, 4), $C($p->judul, 4),
                $C($p->unit?->name ?? $p->unit_code, 4), $C('TW '.$p->triwulan, 5), $C(Fmt::tglPanjang($p->mulai), 5), $C(Fmt::tglPanjang($p->selesai), 5),
                $C($p->ketua?->nama ?? '-', 4), $C($tim->slice(1)->pluck('nama')->implode(', '), 4), $C((int) $p->hp, 5),
                $C((string) $p->st_no, 4), $C((string) $p->pka_no, 4), $C($tahap[$p->tahap] ?? $p->tahap, 5), $C((string) $p->no_laporan, 4)];
        }
        $ws = $this->tulis($book, ['name' => 'PKAT '.$tahun, 'cols' => [5, 16, 10, 22, 48, 30, 7, 15, 15, 22, 26, 6, 24, 24, 14, 18],
            'rows' => $out, 'merges' => ['A1:P1', 'A2:P2'], 'freeze' => 4], 'Arial');
        $ws->setAutoFilter('A4:P'.count($out));
        $ws->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);

        return $book;
    }

    /** RKAT (format sheet "PRINT FORMAT RKAT - PENUGASAN") + kolom realisasi s.d. bulan. Data: RkatRekap::buat() + cfg */
    public function rkatRencana(array $D): Spreadsheet
    {
        $book = $this->buku('Arial', 10);
        $C = fn ($v, $s = 4, $span = 1) => ['v' => $v, 's' => $s, 'span' => $span];
        $bln = mb_substr(Fmt::BULAN[$D['bulan'] - 1], 0, 3);
        $judul = ['NO', 'NAMA RISIKO', 'NAMA KEGIATAN', 'TUJUAN KEGIATAN', 'AUDITEE', 'PIC', 'ANGGARAN', 'DURASI (Hari Kerja)', 'WAKTU', 'SATUAN', 'JUMLAH', 'OUTPUT KEGIATAN', 'REALISASI s.d. '.$bln, 'CAPAIAN'];
        $out = [
            [$C('RENCANA KERJA AUDIT TAHUNAN (RKAT) TAHUN '.$D['tahun'], 1, 14)],
            [$C('SATUAN PENGAWAS INTERNAL - '.($D['entitas'] === 'GROUP' ? 'AUDIT UNIVERSE GROUP' : mb_strtoupper($D['labelEntitas'])), 10, 14)],
            [$C(mb_strtoupper($D['cfg']['perusahaan']), 10, 14)],
            null,
            array_map(fn ($h) => $C($h, 3), $judul),
        ];
        $merges = ['A1:N1', 'A2:N2', 'A3:N3'];
        foreach ($D['kegiatan'] as $k) {
            $awal = count($out) + 1;
            foreach ($k->baris as $i => $b) {
                $pertama = $i === 0;
                $out[] = [
                    $C($pertama ? $k->no : null, 5), $C($pertama ? $k->nama_risiko : null), $C($pertama ? $k->nama_kegiatan : null), $C($pertama ? $k->tujuan : null),
                    $C($b->auditee.($b->catatan ? "\n(".$b->catatan.')' : '')), $C($b->pic, 5), $C($b->anggaran ?: $b->anggaran_ket, $b->anggaran ? 4 : 5),
                    $C($b->durasi_hari, 5), $C($b->waktu, 5), $C($b->satuan, 5), $C($b->target, 5), $C($pertama ? $k->output : null),
                    $C($b->realisasiSampai($D['bulan']), 5), $C($b->capaian($D['bulan']) / 100, 5),
                ];
            }
            $akhir = count($out);
            if ($akhir > $awal) {
                foreach (['A', 'B', 'C', 'D', 'L'] as $col) {
                    $merges[] = "$col$awal:$col$akhir";
                }
            }
        }
        $ws = $this->tulis($book, ['name' => 'RKAT '.$D['tahun'], 'cols' => [6, 18, 26, 34, 20, 11, 14, 10, 16, 16, 8, 38, 12, 10],
            'rows' => $out, 'merges' => $merges, 'freeze' => 5], 'Arial');
        $n = count($out);
        $ws->getStyle("G6:G$n")->getNumberFormat()->setFormatCode('#,##0');
        $ws->getStyle("N6:N$n")->getNumberFormat()->setFormatCode('0%');
        $ws->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);

        return $book;
    }

    /** Laporan bulanan pelaksanaan RKAT. Data: RkatLaporanController::data() */
    public function rkatLaporan(array $D): Spreadsheet
    {
        $book = $this->buku('Arial', 10);
        $C = fn ($v, $s = 4, $span = 1) => ['v' => $v, 's' => $s, 'span' => $span];
        $bulan = $D['bulan'];
        $bln = mb_substr(Fmt::BULAN[$bulan - 1], 0, 3);
        $st = collect(config('spi.rkat_status'))->map(fn ($s) => $s[0]);
        $L = 11;   // lebar tabel (kolom A..K)
        $merges = [];
        $out = [];
        $teks = function (string $t, int $s = 11) use (&$out, &$merges, $C, $L) {
            $out[] = [$C($t, $s, $L)];
            $merges[] = 'A'.count($out).':K'.count($out);
        };

        $teks('LAPORAN BULANAN PELAKSANAAN RKAT SATUAN PENGAWAS INTERNAL '.mb_strtoupper($D['labelEntitas']), 1);
        $teks($D['labelEntitasLengkap'].' · Tahun '.$D['tahun'].' · Posisi s.d. '.$D['periode'], 10);
        $out[] = null;
        $teks('I. Pendahuluan', 2);
        $teks($D['teks']['pengantar']);
        $out[] = null;

        $teks('II. Ringkasan Capaian s.d. '.$D['periode'], 2);
        $out[] = array_map(fn ($h) => $C($h, 3), ['Entitas', 'Rencana', 'Selesai', 'Berjalan', 'Belum / ditunda', 'Tertinggal', 'Capaian', 'Anggaran (Rp)', 'Biaya s.d. '.$bln.' (Rp)']);
        $rows = $D['entitas'] === 'GROUP' ? $D['perEntitas'] + ['TOTAL' => $D['ringkas']] : [$D['entitas'] => $D['ringkas']];
        foreach ($rows as $e => $x) {
            $s = $e === 'TOTAL' ? 7 : 5;
            $out[] = [$C($e === 'TOTAL' ? 'MUJ Group' : Rkat::labelEntitas($e), $e === 'TOTAL' ? 7 : 4), $C($x['jumlah'], $s), $C($x['selesai'], $s), $C($x['berjalan'], $s),
                $C($x['belum'] + $x['tunda'], $s), $C($x['tertinggal'], $s), $C($x['capaian'] / 100, $s), $C($x['anggaran'] ?: '-', $s), $C($x['biaya'] ?: '-', $s)];
        }
        $out[] = null;

        $teks('III. Realisasi Kegiatan RKAT', 2);
        $out[] = array_map(fn ($h) => $C($h, 3), ['No', 'Kegiatan', 'Entitas / Auditee', 'Waktu', 'Target tahunan', 'Rencana s.d. '.$bln, 'Realisasi '.$bln, 'Realisasi s.d. '.$bln, 'Capaian', 'Status', 'Keterangan / link']);
        $mulaiTabel = count($out) + 1;
        foreach ($D['kegiatan'] as $k) {
            $awal = count($out) + 1;
            foreach ($k->baris as $i => $b) {
                $isi = $b->isian($bulan);
                $out[] = [$C($i ? null : $k->no, 5), $C($i ? null : $k->nama_kegiatan), $C(Rkat::labelEntitas($b->entitas)."\n".$b->auditee), $C($b->waktu, 5),
                    $C(RkatBaris::angka($b->target).' '.$b->satuan, 5), $C($b->targetSampai($bulan), 5), $C($isi ? $isi->jumlah : '-', 5),
                    $C($b->realisasiSampai($bulan), 5), $C($b->capaian($bulan) / 100, 5), $C($st[$b->statusSampai($bulan)], 5),
                    $C(trim(($isi?->keterangan ?? '').($isi?->link ? "\n".$isi->link : '')))];
            }
            if (count($out) > $awal) {
                $merges[] = 'A'.$awal.':A'.count($out);
                $merges[] = 'B'.$awal.':B'.count($out);
            }
        }
        $akhirTabel = count($out);
        $out[] = null;

        $teks('IV. Laporan Hasil Pengawasan s.d. '.$D['periode'], 2);
        if ($D['laporanSd']->isEmpty()) {
            $teks('Belum ada laporan hasil pengawasan yang terbit untuk kegiatan RKAT s.d. '.$D['periode'].'.');
        } else {
            $out[] = array_map(fn ($h) => $C($h, 3), ['No', 'Nomor laporan', 'Tanggal', 'Judul laporan', 'Kegiatan RKAT', 'Link dokumen']);
            foreach ($D['laporanSd']->values() as $i => $l) {
                $out[] = [$C($i + 1, 5), $C($l->nomor), $C(Fmt::tgl($l->tanggal), 5), $C($l->judul), $C(trim($l->rkat?->no.'. '.$l->rkat?->nama_kegiatan)), $C($l->urlLihat() ?: '-')];
            }
        }
        $out[] = null;

        $teks('V. Kegiatan Tertinggal dari Jadwal', 2);
        if ($D['tertinggal']->isEmpty()) {
            $teks('Tidak ada. Seluruh kegiatan telah memenuhi target kumulatif sesuai jadwal RKAT s.d. '.$D['periode'].'.');
        }
        foreach ($D['tertinggal']->values() as $i => $b) {
            $teks(($i + 1).'. '.$b->rkat->nama_kegiatan.' — '.Rkat::labelEntitas($b->entitas).': realisasi '.RkatBaris::angka($b->realisasiSampai($bulan))
                .' dari rencana '.RkatBaris::angka($b->targetSampai($bulan)).' '.$b->satuan.' s.d. '.Fmt::BULAN[$bulan - 1].'.', 9);
        }
        $out[] = null;
        $teks('VI. Kendala dan Permasalahan', 2);
        $teks($D['teks']['kendala']);
        $out[] = null;
        $teks('VII. Rencana Kegiatan Bulan Berikutnya', 2);
        $teks($D['teks']['rencana']);
        foreach ($D['bulanDepan']->values() as $i => $b) {
            $teks(($i + 1).'. '.$b->rkat->nama_kegiatan.' — '.Rkat::labelEntitas($b->entitas).' ('.$b->waktu.')', 9);
        }
        $out[] = null;
        $teks('VIII. Penutup', 2);
        $teks('Demikian laporan bulanan pelaksanaan RKAT Satuan Pengawas Internal '.$D['labelEntitas'].' periode '.$D['periode'].' ini disampaikan.');
        $out[] = null;
        $ttd = count($out) + 1;
        foreach ([($D['cfg']['kota'] ?? 'Bandung').', '.Fmt::tglPanjang(Carbon::create($D['tahun'], $bulan, 1)->endOfMonth()), $D['teks']['ttd_jabatan'], '', '', '', $D['teks']['ttd_nama'] ?: '(…………………………)'] as $j => $t) {
            $out[] = [null, null, null, null, null, null, null, $C($t, $j === 5 ? 16 : 13, 4)];
            $merges[] = 'H'.($ttd + $j).':K'.($ttd + $j);
        }

        $ws = $this->tulis($book, ['name' => 'Laporan '.Fmt::BULAN[$bulan - 1], 'cols' => [6, 30, 22, 16, 18, 11, 11, 11, 10, 12, 40],
            'rows' => $out, 'merges' => $merges], 'Arial', 13, 1.15);
        $ws->getStyle("I$mulaiTabel:I$akhirTabel")->getNumberFormat()->setFormatCode('0%');
        $ws->getStyle('G1:G'.($mulaiTabel - 1))->getNumberFormat()->setFormatCode('0%');
        $ws->getStyle('H1:I'.($mulaiTabel - 1))->getNumberFormat()->setFormatCode('#,##0');
        $ws->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);

        return $book;
    }
}
