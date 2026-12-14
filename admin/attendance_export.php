<?php
/**
 * 考勤表导出：Excel(.xlsx) / PDF
 * 参数：format=excel|pdf & start=YYYY-MM-DD & end=YYYY-MM-DD & project_id=0
 */
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/helpers.php';
require __DIR__ . '/../inc/auth.php';
require __DIR__ . '/../inc/schema.php';
require __DIR__ . '/../inc/attendance.php';

if (!current_uid()) {
    header('HTTP/1.1 401 Unauthorized');
    header('Content-Type: text/plain; charset=utf-8');
    echo '未登录';
    exit;
}
ensure_schema();

$uid = current_uid();
$pdo = db();

$format = isset($_GET['format']) ? strtolower(trim($_GET['format'])) : 'excel';
if ($format !== 'pdf') { $format = 'excel'; }

$start = isset($_GET['start']) ? trim($_GET['start']) : '';
$end = isset($_GET['end']) ? trim($_GET['end']) : '';
if ($start === '' || $end === '') {
    $start = date('Y-m-01');
    $end = date('Y-m-t');
}
$range = attendance_parse_range($start, $end);
if (!$range) {
    header('HTTP/1.1 400 Bad Request');
    header('Content-Type: text/plain; charset=utf-8');
    echo '日期范围不正确，最多可选 92 天';
    exit;
}
$start = $range[0];
$end = $range[1];

$projectId = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
$data = attendance_data($pdo, $uid, $start, $end, $projectId);
if ($data === null) {
    header('HTTP/1.1 403 Forbidden');
    header('Content-Type: text/plain; charset=utf-8');
    echo '无权访问该项目';
    exit;
}

$projName = '所有项目';
if ($projectId > 0) {
    $stmt = $pdo->prepare('SELECT name FROM projects WHERE id = :id LIMIT 1');
    $stmt->execute(array(':id' => $projectId));
    $prow = $stmt->fetch();
    if ($prow) { $projName = (string)$prow['name']; }
}

/** 单元格：正工[+加班] */
function att_cell_text($c, $withUnit)
{
    $q = isset($c['q']) ? (float)$c['q'] : 0;
    $ot = isset($c['ot']) ? (float)$c['ot'] : 0;
    if ($q <= 0 && $ot <= 0) { return ''; }
    $s = '';
    if ($q > 0) {
        $s = num_text($q) . ($withUnit ? '工' : '');
    }
    if ($ot > 0) {
        $s .= '+' . num_text($ot);
    }
    return $s;
}

function att_sum_text($q, $ot)
{
    $s = '正:' . num_text($q) . '工';
    if ((float)$ot > 0) { $s .= ' 加' . num_text($ot); }
    return $s;
}

$dayLabels = array();
foreach ($data['dates'] as $info) { $dayLabels[] = $info['label']; }

/* ---------- 组装行 ---------- */
$excelRows = array();
$pdfRows = array();

$totalQ = 0.0;
$totalOt = 0.0;
$pdfDayTotals = array();
foreach ($data['totals'] as $t) {
    $totalQ += (float)$t['q'];
    $totalOt += (float)$t['ot'];
    $pdfDayTotals[] = att_cell_text($t, false);
}

foreach ($data['members'] as $m) {
    $pay = (float)$m['pay_amount'];
    $excelRow = array((string)$m['name'], '点工', att_sum_text($m['sum_q'], $m['sum_ot']));
    $pdfDays = array();
    foreach ($m['cells'] as $c) {
        $excelRow[] = att_cell_text($c, true);
        $pdfDays[] = att_cell_text($c, false);
    }
    $excelRows[] = $excelRow;
    $pdfRows[] = array('left' => array((string)$m['name'], '点工', att_sum_text($m['sum_q'], $m['sum_ot'])), 'days' => $pdfDays);
    if ($pay > 0) {
        $excelPayRow = array('', '付款', num_text($pay) . '元');
        for ($i = 0; $i < count($data['dates']); $i++) { $excelPayRow[] = ''; }
        $excelRows[] = $excelPayRow;
        $pdfRows[] = array('left' => array('', '付款', num_text($pay) . '元'), 'days' => array_fill(0, count($data['dates']), ''));
    }
}

$excelRows[] = array_merge(array('合计', '点工', att_sum_text($totalQ, $totalOt)), array_map(function ($c) {
    return att_cell_text($c, true);
}, $data['totals']));
$pdfRows[] = array('left' => array('合计', '点工', att_sum_text($totalQ, $totalOt)), 'days' => $pdfDayTotals);

$payTotal = (float)$data['pay_total'];
if ($payTotal > 0) {
    $excelRows[] = array_merge(array('', '付款', num_text($payTotal) . '元'), array_fill(0, count($data['dates']), ''));
    $pdfRows[] = array('left' => array('', '付款', num_text($payTotal) . '元'), 'days' => array_fill(0, count($data['dates']), ''));
}

$fileBase = '考勤表_' . str_replace('-', '', $start) . '-' . str_replace('-', '', $end);
$asciiBase = 'attendance_' . str_replace('-', '', $start) . '-' . str_replace('-', '', $end);

/* ---------- Excel ---------- */
require __DIR__ . '/../inc/xlsx.php';

function send_download($data, $mime, $asciiName, $cnName)
{
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . strlen($data));
    header('Content-Disposition: attachment; filename="' . $asciiName . '"; filename*=UTF-8\'\'' . rawurlencode($cnName));
    header('Cache-Control: no-store');
    echo $data;
    exit;
}

$headers = array_merge(array('姓名', '类型', '汇总'), $dayLabels);
$meta = '日期：' . $start . ' 至 ' . $end . '    项目：' . $projName . '    导出：' . date('Y-m-d H:i')
    . '    单元格：正工工数[+加班小时]';

if ($format === 'excel') {
    $bin = build_simple_xlsx('考勤表', $headers, $excelRows, $meta);
    if ($bin === '') {
        header('HTTP/1.1 500 Internal Server Error');
        header('Content-Type: text/plain; charset=utf-8');
        echo '导出失败';
        exit;
    }
    send_download($bin, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $asciiBase . '.xlsx', $fileBase . '.xlsx');
}

/* ---------- PDF ---------- */
require __DIR__ . '/../inc/pdf.php';
$fontPath = pdf_font_path();
if ($fontPath === '') {
    header('HTTP/1.1 500 Internal Server Error');
    header('Content-Type: text/plain; charset=utf-8');
    echo 'PDF 生成失败：服务器缺少中文字体，请改用 Excel 导出。';
    exit;
}

try {
    $pdf = new SimplePdfCjk($fontPath);
    // 每页放满 31 天：压缩左侧列与日期列宽，A4 横向一页容纳 31 天，第 32 天起换页
    $bin = $pdf->buildGrid('考勤表', $meta, array('姓名', '类型', '汇总'), $dayLabels, $pdfRows, array(62, 34, 68), 20, 31)->output();
} catch (Exception $e) {
    header('HTTP/1.1 500 Internal Server Error');
    header('Content-Type: text/plain; charset=utf-8');
    echo 'PDF 生成失败：' . $e->getMessage();
    exit;
}

send_download($bin, 'application/pdf', $asciiBase . '.pdf', $fileBase . '.pdf');
