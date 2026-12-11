<?php

namespace App\Libraries;

/**
 * Penulis berkas Excel (.xlsx) sederhana tanpa pustaka tambahan dan tanpa ekstensi zip PHP
 * (di XAMPP ekstensi zip sering belum aktif). Mendukung beberapa lembar, gaya sel (judul, kepala tabel,
 * rupiah, angka, persen, baris total), lebar kolom, sel gabung, baris kepala beku, filter, dan rumus SUM.
 *
 * Isi sel: nilai biasa (string/angka/null) atau array ['v' => nilai, 's' => nama gaya, 'f' => rumus tanpa "="].
 */
class XlsxSederhana
{
    /** Nama gaya => indeks cellXfs pada styles.xml */
    private const GAYA = [
        'biasa' => 0, 'judul' => 1, 'subjudul' => 2, 'kepala' => 3, 'teks' => 4, 'rupiah' => 5, 'angka' => 6,
        'desimal' => 7, 'persen' => 8, 'total' => 9, 'total_rupiah' => 10, 'total_angka' => 11, 'bagian' => 12,
        'label' => 13, 'nilai_rupiah' => 14, 'nilai_angka' => 15, 'teks_bungkus' => 16, 'peringatan' => 17,
        'tengah' => 18, 'catatan' => 19,
    ];

    /** @var list<array{nama: string, baris: list<array>, opsi: array}> */
    private array $lembar = [];

    /**
     * @param list<array<int,mixed>> $baris baris dari atas (baris 1); kolom dari A
     * @param array{lebar?: list<float>, gabung?: list<string>, beku?: int, filter?: ?string, tinggi?: array<int,float>, lanskap?: bool} $opsi
     *        beku = nomor baris kepala tabel: dibekukan saat digulir dan diulang di tiap halaman cetak
     */
    public function tambahLembar(string $nama, array $baris, array $opsi = []): void
    {
        $nama = mb_substr(preg_replace('/[\[\]\*\?\/\\\\:]/', ' ', $nama), 0, 31);
        $this->lembar[] = ['nama' => $nama, 'baris' => $baris, 'opsi' => $opsi];
    }

    public static function kolom(int $i): string // 0 => A
    {
        $s = '';
        for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
            $s = chr(65 + ($i - 1) % 26) . $s;
        }

