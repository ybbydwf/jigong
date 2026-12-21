<?php
/**
 * 考勤自助查询接口（免登录，H5）
 *
 * 流程：手机号 + 身份证后六位 -> 会话内验证 -> 查询考勤 / 工资 / 付款
 * 防护：失败 3 次后要求图形验证码；连续失败 5 次锁定 10 分钟
 */
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/helpers.php';
require __DIR__ . '/../inc/schema.php';
require __DIR__ . '/../inc/attendance.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Cache-Control: no-store, no-cache, must-revalidate');
ensure_schema();

$pdo = db();
$input = request_input();
$action = isset($_GET['action']) ? (string)$_GET['action'] : '';

define('Q_CAPTCHA_AFTER', 3);   // 失败达到该次数后要求验证码
define('Q_MAX_FAIL', 5);        // 连续失败达到该次数锁定
define('Q_LOCK_SECONDS', 600);  // 锁定时长
define('Q_AUTH_TTL', 7200);     // 验证通过后会话有效期
define('Q_MAX_PAIRS', 50);      // 同一手机号最多合并的成员记录数

/* ---------- 小工具 ---------- */

/** 去掉空白并转大写，用于身份证比对 */
function q_norm($s)
{
    return strtoupper(preg_replace('/\s+/', '', (string)$s));
}

/** 身份证后六位（长度不足 6 位时取全部） */
function q_id_tail($idCard)
{
    $id = q_norm($idCard);
    if ($id === '') { return ''; }
    return strlen($id) > 6 ? substr($id, -6) : $id;
}

/** 失败计数与锁定状态 */
function q_fail_state()
{
    return array(
        'fail' => isset($_SESSION['q_fail']) ? (int)$_SESSION['q_fail'] : 0,
        'lock' => isset($_SESSION['q_lock']) ? (int)$_SESSION['q_lock'] : 0,
    );
}

function q_add_fail()
{
    $st = q_fail_state();
    $fail = $st['fail'] + 1;
    $_SESSION['q_fail'] = $fail;
    if ($fail >= Q_MAX_FAIL) {
        $_SESSION['q_lock'] = time() + Q_LOCK_SECONDS;
    }
    return $fail;
}

function q_reset_fail()
{
    unset($_SESSION['q_fail'], $_SESSION['q_lock']);
}

/** 锁定剩余秒数，0 表示未锁定 */
function q_lock_left()
{
    $st = q_fail_state();
    if ($st['lock'] <= 0) { return 0; }
    $left = $st['lock'] - time();
    if ($left <= 0) {
        q_reset_fail();
        return 0;
    }
    return $left;
}

/** 当前会话已验证的身份，无效返回 null */
function q_auth()
{
    if (empty($_SESSION['q_auth']) || !is_array($_SESSION['q_auth'])) { return null; }
    $auth = $_SESSION['q_auth'];
    if (!isset($auth['at']) || (time() - (int)$auth['at']) > Q_AUTH_TTL) {
        unset($_SESSION['q_auth']);
        return null;
    }
    if (empty($auth['pairs']) || !is_array($auth['pairs'])) { return null; }
    return $auth;
}

/** 由 (member_id, user_id) 配对生成 SQL 条件，占位符唯一，避免重复绑定 */
function q_pair_cond($pairs, $memberCol, $userCol, &$params, $prefix)
{
    $parts = array();
    foreach ($pairs as $k => $p) {
        $mk = ':' . $prefix . 'm' . $k;
        $uk = ':' . $prefix . 'u' . $k;
        $parts[] = '(' . $memberCol . ' = ' . $mk . ' AND ' . $userCol . ' = ' . $uk . ')';
        $params[$mk] = (int)$p['id'];
        $params[$uk] = (int)$p['user_id'];
    }
    return '(' . implode(' OR ', $parts) . ')';
}

