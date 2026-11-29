<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\Response;

/**
 * Ekspor tabel ke file Excel (.xlsx) tanpa library tambahan.
 * Bila ekstensi zip PHP tidak tersedia, otomatis jatuh ke CSV (UTF-8 + BOM).
 *
 * Opsi (semua opsional):
 *   'judul'         => 'Judul besar di baris pertama'
 *   'info'          => ['baris keterangan', ...]           (di bawah judul, huruf miring)
 *   'kolom_rupiah'  => [indeks kolom (0-based), ...]        (format "Rp 1.250.000", tetap angka)
 *   'kolom_tengah'  => [indeks kolom, ...]                  (rata tengah, mis. kolom No)
 *   'ringkasan'     => [                                     (blok total di bawah tabel)
 *        'kolom' => indeks kolom pertama blok,
 *        'baris' => [[sel, sel, ...], ...],
 *      ]
 *     Sel ringkasan: teks biasa, atau ['f' => 'SUM(K{awal}:K{akhir})', 'v' => nilai, 'fmt' => 'rupiah'|'angka'].
 *     {awal} dan {akhir} diganti nomor baris data pertama & terakhir; 'v' = hasil yang sudah
 *     dihitung (ditampilkan oleh penampil yang tidak menghitung rumus, mis. pratinjau di HP).
 */
class EksporExcel
{
    // Indeks gaya di styles.xml (lihat styles()).
    private const S_HEADER = 1, S_TEKS = 2, S_RUPIAH = 3, S_JUDUL = 4, S_INFO = 5,
        S_RING_LABEL = 6, S_RING_RUPIAH = 7, S_RING_ANGKA = 8, S_TENGAH = 9, S_RING_JUDUL = 10;