        return $s;
    }

    public function hasil(): string
    {
        $berkas = [
            '[Content_Types].xml' => $this->contentTypes(),
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/><Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/></Relationships>',
            'docProps/core.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"><dc:title>Laporan Jumothaitea</dc:title><dc:creator>Sistem Jumothaitea</dc:creator><dcterms:created xsi:type="dcterms:W3CDTF">' . gmdate('Y-m-d\TH:i:s\Z') . '</dcterms:created></cp:coreProperties>',
            'docProps/app.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties"><Application>Jumothaitea</Application></Properties>',
            'xl/workbook.xml' => $this->workbook(),
            'xl/_rels/workbook.xml.rels' => $this->workbookRels(),
            'xl/styles.xml' => $this->styles(),
        ];
        foreach ($this->lembar as $i => $l) {
            $berkas['xl/worksheets/sheet' . ($i + 1) . '.xml'] = $this->sheet($l);
        }

        return self::zip($berkas);
    }

    private function contentTypes(): string
    {
        $s = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>'
            . '<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>';
        foreach ($this->lembar as $i => $l) {
            $s .= '<Override PartName="/xl/worksheets/sheet' . ($i + 1) . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return $s . '</Types>';
    }

    private function workbook(): string
    {
        $s = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><bookViews><workbookView/></bookViews><sheets>';
        $nama = '';
        foreach ($this->lembar as $i => $l) {
            $s .= '<sheet name="' . self::esc($l['nama']) . '" sheetId="' . ($i + 1) . '" r:id="rId' . ($i + 1) . '"/>';
            if (! empty($l['opsi']['beku'])) { // baris kepala tabel diulang di setiap halaman cetak
                $nama .= '<definedName name="_xlnm.Print_Titles" localSheetId="' . $i . '">\'' . self::esc(str_replace("'", "''", $l['nama'])) . '\'!$' . (int) $l['opsi']['beku'] . ':$' . (int) $l['opsi']['beku'] . '</definedName>';
            }
            if (! empty($l['opsi']['filter'])) {
                $ref = preg_replace('/([A-Z]+)(\d+)/', '\$$1\$$2', $l['opsi']['filter']);
                $nama .= '<definedName name="_xlnm._FilterDatabase" localSheetId="' . $i . '" hidden="1">\'' . self::esc(str_replace("'", "''", $l['nama'])) . '\'!' . $ref . '</definedName>';
            }
        }
        $s .= '</sheets>' . ($nama !== '' ? '<definedNames>' . $nama . '</definedNames>' : '') . '<calcPr calcId="191029" fullCalcOnLoad="1"/></workbook>';

        return $s;
    }

    private function workbookRels(): string
    {
        $s = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        foreach ($this->lembar as $i => $l) {
            $s .= '<Relationship Id="rId' . ($i + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . ($i + 1) . '.xml"/>';
        }
        $n = count($this->lembar) + 1;

        return $s . '<Relationship Id="rId' . $n . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';
    }

    private function styles(): string
    {
        // Warna mengikuti tampilan aplikasi: aksen #B4531F, espresso #2A201A, krem #F1EADD.
        $fonts = [
            '<font><sz val="11"/><name val="Calibri"/><family val="2"/></font>',                                  // 0 biasa
            '<font><b/><sz val="16"/><color rgb="FF2A201A"/><name val="Calibri"/><family val="2"/></font>',       // 1 judul
            '<font><i/><sz val="10"/><color rgb="FF786B5E"/><name val="Calibri"/><family val="2"/></font>',       // 2 abu-abu miring
            '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/><family val="2"/></font>',       // 3 tebal putih
            '<font><b/><sz val="11"/><name val="Calibri"/><family val="2"/></font>',                              // 4 tebal
            '<font><b/><sz val="12"/><color rgb="FFB4531F"/><name val="Calibri"/><family val="2"/></font>',       // 5 judul bagian
            '<font><b/><sz val="11"/><color rgb="FFA3322A"/><name val="Calibri"/><family val="2"/></font>',       // 6 merah
        ];
        $fills = [
            '<fill><patternFill patternType="none"/></fill>',
            '<fill><patternFill patternType="gray125"/></fill>',
            '<fill><patternFill patternType="solid"><fgColor rgb="FFB4531F"/><bgColor indexed="64"/></patternFill></fill>', // 2 kepala
            '<fill><patternFill patternType="solid"><fgColor rgb="FFF1EADD"/><bgColor indexed="64"/></patternFill></fill>', // 3 total
            '<fill><patternFill patternType="solid"><fgColor rgb="FFFBF6EE"/><bgColor indexed="64"/></patternFill></fill>', // 4 label
            '<fill><patternFill patternType="solid"><fgColor rgb="FFF7DAD6"/><bgColor indexed="64"/></patternFill></fill>', // 5 peringatan
        ];
        $garis = '<left style="thin"><color rgb="FFD9CBB5"/></left><right style="thin"><color rgb="FFD9CBB5"/></right><top style="thin"><color rgb="FFD9CBB5"/></top><bottom style="thin"><color rgb="FFD9CBB5"/></bottom><diagonal/>';
        $borders = ['<border><left/><right/><top/><bottom/><diagonal/></border>', '<border>' . $garis . '</border>'];
        // numFmtId: 3 = #,##0 ; 10 = 0.00% ; 164 = Rp ; 165 = angka desimal tanpa nol berlebih
        $x = static fn (int $font, int $fill, int $border, int $fmt, string $align = '') => '<xf numFmtId="' . $fmt . '" fontId="' . $font . '" fillId="' . $fill . '" borderId="' . $border . '" xfId="0"'
            . ($fmt ? ' applyNumberFormat="1"' : '') . ($font ? ' applyFont="1"' : '') . ($fill ? ' applyFill="1"' : '') . ($border ? ' applyBorder="1"' : '')
            . ($align !== '' ? ' applyAlignment="1"><alignment ' . $align . '/></xf>' : '/>');
        $xfs = [
            $x(0, 0, 0, 0),                                          // 0 biasa
            $x(1, 0, 0, 0),                                          // 1 judul
            $x(2, 0, 0, 0),                                          // 2 subjudul
            $x(3, 2, 1, 0, 'horizontal="center" vertical="center" wrapText="1"'), // 3 kepala
            $x(0, 0, 1, 0, 'vertical="top"'),                        // 4 teks
            $x(0, 0, 1, 164, 'vertical="top"'),                      // 5 rupiah
            $x(0, 0, 1, 3, 'vertical="top"'),                        // 6 angka
            $x(0, 0, 1, 165, 'vertical="top"'),                      // 7 desimal
            $x(0, 0, 1, 10, 'vertical="top"'),                       // 8 persen
            $x(4, 3, 1, 0),                                          // 9 total
            $x(4, 3, 1, 164),                                        // 10 total rupiah
            $x(4, 3, 1, 3),                                          // 11 total angka
            $x(5, 0, 0, 0),                                          // 12 judul bagian
            $x(0, 4, 1, 0),                                          // 13 label
            $x(4, 0, 1, 164),                                        // 14 nilai rupiah
            $x(4, 0, 1, 3),                                          // 15 nilai angka
            $x(0, 0, 1, 0, 'vertical="top" wrapText="1"'),           // 16 teks bungkus
            $x(6, 5, 1, 0, 'vertical="top"'),                        // 17 peringatan
            $x(0, 0, 1, 0, 'horizontal="center" vertical="top"'),    // 18 tengah
            $x(2, 0, 0, 0, 'wrapText="1" vertical="top"'),           // 19 catatan
        ];

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="2"><numFmt numFmtId="164" formatCode="&quot;Rp&quot;#,##0"/><numFmt numFmtId="165" formatCode="#,##0.###;-#,##0.###;0"/></numFmts>'
            . '<fonts count="' . count($fonts) . '">' . implode('', $fonts) . '</fonts>'
            . '<fills count="' . count($fills) . '">' . implode('', $fills) . '</fills>'
            . '<borders count="' . count($borders) . '">' . implode('', $borders) . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="' . count($xfs) . '">' . implode('', $xfs) . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    }

    private function sheet(array $l): string
    {
        $o = $l['opsi'];
        $s = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr><sheetViews><sheetView workbookViewId="0" showGridLines="0">';
        if (! empty($o['beku'])) {
            $s .= '<pane ySplit="' . (int) $o['beku'] . '" topLeftCell="A' . ((int) $o['beku'] + 1) . '" activePane="bottomLeft" state="frozen"/><selection pane="bottomLeft" activeCell="A' . ((int) $o['beku'] + 1) . '" sqref="A' . ((int) $o['beku'] + 1) . '"/>';
        }
        $s .= '</sheetView></sheetViews><sheetFormatPr defaultRowHeight="15"/>';
        if (! empty($o['lebar'])) {
            $s .= '<cols>';
            foreach ($o['lebar'] as $i => $w) {
                $s .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $w . '" customWidth="1"/>';
            }
            $s .= '</cols>';
        }
        $s .= '<sheetData>';
        foreach ($l['baris'] as $r => $baris) {
            $nr = $r + 1;
            $tinggi = $o['tinggi'][$nr] ?? null;
            $s .= '<row r="' . $nr . '"' . ($tinggi ? ' ht="' . $tinggi . '" customHeight="1"' : '') . '>';
            foreach ($baris as $c => $sel) {
                if ($sel === null) {
                    continue;
                }
                $sel = is_array($sel) ? $sel : ['v' => $sel];
                $ref = self::kolom($c) . $nr;
                $gaya = self::GAYA[$sel['s'] ?? 'biasa'] ?? 0;
                $v = $sel['v'] ?? null;
                $atr = ' r="' . $ref . '"' . ($gaya ? ' s="' . $gaya . '"' : '');
                if (isset($sel['f'])) {
                    $s .= '<c' . $atr . '><f>' . self::esc($sel['f']) . '</f>' . (is_numeric($v) ? '<v>' . (0 + $v) . '</v>' : '') . '</c>';
                } elseif ($v === null || $v === '') {
                    $s .= '<c' . $atr . '/>';
                } elseif (is_int($v) || is_float($v)) {
                    $s .= '<c' . $atr . '><v>' . (is_float($v) ? rtrim(rtrim(sprintf('%.6F', $v), '0'), '.') : $v) . '</v></c>';
                } else {
                    $s .= '<c' . $atr . ' t="inlineStr"><is><t>' . self::esc((string) $v) . '</t></is></c>';
                }
            }
            $s .= '</row>';
        }
        $s .= '</sheetData>';
        if (! empty($o['filter'])) {
            $s .= '<autoFilter ref="' . $o['filter'] . '"/>';
        }
        if (! empty($o['gabung'])) {
            $s .= '<mergeCells count="' . count($o['gabung']) . '">';
            foreach ($o['gabung'] as $g) {
                $s .= '<mergeCell ref="' . $g . '"/>';
            }
            $s .= '</mergeCells>';
        }
        $s .= '<pageMargins left="0.5" right="0.5" top="0.6" bottom="0.6" header="0.3" footer="0.3"/>'
            . '<pageSetup paperSize="9" orientation="' . (! empty($o['lanskap']) ? 'landscape' : 'portrait') . '" fitToWidth="1" fitToHeight="0"/></worksheet>';

        return $s;
    }

    private static function esc(string $s): string
    {
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s);

        return htmlspecialchars($s, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    /** Arsip ZIP (deflate) dari peta nama => isi, tanpa ekstensi zip PHP. */
    private static function zip(array $berkas): string
    {
        $data = '';
        $pusat = '';
        $waktu = ((date('H') << 11) | (date('i') << 5) | intdiv((int) date('s'), 2));
        $tanggal = (((date('Y') - 1980) << 9) | (date('n') << 5) | date('j'));
        foreach ($berkas as $nama => $isi) {
            $kompres = gzdeflate($isi, 6);
            $crc = crc32($isi);
            $offset = strlen($data);
            $kepala = pack('vvvvvVVVvv', 20, 0x0800, 8, $waktu, $tanggal, $crc, strlen($kompres), strlen($isi), strlen($nama), 0);
            $data .= "PK\x03\x04" . $kepala . $nama . $kompres;
            $pusat .= "PK\x01\x02" . pack('vvvvvvVVVvvvvvVV', 20, 20, 0x0800, 8, $waktu, $tanggal, $crc, strlen($kompres), strlen($isi), strlen($nama), 0, 0, 0, 0, 0, $offset) . $nama;
        }

        return $data . $pusat . "PK\x05\x06" . pack('vvvvVVv', 0, 0, count($berkas), count($berkas), strlen($pusat), strlen($data), 0);
    }
}