/** 该手机号下的全部有效成员记录 */
function q_members_by_phone($pdo, $phone)
{
    $stmt = $pdo->prepare("SELECT id, user_id, name, phone, id_card, job_type, project_id
                           FROM members
                           WHERE REPLACE(REPLACE(phone, ' ', ''), '-', '') = :p AND status = 1
                           ORDER BY id ASC LIMIT " . (Q_MAX_PAIRS + 1));
    $stmt->execute(array(':p' => $phone));
    return $stmt->fetchAll();
}

/** 成员可查询的项目列表（按考勤 + 付款出现过的项目去重） */
function q_projects($pdo, $pairs)
{
    $params = array();
    $cond = q_pair_cond($pairs, 'i.member_id', 'r.user_id', $params, 'a');
    $sql = "SELECT DISTINCT r.project_id AS pid, COALESCE(p.name, '未命名项目') AS name
            FROM work_record_items i
            JOIN work_records r ON r.id = i.record_id
            LEFT JOIN projects p ON p.id = r.project_id
            WHERE r.status = 1 AND " . $cond;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $map = array();
    foreach ($stmt->fetchAll() as $r) {
        $map[(int)$r['pid']] = (string)$r['name'];
    }

    $params2 = array();
    $cond2 = q_pair_cond($pairs, 'pay.member_id', 'pay.user_id', $params2, 'b');
    $sql2 = "SELECT DISTINCT pay.project_id AS pid, COALESCE(p.name, '未命名项目') AS name
             FROM payments pay
             LEFT JOIN projects p ON p.id = pay.project_id
             WHERE " . $cond2;
    $stmt = $pdo->prepare($sql2);
    $stmt->execute($params2);
    foreach ($stmt->fetchAll() as $r) {
        $pid = (int)$r['pid'];
        if (!isset($map[$pid])) { $map[$pid] = (string)$r['name']; }
    }

    $out = array();
    foreach ($map as $pid => $name) {
        $out[] = array('id' => $pid, 'name' => $name);
    }
    usort($out, function ($a, $b) {
        return strcmp($a['name'], $b['name']);
    });
    return $out;
}

/* ---------- 校验验证码 ---------- */
function q_check_captcha($code)
{
    $code = strtoupper(trim((string)$code));
    $real = isset($_SESSION['captcha']) ? strtoupper((string)$_SESSION['captcha']) : '';
    unset($_SESSION['captcha']);
    if ($real === '' || $code === '') { return false; }
    return $real === $code;
}

/* ================= 会话状态 ================= */
if ($action === 'init') {
    $auth = q_auth();
    $st = q_fail_state();
    $data = array(
        'authed'       => $auth ? true : false,
        'need_captcha' => $st['fail'] >= Q_CAPTCHA_AFTER,
        'lock_left'    => q_lock_left(),
        'today'        => date('Y-m-d'),
        'month_start'  => date('Y-m-01'),
    );
    if ($auth) {
        $data['phone'] = $auth['phone'];
        $data['names'] = $auth['names'];
        $data['projects'] = q_projects($pdo, $auth['pairs']);
    }
    json_out(0, 'ok', $data);
}

/* ================= 退出 ================= */
if ($action === 'logout') {
    unset($_SESSION['q_auth']);
    q_reset_fail();
    json_out(0, 'ok');
}

/* ================= 验证身份 ================= */
if ($action === 'verify') {
    $phone = isset($input['phone']) ? preg_replace('/\s+/', '', (string)$input['phone']) : '';
    $pwd   = isset($input['pwd']) ? trim((string)$input['pwd']) : '';
    $cap   = isset($input['captcha']) ? (string)$input['captcha'] : '';

    if (!preg_match('/^\d{11}$/', $phone)) { json_out(1, '请输入 11 位手机号'); }
    if ($pwd === '') { json_out(1, '请输入密码'); }

    $left = q_lock_left();
    if ($left > 0) {
        json_out(1, '查询已锁定，请 ' . max(1, (int)ceil($left / 60)) . ' 分钟后再试', array(
            'lock_left' => $left, 'need_captcha' => true,
        ));
    }

    $st = q_fail_state();
    $needCaptcha = $st['fail'] >= Q_CAPTCHA_AFTER;
    if ($needCaptcha) {
        if (!q_check_captcha($cap)) {
            $fail = q_add_fail();
            $leftNow = q_lock_left();
            json_out(1, $leftNow > 0 ? '查询已锁定，请 ' . max(1, (int)ceil($leftNow / 60)) . ' 分钟后再试' : '验证码不正确', array(
                'need_captcha' => true, 'lock_left' => $leftNow, 'fail' => $fail,
            ));
        }
    }

    $rows = q_members_by_phone($pdo, $phone);
    if (!$rows) {
        q_add_fail();
        json_out(1, '手机号或密码不正确', array('need_captcha' => q_fail_state()['fail'] >= Q_CAPTCHA_AFTER));
    }

    $pwdNorm = q_norm($pwd);
    $matched = array();
    $hasIdCard = false;
    foreach ($rows as $r) {
        $tail = q_id_tail($r['id_card']);
        if ($tail !== '') { $hasIdCard = true; }
        if ($tail !== '' && $tail === $pwdNorm) { $matched[] = $r; }
    }

    if (!$matched) {
        q_add_fail();
        if (!$hasIdCard) {
            json_out(1, '该手机号未录入身份证，请联系班组长', array(
                'need_captcha' => q_fail_state()['fail'] >= Q_CAPTCHA_AFTER,
            ));
        }
        json_out(1, '手机号或密码不正确', array('need_captcha' => q_fail_state()['fail'] >= Q_CAPTCHA_AFTER));
    }

    if (count($matched) > Q_MAX_PAIRS) { $matched = array_slice($matched, 0, Q_MAX_PAIRS); }

    $pairs = array();
    $names = array();
    foreach ($matched as $r) {
        $pairs[] = array('id' => (int)$r['id'], 'user_id' => (int)$r['user_id']);
        $nm = trim((string)$r['name']);
        if ($nm !== '' && !in_array($nm, $names, true)) { $names[] = $nm; }
    }

    q_reset_fail();
    $_SESSION['q_auth'] = array(
        'phone' => $phone,
        'pairs' => $pairs,
        'names' => $names,
        'at'    => time(),
    );

    json_out(0, 'ok', array(
        'phone'    => $phone,
        'names'    => $names,
        'projects' => q_projects($pdo, $pairs),
        'today'    => date('Y-m-d'),
    ));
}

/* ================= 查询考勤 ================= */
if ($action === 'records') {
    $auth = q_auth();
    if (!$auth) { json_out(2, '请先验证身份'); }

    $start = isset($_GET['start']) ? trim((string)$_GET['start']) : '';
    $end   = isset($_GET['end']) ? trim((string)$_GET['end']) : '';
    if ($start === '' || $end === '') {
        $start = date('Y-m-01');
        $end = date('Y-m-d');
    }
    $range = attendance_parse_range($start, $end);
    if (!$range) { json_out(1, '日期范围不正确，最多可选 92 天'); }
    list($from, $to, $dayCount) = $range;

    $projectId = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
    $pairs = $auth['pairs'];
    $pCond = $projectId > 0 ? ' AND r.project_id = :pid' : '';

    /* --- 考勤明细 --- */
    $params = array(':f' => $from, ':t' => $to);
    $cond = q_pair_cond($pairs, 'i.member_id', 'r.user_id', $params, 'w');
    if ($projectId > 0) { $params[':pid'] = $projectId; }
    $stmt = $pdo->prepare("SELECT r.id AS rid, r.work_date, r.work_type, r.piece_content, r.piece_price, r.piece_qty,
                                  r.short_wage, r.remark, r.project_id,
                                  i.attendance, i.work_qty, i.overtime_qty, i.amount,
                                  COALESCE(p.name, '未命名项目') AS project_name
                           FROM work_record_items i
                           JOIN work_records r ON r.id = i.record_id
                           LEFT JOIN projects p ON p.id = r.project_id
                           WHERE r.status = 1 AND r.work_date BETWEEN :f AND :t
                             AND " . $cond . $pCond . "
                           ORDER BY r.work_date DESC, r.id DESC, i.id ASC");
    $stmt->execute($params);

    $days = array();
    $recordIds = array();
    $sumQty = 0.0; $sumOt = 0.0; $sumAmt = 0.0;
    foreach ($stmt->fetchAll() as $r) {
        $date = (string)$r['work_date'];
        $rid = (int)$r['rid'];
        if (!isset($days[$date])) {
            $days[$date] = array(
                'date' => $date,
                'weekday' => array('日', '一', '二', '三', '四', '五', '六')[(int)date('w', strtotime($date))],
                'items' => array(),
                'fees' => array(),
                'fee_total' => 0.0,
                'day_amount' => 0.0,
            );
        }
        $recordIds[$rid] = $date;
        $qty = (float)$r['work_qty'];
        $ot = (float)$r['overtime_qty'];
        $amt = (float)$r['amount'];
        $sumQty += $qty; $sumOt += $ot; $sumAmt += $amt;
        $days[$date]['day_amount'] += $amt;
        $days[$date]['items'][] = array(
            'project'     => (string)$r['project_name'],
            'work_type'   => (string)$r['work_type'],
            'attendance'  => (string)$r['attendance'],
            'qty'         => $qty,
            'overtime'    => $ot,
            'amount'      => $amt,
            'remark'      => (string)$r['remark'],
            'piece_content' => (string)$r['piece_content'],
            'piece_price' => (float)$r['piece_price'],
            'piece_qty'   => (float)$r['piece_qty'],
        );
    }

    /* --- 其他费用（每人） --- */
    if ($recordIds) {
        $paramsE = array(':f' => $from, ':t' => $to);
        $condE = q_pair_cond($pairs, 'i2.member_id', 'r.user_id', $paramsE, 'e');
        if ($projectId > 0) { $paramsE[':pid'] = $projectId; }
        $stmt = $pdo->prepare("SELECT e.record_id, e.title, e.amount, r.work_date
                               FROM record_expenses e
                               JOIN work_records r ON r.id = e.record_id
                               WHERE r.status = 1 AND r.work_date BETWEEN :f AND :t
                                 AND EXISTS (SELECT 1 FROM work_record_items i2
                                             WHERE i2.record_id = r.id AND " . $condE . ")" . $pCond . "
                               ORDER BY e.id ASC");
        $stmt->execute($paramsE);
        $feeTotal = 0.0;
        foreach ($stmt->fetchAll() as $e) {
            $date = (string)$e['work_date'];
            if (!isset($days[$date])) { continue; }
            $amt = (float)$e['amount'];
            $feeTotal += $amt;
            $days[$date]['fees'][] = array('title' => (string)$e['title'], 'amount' => $amt);
            $days[$date]['fee_total'] += $amt;
            $days[$date]['day_amount'] += $amt;
        }
    } else {
        $feeTotal = 0.0;
    }

    /* --- 付款记录 --- */
    $paramsP = array(':f' => $from, ':t' => $to);
    $condP = q_pair_cond($pairs, 'pay.member_id', 'pay.user_id', $paramsP, 'p');
    $payCond = $projectId > 0 ? ' AND pay.project_id = :pid' : '';
    if ($projectId > 0) { $paramsP[':pid'] = $projectId; }
    $stmt = $pdo->prepare("SELECT pay.id, pay.pay_date, pay.amount, pay.item_name, pay.pay_method, pay.remark,
                                  COALESCE(p.name, '未命名项目') AS project_name
                           FROM payments pay
                           LEFT JOIN projects p ON p.id = pay.project_id
                           WHERE pay.pay_date BETWEEN :f AND :t AND " . $condP . $payCond . "
                           ORDER BY pay.pay_date DESC, pay.id DESC LIMIT 300");
    $stmt->execute($paramsP);
    $pays = array();
    $sumPaid = 0.0;
    foreach ($stmt->fetchAll() as $r) {
        $amt = (float)$r['amount'];
        $sumPaid += $amt;
        $pays[] = array(
            'date'    => (string)$r['pay_date'],
            'project' => (string)$r['project_name'],
            'item'    => (string)$r['item_name'],
            'method'  => (string)$r['pay_method'],
            'amount'  => $amt,
            'remark'  => (string)$r['remark'],
        );
    }

    $workDays = 0;
    foreach ($days as $d) {
        foreach ($d['items'] as $it) {
            if ($it['qty'] > 0) { $workDays++; break; }
        }
    }

    $earn = $sumAmt + $feeTotal;
    $list = array_values($days);
    usort($list, function ($a, $b) { return strcmp($b['date'], $a['date']); });

    json_out(0, 'ok', array(
        'start'    => $from,
        'end'      => $to,
        'days'     => $dayCount,
        'projects' => q_projects($pdo, $pairs),
        'summary'  => array(
            'work_days' => $workDays,
            'qty'       => $sumQty,
            'overtime'  => $sumOt,
            'wage'      => $sumAmt,
            'fee'       => $feeTotal,
            'earn'      => $earn,
            'paid'      => $sumPaid,
            'unpaid'    => $earn - $sumPaid,
        ),
        'list' => $list,
        'pays' => $pays,
    ));
}

json_out(1, '未知操作');
