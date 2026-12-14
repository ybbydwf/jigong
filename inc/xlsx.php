<?php
/**
 * 极简 xlsx 生成（内联字符串，不依赖 ZipArchive / PhpSpreadsheet）
 */

function xesc($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_XML1, 'UTF-8');
}

function col_letter($n)
{
    $s = '';
    while ($n > 0) {
        $n--;
        $s = chr(65 + $n % 26) . $s;
        $n = (int)floor($n / 26);
    }
    return $s;
}

/** 手写 zip（仅存储不压缩） */
function zip_bytes($files)
{
    $body = '';
    $central = '';
    $offset = 0;
    $count = 0;
    $dosDate = 33;
    foreach ($files as $name => $content) {
        $crc = crc32($content);
        $size = strlen($content);
        $nameLen = strlen($name);
        $local = pack('V', 0x04034b50) . pack('v', 20) . pack('v', 0) . pack('v', 0)
            . pack('v', 0) . pack('v', $dosDate)
            . pack('V', $crc) . pack('V', $size) . pack('V', $size)
            . pack('v', $nameLen) . pack('v', 0) . $name . $content;
        $body .= $local;
        $central .= pack('V', 0x02014b50) . pack('v', 20) . pack('v', 20)
            . pack('v', 0) . pack('v', 0) . pack('v', 0) . pack('v', $dosDate)
            . pack('V', $crc) . pack('V', $size) . pack('V', $size)
            . pack('v', $nameLen) . pack('v', 0) . pack('v', 0)
            . pack('v', 0) . pack('v', 0) . pack('V', 0) . pack('V', $offset) . $name;
        $offset += strlen($local);
        $count++;
    }
    $end = pack('V', 0x06054b50) . pack('v', 0) . pack('v', 0)
        . pack('v', $count) . pack('v', $count)
        . pack('V', strlen($central)) . pack('V', strlen($body)) . pack('v', 0);
    return $body . $central . $end;
}

/**
 * 生成单 sheet 的 xlsx
 * @param string $sheetName
 * @param array  $headers
 * @param array  $rows
 * @param string $metaLine 可选的说明行（如日期区间、项目），显示在表头上方
 */
function build_simple_xlsx($sheetName, $headers, $rows, $metaLine = '')
{
    $lastCol = col_letter(count($headers));
    $sheetRows = '';
    $hasMeta = ($metaLine !== '');
    $headRow = $hasMeta ? 2 : 1;

    if ($hasMeta) {
        $sheetRows .= '<row r="1"><c r="A1" s="2" t="inlineStr"><is><t>' . xesc($metaLine) . '</t></is></c></row>';
    }

    $cells = '';
    foreach ($headers as $i => $h) {
        $cells .= '<c r="' . col_letter($i + 1) . $headRow . '" s="1" t="inlineStr"><is><t>' . xesc($h) . '</t></is></c>';
    }
    $sheetRows .= '<row r="' . $headRow . '">' . $cells . '</row>';

    $r = $headRow;
    foreach ($rows as $row) {
        $r++;
        $cells = '';
        foreach ($row as $i => $v) {
            $cells .= '<c r="' . col_letter($i + 1) . $r . '" t="inlineStr"><is><t>' . xesc($v) . '</t></is></c>';
        }
        $sheetRows .= '<row r="' . $r . '">' . $cells . '</row>';
    }

    $cols = '<cols><col min="1" max="1" width="16" customWidth="1"/>'
        . '<col min="2" max="2" width="8" customWidth="1"/>'
        . '<col min="3" max="3" width="22" customWidth="1"/>'
        . '<col min="4" max="' . count($headers) . '" width="10" customWidth="1"/></cols>';

    $freezeRows = $hasMeta ? 2 : 1;
    $topLeft = 'D' . ($freezeRows + 1);
    $mergeCells = $hasMeta ? '<mergeCells count="1"><mergeCell ref="A1:' . $lastCol . '1"/></mergeCells>' : '';

    $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
        . ' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<dimension ref="A1:' . $lastCol . $r . '"/>'
        . '<sheetViews><sheetView workbookViewId="0">'
        . '<pane xSplit="3" ySplit="' . $freezeRows . '" topLeftCell="' . $topLeft . '" activePane="bottomRight" state="frozen"/>'
        . '</sheetView></sheetViews>'
        . $cols
        . '<sheetData>' . $sheetRows . '</sheetData>'
        . $mergeCells
        . '</worksheet>';

    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . '</Types>';

    $files = array(
        '[Content_Types].xml' => $contentTypes,
        '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>',
        'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . xesc($sheetName) . '" sheetId="1" r:id="rId1"/></sheets></workbook>',
        'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>',
        'xl/styles.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2"><font><sz val="11"/><name val="宋体"/></font><font><b/><sz val="11"/><name val="宋体"/></font></fonts>'
            . '<fills count="1"><fill><patternFill patternType="none"/></fill></fills>'
            . '<borders count="1"><border/></borders>'
            . '<cellStyleXfs count="1"><xf/></cellStyleXfs>'
            . '<cellXfs count="3"><xf xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>',
        'xl/worksheets/sheet1.xml' => $sheet,
    );

    return zip_bytes($files);
}
