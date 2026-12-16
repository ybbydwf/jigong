<?php
/**
 * 统计接口：付款 / 对账 / 考勤
 */
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/helpers.php';
require __DIR__ . '/../inc/auth.php';
require __DIR__ . '/../inc/schema.php';
require __DIR__ . '/../inc/attendance.php';

require_login_api();
ensure_schema();

$uid = current_uid();
$pdo = db();
$input = request_input();
$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($action === 'payment_summary') {
    $by = isset($_GET['by']) ? $_GET['by'] : 'project';
    if ($by === 'worker') {
        $stmt = $pdo->prepare("SELECT m.id, m.name, m.phone,
            COALESCE((SELECT SUM(i.amount) FROM work_record_items i JOIN work_records r ON r.id = i.record_id WHERE i.member_id = m.id AND r.user_id = :u1 AND r.status = 1), 0)
            + COALESCE((SELECT SUM(e.amount) FROM record_expenses e JOIN work_records r2 ON r2.id = e.record_id
                        WHERE r2.user_id = :u4 AND r2.status = 1
                          AND EXISTS (SELECT 1 FROM work_record_items i2 WHERE i2.record_id = r2.id AND i2.member_id = m.id)), 0) AS earn,
            COALESCE((SELECT SUM(p.amount) FROM payments p WHERE p.member_id = m.id AND p.user_id = :u2), 0) AS paid
            FROM members m WHERE m.user_id = :u3 AND m.status = 1 ORDER BY m.is_default DESC, m.id ASC");
        $stmt->execute(array(':u1' => $uid, ':u2' => $uid, ':u3' => $uid, ':u4' => $uid));
        $rows = $stmt->fetchAll();
        json_out(0, 'ok', array(
            'total_paid' => 0,
            'rows' => array_map(function ($r) {
                return array(
                    'id' => (int)$r['id'], 'name' => $r['name'], 'phone' => $r['phone'],
                    'earn' => (float)$r['earn'], 'paid' => (float)$r['paid'],
                    'unpaid' => (float)$r['earn'] - (float)$r['paid'],
                );
            }, $rows)
        ));
    }

    $stmt = $pdo->prepare("SELECT * FROM (
        SELECT p.id, p.name, p.sort_order,
            COALESCE((SELECT SUM(r.total_amount) FROM work_records r WHERE r.project_id = p.id AND r.user_id = p.user_id AND r.status = 1), 0) AS earn,
            COALESCE((SELECT SUM(pay.amount) FROM payments pay WHERE pay.project_id = p.id AND pay.user_id = p.user_id), 0) AS paid
            FROM projects p WHERE p.user_id = :u3 AND p.status = 1
        UNION ALL
        SELECT p.id, p.name, p.sort_order,
            COALESCE((SELECT SUM(r.total_amount) FROM work_records r WHERE r.project_id = p.id AND r.user_id = p.user_id AND r.status = 1), 0) AS earn,
            COALESCE((SELECT SUM(pay.amount) FROM payments pay WHERE pay.project_id = p.id AND pay.user_id = p.user_id), 0) AS paid
            FROM project_access a JOIN projects p ON p.id = a.project_id
            WHERE a.user_id = :u4 AND a.status = 'active' AND p.status = 1
    ) t ORDER BY t.sort_order ASC, t.id ASC");
    $stmt->execute(array(':u3' => $uid, ':u4' => $uid));
    $rows = $stmt->fetchAll();
    json_out(0, 'ok', array(
        'rows' => array_map(function ($r) {
            return array(
                'id' => (int)$r['id'], 'name' => $r['name'],
                'earn' => (float)$r['earn'], 'paid' => (float)$r['paid'],
                'unpaid' => (float)$r['earn'] - (float)$r['paid'],
            );
        }, $rows)
    ));
}

if ($action === 'payment_records') {
    $sharedIds = array();
    $stmt = $pdo->prepare("SELECT project_id FROM project_access WHERE user_id = :uid AND status = 'active'");
    $stmt->execute(array(':uid' => $uid));
    foreach ($stmt->fetchAll() as $s) { $sharedIds[] = (int)$s['project_id']; }
    $cond = $sharedIds
        ? '(pay.user_id = :uid OR pay.project_id IN (' . implode(',', $sharedIds) . '))'
        : 'pay.user_id = :uid';
    $stmt = $pdo->prepare('SELECT pay.*, m.name AS member_name, m.phone AS member_phone, p.name AS project_name
                           FROM payments pay
                           LEFT JOIN members m ON m.id = pay.member_id
                           LEFT JOIN projects p ON p.id = pay.project_id
                           WHERE ' . $cond . '
                           ORDER BY pay.pay_date DESC, pay.id DESC LIMIT 100');
    $stmt->execute(array(':uid' => $uid));
    json_out(0, 'ok', array_map(function ($r) {
        return array(
            'id' => (int)$r['id'], 'project_id' => (int)$r['project_id'], 'member_name' => $r['member_name'], 'member_phone' => $r['member_phone'], 'project_name' => $r['project_name'],
            'amount' => (float)$r['amount'], 'pay_date' => $r['pay_date'], 'remark' => $r['remark'],
            'item_name' => $r['item_name'], 'pay_method' => $r['pay_method'], 'created_at' => $r['created_at'],
        );
    }, $stmt->fetchAll()));
}

/* 按人 + 项目展开的付款数据（含已加入的共享项目） */
if ($action === 'payment_tree') {
    $scopes = array(array('uid' => $uid, 'project_id' => 0, 'project_name' => ''));
    $stmt = $pdo->prepare("SELECT a.project_id, a.owner_uid, p.name
                           FROM project_access a JOIN projects p ON p.id = a.project_id
                           WHERE a.user_id = :uid AND a.status = 'active'");
    $stmt->execute(array(':uid' => $uid));
    foreach ($stmt->fetchAll() as $s) {
        $scopes[] = array(
            'uid' => (int)$s['owner_uid'],
            'project_id' => (int)$s['project_id'],
            'project_name' => (string)$s['name'],
        );
    }

    $members = array();
    $ownerUids = array();
    foreach ($scopes as $s) { $ownerUids[(int)$s['uid']] = true; }
    foreach (array_keys($ownerUids) as $mu) {
        $stmt = $pdo->prepare('SELECT id, name, phone, is_default FROM members WHERE user_id = :uid AND status IN (1, 2)');
        $stmt->execute(array(':uid' => $mu));
        foreach ($stmt->fetchAll() as $m) {
            $members[(int)$m['id']] = array('name' => $m['name'], 'phone' => (string)$m['phone'], 'is_default' => (int)$m['is_default']);
        }
    }

    $rows = array();
    foreach ($scopes as $s) {
        $u = (int)$s['uid'];
        $pid = (int)$s['project_id'];
        $pCond = $pid > 0 ? ' AND r.project_id = :pid' : '';
        $pCond2 = $pid > 0 ? ' AND project_id = :pid2' : '';

        $sql = 'SELECT i.member_id, r.project_id, p.name AS project_name, SUM(i.amount) AS wage
                FROM work_record_items i
                JOIN work_records r ON r.id = i.record_id
                LEFT JOIN projects p ON p.id = r.project_id
                WHERE r.user_id = :u1 AND r.status = 1' . $pCond . '
                GROUP BY i.member_id, r.project_id, p.name';
        $stmt = $pdo->prepare($sql);
        $pa = array(':u1' => $u);
        if ($pid > 0) { $pa[':pid'] = $pid; }
        $stmt->execute($pa);
        foreach ($stmt->fetchAll() as $r) {
            $key = (int)$r['member_id'] . '|' . (int)$r['project_id'];
            $rows[$key] = array(
                'member_id' => (int)$r['member_id'], 'project_id' => (int)$r['project_id'],
                'project_name' => $r['project_name'] ? $r['project_name'] : '未选项目',
                'earn' => (float)$r['wage'], 'paid' => 0,
            );
        }

        $sql = 'SELECT i.member_id, r.project_id, SUM(e.amount) AS fee
                FROM record_expenses e
                JOIN work_records r ON r.id = e.record_id
                JOIN (SELECT DISTINCT record_id, member_id FROM work_record_items) i ON i.record_id = r.id
                WHERE r.user_id = :u1 AND r.status = 1' . $pCond . '
                GROUP BY i.member_id, r.project_id';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($pa);
        foreach ($stmt->fetchAll() as $r) {
            $key = (int)$r['member_id'] . '|' . (int)$r['project_id'];
            if (!isset($rows[$key])) {
                $rows[$key] = array(
                    'member_id' => (int)$r['member_id'], 'project_id' => (int)$r['project_id'],
                    'project_name' => $pid > 0 ? $s['project_name'] : ((int)$r['project_id'] > 0 ? '' : '未选项目'),
                    'earn' => 0, 'paid' => 0,
                );
            }
            $rows[$key]['earn'] += (float)$r['fee'];
        }

        $sql = 'SELECT member_id, project_id, SUM(amount) AS paid FROM payments WHERE user_id = :u1' . $pCond2 . ' GROUP BY member_id, project_id';
        $stmt = $pdo->prepare($sql);
        $pp = array(':u1' => $u);
        if ($pid > 0) { $pp[':pid2'] = $pid; }
        $stmt->execute($pp);
        foreach ($stmt->fetchAll() as $r) {
            $key = (int)$r['member_id'] . '|' . (int)$r['project_id'];
            if (!isset($rows[$key])) {
                $rows[$key] = array(
                    'member_id' => (int)$r['member_id'], 'project_id' => (int)$r['project_id'],
                    'project_name' => $pid > 0 ? $s['project_name'] : ((int)$r['project_id'] > 0 ? '' : '未选项目'),
                    'earn' => 0, 'paid' => 0,
                );
            }
            $rows[$key]['paid'] += (float)$r['paid'];
        }
    }

    $out = array();
    $total = 0;
    foreach ($rows as $r) {
        $mid = $r['member_id'];
        if (!isset($members[$mid])) { continue; }
        $unpaid = $r['earn'] - $r['paid'];
        $total += $unpaid;
        $out[] = array(
            'member_id' => $mid, 'member_name' => $members[$mid]['name'],
            'member_phone' => $members[$mid]['phone'],
            'is_default' => $members[$mid]['is_default'],
            'project_id' => $r['project_id'],
            'project_name' => $r['project_name'] !== '' ? $r['project_name'] : '未选项目',
            'earn' => $r['earn'], 'paid' => $r['paid'], 'unpaid' => $unpaid,
        );
    }
    usort($out, function ($a, $b) {
        if ($a['is_default'] !== $b['is_default']) { return $b['is_default'] - $a['is_default']; }
        if ($a['member_id'] !== $b['member_id']) { return $a['member_id'] - $b['member_id']; }
        return $a['project_id'] - $b['project_id'];
    });
    json_out(0, 'ok', array('rows' => $out, 'total_unpaid' => $total));
}

if ($action === 'payment_add') {
    $memberId = isset($input['member_id']) ? (int)$input['member_id'] : 0;
    $projectId = isset($input['project_id']) ? (int)$input['project_id'] : 0;
    $amount = isset($input['amount']) ? round((float)$input['amount'], 2) : 0;
    $date = isset($input['pay_date']) ? $input['pay_date'] : date('Y-m-d');
    $remark = isset($input['remark']) ? mb_substr(trim($input['remark']), 0, 200) : '';
    $itemName = isset($input['item_name']) ? mb_substr(trim($input['item_name']), 0, 30) : '工资';
    $payMethod = isset($input['pay_method']) ? mb_substr(trim($input['pay_method']), 0, 20) : '银行转账';
    if ($itemName === '') { $itemName = '工资'; }
    if ($payMethod === '') { $payMethod = '银行转账'; }
    if ($amount <= 0) { json_out(1, '请输入付款金额'); }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) { $date = date('Y-m-d'); }

    $dataUid = $uid;
    if ($projectId > 0) {
        $ctx = project_ctx($uid, $projectId);
        if (!$ctx) { json_out(1, '项目不存在或无权访问'); }
        $dataUid = $ctx['owner_uid'];
    }

    $stmt = $pdo->prepare('SELECT id FROM members WHERE id = :id AND user_id = :uid AND status = 1 LIMIT 1');
    $stmt->execute(array(':id' => $memberId, ':uid' => $dataUid));
    if (!$stmt->fetch()) { json_out(1, '成员不存在'); }

    // 校验本次付款不能超过未付
    $pCond = $projectId > 0 ? ' AND r.project_id = :p1' : '';
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(i.amount), 0) FROM work_record_items i
                           JOIN work_records r ON r.id = i.record_id
                           WHERE i.member_id = :m1 AND r.user_id = :u1 AND r.status = 1' . $pCond);
    $p = array(':m1' => $memberId, ':u1' => $dataUid);
    if ($projectId > 0) { $p[':p1'] = $projectId; }
    $stmt->execute($p);
    $earn = (float)$stmt->fetchColumn();

    $fCond = $projectId > 0 ? ' AND r.project_id = :p2' : '';
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(e.amount), 0) FROM record_expenses e
                           JOIN work_records r ON r.id = e.record_id
                           WHERE e.user_id = :u2 AND r.status = 1' . $fCond . '
                             AND EXISTS (SELECT 1 FROM work_record_items i2 WHERE i2.record_id = r.id AND i2.member_id = :m2)');
    $fp = array(':u2' => $dataUid, ':m2' => $memberId);
    if ($projectId > 0) { $fp[':p2'] = $projectId; }
    $stmt->execute($fp);
    $earn += (float)$stmt->fetchColumn();

    $payCond = $projectId > 0 ? ' AND project_id = :p3' : '';
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE user_id = :u3 AND member_id = :m3' . $payCond);
    $pp = array(':u3' => $dataUid, ':m3' => $memberId);
    if ($projectId > 0) { $pp[':p3'] = $projectId; }
    $stmt->execute($pp);
    $paid = (float)$stmt->fetchColumn();

    $unpaid = $earn - $paid;
    if ($amount > $unpaid + 0.005) {
        json_out(1, '付款金额不能超过未付 ' . money_text($unpaid) . ' 元');
    }

    $stmt = $pdo->prepare('INSERT INTO payments (user_id, project_id, member_id, amount, pay_date, remark, item_name, pay_method)
                           VALUES (:uid, :pid, :mid, :amt, :d, :r, :item, :method)');
    $stmt->execute(array(':uid' => $dataUid, ':pid' => $projectId, ':mid' => $memberId, ':amt' => $amount,
        ':d' => $date, ':r' => $remark, ':item' => $itemName, ':method' => $payMethod));
    json_out(0, '付款成功');
}

if ($action === 'payment_delete') {
    $id = isset($input['id']) ? (int)$input['id'] : 0;
    $stmt = $pdo->prepare('DELETE FROM payments WHERE id = :id AND user_id = :uid');
    $stmt->execute(array(':id' => $id, ':uid' => $uid));
    json_out(0, '已删除');
}

if ($action === 'reconcile') {
    $by = isset($_GET['by']) ? $_GET['by'] : 'member';
    $month = isset($_GET['month']) ? $_GET['month'] : '';
    $project_id = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
    $from = $month ? $month . '-01' : '2000-01-01';
    $to = $month ? date('Y-m-t', strtotime($from)) : '2099-12-31';

    if ($project_id > 0) {
        $stmt = $pdo->prepare("SELECT 1 FROM projects WHERE id = :pid AND user_id = :uid
                               UNION ALL
                               SELECT 1 FROM project_access WHERE project_id = :pid2 AND user_id = :uid2 AND status = 'active'");
        $stmt->execute(array(':pid' => $project_id, ':uid' => $uid, ':pid2' => $project_id, ':uid2' => $uid));
        if (!$stmt->fetchColumn()) { json_out(1, '无权访问该项目'); }
    }

    // 自有 + 共享项目的所有者账号
    $ownerUids = array((int)$uid);
    $stmt = $pdo->prepare("SELECT DISTINCT owner_uid FROM project_access WHERE user_id = :uid AND status = 'active'");
    $stmt->execute(array(':uid' => $uid));
    foreach ($stmt->fetchAll() as $s) {
        $ou = (int)$s['owner_uid'];
        if (!in_array($ou, $ownerUids, true)) { $ownerUids[] = $ou; }
    }

    if ($by === 'project') {
        $pstmt = $pdo->prepare("SELECT id, name, user_id AS owner_uid FROM projects WHERE user_id = :uid
                                UNION
                                SELECT p.id, p.name, p.user_id FROM project_access a JOIN projects p ON p.id = a.project_id
                                WHERE a.user_id = :uid2 AND a.status = 'active'
                                ORDER BY id ASC");
        $pstmt->execute(array(':uid' => $uid, ':uid2' => $uid));
        $out = array();
        foreach ($pstmt->fetchAll() as $p) {
            $ou = (int)$p['owner_uid'];
            $stmt = $pdo->prepare('SELECT COALESCE(SUM(total_amount), 0) FROM work_records WHERE project_id = :pid AND user_id = :u AND status = 1 AND work_date BETWEEN :f AND :t');
            $stmt->execute(array(':pid' => (int)$p['id'], ':u' => $ou, ':f' => $from, ':t' => $to));
            $earn = (float)$stmt->fetchColumn();
            $stmt = $pdo->prepare('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE project_id = :pid AND user_id = :u AND pay_date BETWEEN :f AND :t');
            $stmt->execute(array(':pid' => (int)$p['id'], ':u' => $ou, ':f' => $from, ':t' => $to));
            $paid = (float)$stmt->fetchColumn();
            $out[] = array('id' => (int)$p['id'], 'name' => $p['name'], 'sub' => '',
                'earn' => $earn, 'paid' => $paid, 'unpaid' => $earn - $paid);
        }
        json_out(0, 'ok', $out);
    }

    $wCond = $project_id > 0 ? ' AND r.project_id = :pidw' : '';
    $eCond = $project_id > 0 ? ' AND r2.project_id = :pide' : '';
    $pCond = $project_id > 0 ? ' AND pay.project_id = :pidp' : '';
    $qCond = $project_id > 0 ? ' AND r3.project_id = :pidq' : '';
    $having = $project_id > 0 ? ' HAVING (earn <> 0 OR paid <> 0)' : '';
    // 选中具体项目时成员只取该项目成员 + 通用成员，避免别项目专属成员混入
    $mCond = $project_id > 0 ? ' AND (m.project_id = :pidm OR m.project_id = 0)' : '';

    $out = array();
    foreach ($ownerUids as $ou) {
        $sql = "SELECT m.id, m.name, m.phone, m.job_type,
            COALESCE((SELECT SUM(i.work_qty) FROM work_record_items i JOIN work_records r3 ON r3.id = i.record_id
                      WHERE i.member_id = m.id AND r3.user_id = :u5 AND r3.status = 1 AND r3.work_date BETWEEN :f5 AND :t5" . $qCond . "), 0) AS qty,
            COALESCE((SELECT SUM(i.amount) FROM work_record_items i JOIN work_records r ON r.id = i.record_id WHERE i.member_id = m.id AND r.user_id = :u1 AND r.status = 1 AND r.work_date BETWEEN :f1 AND :t1" . $wCond . "), 0)
            + COALESCE((SELECT SUM(e.amount) FROM record_expenses e JOIN work_records r2 ON r2.id = e.record_id
                        WHERE r2.user_id = :u4 AND r2.status = 1 AND r2.work_date BETWEEN :f4 AND :t4
                          AND EXISTS (SELECT 1 FROM work_record_items i2 WHERE i2.record_id = r2.id AND i2.member_id = m.id)" . $eCond . "), 0) AS earn,
            COALESCE((SELECT SUM(pay.amount) FROM payments pay WHERE pay.member_id = m.id AND pay.user_id = :u2 AND pay.pay_date BETWEEN :f2 AND :t2" . $pCond . "), 0) AS paid
            FROM members m WHERE m.user_id = :u3 AND m.status = 1" . $mCond . $having . " ORDER BY m.is_default DESC, m.id ASC";
        $stmt = $pdo->prepare($sql);
        $params = array(':u1' => $ou, ':u2' => $ou, ':u3' => $ou, ':u4' => $ou,
            ':f1' => $from, ':t1' => $to, ':f2' => $from, ':t2' => $to, ':f4' => $from, ':t4' => $to,
            ':u5' => $ou, ':f5' => $from, ':t5' => $to);
        if ($project_id > 0) {
            $params[':pidw'] = $project_id;
            $params[':pide'] = $project_id;
            $params[':pidp'] = $project_id;
            $params[':pidq'] = $project_id;
            $params[':pidm'] = $project_id;
        }
        $stmt->execute($params);
        foreach ($stmt->fetchAll() as $r) {
            $out[] = array(
                'id' => (int)$r['id'], 'name' => $r['name'], 'sub' => $r['phone'],
                'job' => $r['job_type'], 'qty' => (float)$r['qty'],
                'earn' => (float)$r['earn'], 'paid' => (float)$r['paid'],
                'unpaid' => (float)$r['earn'] - (float)$r['paid'],
            );
        }
    }
    json_out(0, 'ok', $out);
}

if ($action === 'reconcile_detail') {
    $member_id = isset($_GET['member_id']) ? (int)$_GET['member_id'] : 0;
    $project_id = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
    if ($member_id <= 0) { json_out(1, '参数错误'); }
    $stmt = $pdo->prepare('SELECT id, name, phone, job_type, user_id FROM members WHERE id = :mid');
    $stmt->execute(array(':mid' => $member_id));
    $m = $stmt->fetch();
    if (!$m) { json_out(1, '成员不存在'); }
    $owner = (int)$m['user_id'];
    if ($owner !== (int)$uid) {
        $stmt = $pdo->prepare("SELECT 1 FROM project_access WHERE user_id = :uid AND owner_uid = :ow AND status = 'active' LIMIT 1");
        $stmt->execute(array(':uid' => $uid, ':ow' => $owner));
        if (!$stmt->fetchColumn()) { json_out(1, '无权访问该成员'); }
    }
    if ($project_id > 0) {
        $stmt = $pdo->prepare("SELECT 1 FROM projects WHERE id = :pid AND user_id = :uid
                               UNION ALL
                               SELECT 1 FROM project_access WHERE project_id = :pid2 AND user_id = :uid2 AND status = 'active'");
        $stmt->execute(array(':pid' => $project_id, ':uid' => $uid, ':pid2' => $project_id, ':uid2' => $uid));
        if (!$stmt->fetchColumn()) { json_out(1, '无权访问该项目'); }
    }

    $wCond = $project_id > 0 ? ' AND r.project_id = :pidw' : '';
    $eCond = $project_id > 0 ? ' AND r.project_id = :pide' : '';
    $pCond = $project_id > 0 ? ' AND pay.project_id = :pidp' : '';

    $stmt = $pdo->prepare("SELECT r.work_date, r.work_type, i.attendance, i.work_qty, i.overtime_qty, i.amount, p.name AS project_name
                           FROM work_record_items i
                           JOIN work_records r ON r.id = i.record_id
                           LEFT JOIN projects p ON p.id = r.project_id
                           WHERE i.member_id = :mid AND r.user_id = :uid AND r.status = 1" . $wCond . "
                           ORDER BY r.work_date DESC, r.id DESC LIMIT 500");
    $params = array(':mid' => $member_id, ':uid' => $owner);
    if ($project_id > 0) { $params[':pidw'] = $project_id; }
    $stmt->execute($params);
    $works = array();
    $qty = 0.0;
    $earn = 0.0;
    foreach ($stmt->fetchAll() as $r) {
        $qty += (float)$r['work_qty'];
        $earn += (float)$r['amount'];
        $works[] = array(
            'date' => $r['work_date'], 'project' => $r['project_name'], 'work_type' => $r['work_type'],
            'attendance' => $r['attendance'], 'qty' => (float)$r['work_qty'],
            'overtime' => (float)$r['overtime_qty'], 'amount' => (float)$r['amount'],
        );
    }

    $stmt = $pdo->prepare("SELECT r.work_date, p.name AS project_name, SUM(e.amount) AS amount
                           FROM record_expenses e
                           JOIN work_records r ON r.id = e.record_id
                           LEFT JOIN projects p ON p.id = r.project_id
                           WHERE r.user_id = :uid AND r.status = 1
                             AND EXISTS (SELECT 1 FROM work_record_items i2 WHERE i2.record_id = r.id AND i2.member_id = :mid)" . $eCond . "
                           GROUP BY r.id, r.work_date, p.name
                           ORDER BY r.work_date DESC LIMIT 500");
    $params = array(':uid' => $owner, ':mid' => $member_id);
    if ($project_id > 0) { $params[':pide'] = $project_id; }
    $stmt->execute($params);
    $expenses = array();
    foreach ($stmt->fetchAll() as $r) {
        $earn += (float)$r['amount'];
        $expenses[] = array('date' => $r['work_date'], 'project' => $r['project_name'], 'amount' => (float)$r['amount']);
    }

    $stmt = $pdo->prepare("SELECT pay.pay_date, p.name AS project_name, pay.item_name, pay.pay_method, pay.amount, pay.remark
                           FROM payments pay
                           LEFT JOIN projects p ON p.id = pay.project_id
                           WHERE pay.member_id = :mid AND pay.user_id = :uid" . $pCond . "
                           ORDER BY pay.pay_date DESC, pay.id DESC LIMIT 500");
    $params = array(':mid' => $member_id, ':uid' => $owner);
    if ($project_id > 0) { $params[':pidp'] = $project_id; }
    $stmt->execute($params);
    $pays = array();
    $paid = 0.0;
    foreach ($stmt->fetchAll() as $r) {
        $paid += (float)$r['amount'];
        $pays[] = array(
            'date' => $r['pay_date'], 'project' => $r['project_name'], 'item' => $r['item_name'],
            'method' => $r['pay_method'], 'amount' => (float)$r['amount'], 'remark' => $r['remark'],
        );
    }

    json_out(0, 'ok', array(
        'member' => array('id' => (int)$m['id'], 'name' => $m['name'], 'phone' => $m['phone'], 'job' => $m['job_type']),
        'totals' => array('qty' => $qty, 'earn' => $earn, 'paid' => $paid, 'unpaid' => $earn - $paid),
        'works' => $works, 'expenses' => $expenses, 'pays' => $pays,
    ));
}

if ($action === 'attendance') {
    $start = isset($_GET['start']) ? trim($_GET['start']) : '';
    $end = isset($_GET['end']) ? trim($_GET['end']) : '';
    if ($start === '' || $end === '') {
        $month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) { $month = date('Y-m'); }
        $days = (int)date('t', strtotime($month . '-01'));
        $start = $month . '-01';
        $end = $month . '-' . str_pad($days, 2, '0', STR_PAD_LEFT);
    }
    $range = attendance_parse_range($start, $end);
    if (!$range) { json_out(1, '日期范围不正确，最多可选 92 天'); }
    $project_id = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
    $data = attendance_data($pdo, $uid, $range[0], $range[1], $project_id);
    if ($data === null) { json_out(1, '无权访问该项目'); }
    json_out(0, 'ok', $data);
}

json_out(1, '未知操作');