    /**
     * @param  array<int,string>          $header
     * @param  iterable<array<int,mixed>> $baris
     */
    public static function unduh(string $namaFile, string $namaSheet, array $header, iterable $baris, array $opsi = []): Response
    {
        $data = [];
        foreach ($baris as $b) {
            $data[] = array_values(is_array($b) ? $b : (array) $b);
        }

        if (!class_exists(\ZipArchive::class)) {
            return self::csv($namaFile, $header, $data);
        }

        $isi = self::buatXlsx($namaSheet, $header, $data, $opsi);

        return response($isi, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $namaFile . '.xlsx"',
            'Cache-Control' => 'no-store',
        ]);
    }

    /** Isi biner file .xlsx (dipisah agar bisa diuji langsung). */
    public static function buatXlsx(string $namaSheet, array $header, array $data, array $opsi = []): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new \ZipArchive();
        $zip->open($tmp, \ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>');

        $barisHeader = self::barisHeader($opsi);
        $namaSheet = self::esc(mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', '', $namaSheet), 0, 31));
        $akhirKolom = self::kolom(max(count($header) - 1, 0));
        $akhirData = $barisHeader + max(count($data), 1);
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . $namaSheet . '" sheetId="1" r:id="rId1"/></sheets>'
            // Filter otomatis + judul tabel diulang saat dicetak
            . '<definedNames>'
            . '<definedName name="_xlnm._FilterDatabase" localSheetId="0" hidden="1">\'' . $namaSheet . '\'!$A$' . $barisHeader . ':$' . $akhirKolom . '$' . $akhirData . '</definedName>'
            . '<definedName name="_xlnm.Print_Titles" localSheetId="0">\'' . $namaSheet . '\'!$' . $barisHeader . ':$' . $barisHeader . '</definedName>'
            . '</definedNames>'
            // Hitung ulang semua rumus saat file dibuka
            . '<calcPr calcId="191029" fullCalcOnLoad="1"/>'
            . '</workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>');
        $zip->addFromString('xl/styles.xml', self::styles());
        $zip->addFromString('xl/worksheets/sheet1.xml', self::sheet($header, $data, $opsi));
        $zip->close();

        $isi = file_get_contents($tmp);
        @unlink($tmp);

        return $isi;
    }

    /** Nomor baris (1-based) tempat judul kolom berada. */
    private static function barisHeader(array $opsi): int
    {
        if (empty($opsi['judul']) && empty($opsi['info'])) {
            return 1;
        }

        return 1 + (empty($opsi['judul']) ? 0 : 1) + count($opsi['info'] ?? []) + 1; // + baris kosong
    }

    private static function styles(): string
    {
        $tipis = '<left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right>'
            . '<top style="thin"><color rgb="FFCBD5E1"/></top><bottom style="thin"><color rgb="FFCBD5E1"/></bottom><diagonal/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="2">'
            . '<numFmt numFmtId="164" formatCode="&quot;Rp&quot;\ #,##0"/>'
            . '<numFmt numFmtId="165" formatCode="#,##0"/>'
            . '</numFmts>'
            . '<fonts count="5">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'                                   // 0 biasa
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'        // 1 header putih
            . '<font><b/><sz val="14"/><color rgb="FF064E3B"/><name val="Calibri"/></font>'        // 2 judul
            . '<font><i/><sz val="10"/><color rgb="FF475569"/><name val="Calibri"/></font>'        // 3 info
            . '<font><b/><sz val="11"/><name val="Calibri"/></font>'                               // 4 tebal
            . '</fonts>'
            . '<fills count="4">'
            . '<fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF047857"/></patternFill></fill>'   // 2 hijau tua
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFECFDF5"/></patternFill></fill>'   // 3 hijau muda
            . '</fills>'
            . '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border>' . $tipis . '</border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="11">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'                                                     // 0
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>' // 1 header
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>' // 2 teks
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment vertical="top"/></xf>' // 3 rupiah
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'                                       // 4 judul
            . '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"/>'                                       // 5 info
            . '<xf numFmtId="0" fontId="4" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'         // 6 ringkasan label
            . '<xf numFmtId="164" fontId="4" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/>' // 7 ringkasan Rp
            . '<xf numFmtId="165" fontId="4" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center"/></xf>' // 8 ringkasan angka
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="top"/></xf>' // 9 tengah
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center"/></xf>' // 10 judul ringkasan
            . '</cellXfs>'
            . '</styleSheet>';
    }

    private static function sheet(array $header, array $data, array $opsi): string
    {
        $jumlahKolom = count($header);
        $rupiah = array_flip($opsi['kolom_rupiah'] ?? []);
        $tengah = array_flip($opsi['kolom_tengah'] ?? []);
        $barisHeader = self::barisHeader($opsi);
        $awal = $barisHeader + 1;
        $akhir = $barisHeader + max(count($data), 1);

        // Lebar kolom kira-kira mengikuti isi terpanjang (min 6, maks 50 karakter).
        $lebar = [];
        foreach (array_merge([$header], $data) as $baris) {
            foreach ($baris as $i => $nilai) {
                $panjang = isset($rupiah[$i]) && is_numeric($nilai) ? strlen(number_format((float) $nilai)) + 5 : mb_strlen((string) $nilai);
                $lebar[$i] = max($lebar[$i] ?? 6, min(50, $panjang + 2));
            }
        }
        foreach ($opsi['ringkasan']['baris'] ?? [] as $baris) {
            foreach ($baris as $j => $sel) {
                $i = ($opsi['ringkasan']['kolom'] ?? 0) + $j;
                $teks = is_array($sel) ? (string) ($sel['v'] ?? '') : (string) $sel;
                $lebar[$i] = max($lebar[$i] ?? 6, min(50, mb_strlen($teks) + 6));
            }
        }

        $rows = [];
        $merge = [];
        $r = 1;
        if (!empty($opsi['judul'])) {
            $rows[] = '<row r="' . $r . '" ht="22" customHeight="1">' . self::selTeks('A' . $r, $opsi['judul'], self::S_JUDUL) . '</row>';
            $merge[] = 'A' . $r . ':' . self::kolom($jumlahKolom - 1) . $r;
            $r++;
        }
        foreach ($opsi['info'] ?? [] as $info) {
            $rows[] = '<row r="' . $r . '">' . self::selTeks('A' . $r, $info, self::S_INFO) . '</row>';
            $merge[] = 'A' . $r . ':' . self::kolom($jumlahKolom - 1) . $r;
            $r++;
        }

        // Judul kolom
        $sel = '';
        foreach ($header as $c => $nilai) {
            $sel .= self::selTeks(self::kolom($c) . $barisHeader, (string) $nilai, self::S_HEADER);
        }
        $rows[] = '<row r="' . $barisHeader . '" ht="30" customHeight="1">' . $sel . '</row>';

        // Data
        foreach ($data as $i => $baris) {
            $nomor = $awal + $i;
            $sel = '';
            for ($c = 0; $c < $jumlahKolom; $c++) {
                $nilai = $baris[$c] ?? '';
                $ref = self::kolom($c) . $nomor;
                if (isset($rupiah[$c]) && is_numeric($nilai)) {
                    $sel .= '<c r="' . $ref . '" s="' . self::S_RUPIAH . '"><v>' . (0 + $nilai) . '</v></c>';
                } elseif (is_int($nilai) || is_float($nilai)) {
                    $sel .= '<c r="' . $ref . '" s="' . (isset($tengah[$c]) ? self::S_TENGAH : self::S_TEKS) . '"><v>' . $nilai . '</v></c>';
                } else {
                    $sel .= self::selTeks($ref, (string) $nilai, isset($tengah[$c]) ? self::S_TENGAH : self::S_TEKS);
                }
            }
            $rows[] = '<row r="' . $nomor . '">' . $sel . '</row>';
        }

        // Blok ringkasan (rumus) di bawah tabel, dipisah satu baris kosong
        if (!empty($opsi['ringkasan']['baris']) && $data) {
            $mulai = $opsi['ringkasan']['kolom'] ?? 0;
            $r = $akhir + 2;
            foreach ($opsi['ringkasan']['baris'] as $k => $baris) {
                $sel = '';
                foreach ($baris as $j => $isi) {
                    $ref = self::kolom($mulai + $j) . $r;
                    if (is_array($isi) && isset($isi['f'])) {
                        $rumus = str_replace(['{awal}', '{akhir}'], [$awal, $akhir], $isi['f']);
                        $gaya = ($isi['fmt'] ?? 'angka') === 'rupiah' ? self::S_RING_RUPIAH : self::S_RING_ANGKA;
                        $sel .= '<c r="' . $ref . '" s="' . $gaya . '"><f>' . self::esc($rumus) . '</f><v>' . (0 + ($isi['v'] ?? 0)) . '</v></c>';
                    } else {
                        $sel .= self::selTeks($ref, (string) $isi, $k === 0 ? self::S_RING_JUDUL : self::S_RING_LABEL);
                    }
                }
                $rows[] = '<row r="' . $r . '">' . $sel . '</row>';
                $r++;
            }
        }

        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="' . $barisHeader . '" topLeftCell="A' . ($barisHeader + 1) . '" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="15"/>'
            . '<cols>';
        ksort($lebar);
        foreach ($lebar as $i => $w) {
            $xml .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $w . '" customWidth="1"/>';
        }
        $xml .= '</cols><sheetData>' . implode('', $rows) . '</sheetData>'
            . '<autoFilter ref="A' . $barisHeader . ':' . self::kolom(max($jumlahKolom - 1, 0)) . $akhir . '"/>';
        if ($merge) {
            $xml .= '<mergeCells count="' . count($merge) . '">';
            foreach ($merge as $m) {
                $xml .= '<mergeCell ref="' . $m . '"/>';
            }
            $xml .= '</mergeCells>';
        }

        // Siap cetak: A4 lanskap, lebar pas 1 halaman
        return $xml . '<pageMargins left="0.4" right="0.4" top="0.5" bottom="0.5" header="0.3" footer="0.3"/>'
            . '<pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/>'
            . '</worksheet>';
    }

    private static function selTeks(string $ref, string $teks, int $gaya): string
    {
        return '<c r="' . $ref . '" t="inlineStr" s="' . $gaya . '"><is><t xml:space="preserve">' . self::esc($teks) . '</t></is></c>';
    }

    /** Huruf kolom Excel dari indeks 0-based (0 = A, 26 = AA). */
    public static function huruf(int $i): string
    {
        return self::kolom($i);
    }

    private static function kolom(int $i): string
    {
        $s = '';
        for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
            $s = chr(65 + ($i - 1) % 26) . $s;
        }
        return $s;
    }

    private static function esc(string $s): string
    {
        // Buang karakter kontrol yang tidak valid di XML.
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $s) ?? '';
        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private static function csv(string $namaFile, array $header, array $data): Response
    {
        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");
        foreach (array_merge([$header], $data) as $baris) {
            // Cegah CSV injection: teks yang diawali = + - @ tidak boleh dibaca sebagai rumus.
            $baris = array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v, $baris);
            fputcsv($out, $baris, ';');
        }
        rewind($out);
        $isi = stream_get_contents($out);
        fclose($out);

        return response($isi, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $namaFile . '.csv"',
            'Cache-Control' => 'no-store',
        ]);
    }
}
