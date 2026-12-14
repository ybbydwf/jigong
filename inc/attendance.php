<?php
/**
 * 考勤表数据（支持任意起止日期区间）
 */

/**
 * 校验日期范围：格式 Y-m-d、开始不晚于结束、最多 92 天
 * @return array|null array(start, end, days)
 */
function attendance_parse_range($start, $end)
{
    $start = trim((string)$start);
    $end = trim((string)$end);
    $s = DateTime::createFromFormat('!Y-m-d', $start);
    $e = DateTime::createFromFormat('!Y-m-d', $end);
    if (!$s || !$e) { return null; }
    $err = DateTime::getLastErrors();
    if (is_array($err) && ((int)$err['warning_count'] > 0 || (int)$err['error_count'] > 0)) { return null; }
    if ($s->format('Y-m-d') !== $start || $e->format('Y-m-d') !== $end) { return null; }
    if ($s > $e) { return null; }
    $days = (int)$s->diff($e)->days + 1;
    if ($days < 1 || $days > 92) { return null; }
    return array($s->format('Y-m-d'), $e->format('Y-m-d'), $days);
}

/**
 * 查询考勤数据
 * @param PDO    $pdo
 * @param int    $uid       当前登录用户
 * @param string $start     开始日期 Y-m-d
 * @param string $end       结束日期 Y-m-d
 * @param int    $projectId 0 表示所有项目
 * @return array|null 无权访问时返回 null
 */
function attendance_data($pdo, $uid, $start, $end, $projectId = 0)
{
    $projectId = (int)$projectId;
    $dataUid = (int)$uid;
    if ($projectId > 0) {
        $ctx = project_ctx($uid, $projectId);
        if (!$ctx) { return null; }
        $dataUid = (int)$ctx['owner_uid'];
    }

    // 选中具体项目时只列该项目成员 + 通用成员；所有项目视图保持全量
    $mWhere = 'm.user_id = :uid AND m.status = 1';
    $mParams = array(':uid' => $dataUid);
    if ($projectId > 0) {
        $mWhere .= ' AND (m.project_id = :pid OR m.project_id = 0)';
        $mParams[':pid'] = $projectId;
    }
    $stmt = $pdo->prepare('SELECT m.id, m.name, m.job_type FROM members m
                           WHERE ' . $mWhere . '
                           ORDER BY m.is_default DESC, m.id ASC');
    $stmt->execute($mParams);
    $members = $stmt->fetchAll();

    $sql = 'SELECT i.member_id, r.work_date, i.work_qty, i.overtime_qty
            FROM work_record_items i
            JOIN work_records r ON r.id = i.record_id
            WHERE r.status = 1 AND r.user_id = :uid AND r.work_date BETWEEN :f AND :t';
    $params = array(':uid' => $dataUid, ':f' => $start, ':t' => $end);
    if ($projectId > 0) {
        $sql .= ' AND r.project_id = :pid';
        $params[':pid'] = $projectId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $cells = array();
    foreach ($stmt->fetchAll() as $row) {
        $date = (string)$row['work_date'];
        $mid = (int)$row['member_id'];
        if (!isset($cells[$mid])) { $cells[$mid] = array(); }
        if (!isset($cells[$mid][$date])) { $cells[$mid][$date] = array('q' => 0, 'ot' => 0); }
        $cells[$mid][$date]['q'] += (float)$row['work_qty'];
        $cells[$mid][$date]['ot'] += (float)$row['overtime_qty'];
    }

    $paySql = 'SELECT member_id, SUM(amount) AS amt FROM payments
               WHERE user_id = :uid AND pay_date BETWEEN :f AND :t';
    $payParams = array(':uid' => $dataUid, ':f' => $start, ':t' => $end);
    if ($projectId > 0) {
        $paySql .= ' AND project_id = :pid';
        $payParams[':pid'] = $projectId;
    }
    $paySql .= ' GROUP BY member_id';
    $stmt = $pdo->prepare($paySql);
    $stmt->execute($payParams);
    $payMap = array();
    foreach ($stmt->fetchAll() as $row) {
        $payMap[(int)$row['member_id']] = (float)$row['amt'];
    }

    /* 日期列 */
    $crossMonth = substr($start, 0, 7) !== substr($end, 0, 7);
    $dates = array();
    $cur = new DateTime($start);
    $last = new DateTime($end);
    while ($cur <= $last) {
        $dates[] = array(
            'date' => $cur->format('Y-m-d'),
            'label' => $crossMonth ? $cur->format('m-d') : $cur->format('j') . '号',
        );
        $cur->modify('+1 day');
    }

    $totals = array();
    foreach ($dates as $info) {
        $totals[] = array('q' => 0, 'ot' => 0);
    }

    $out = array();
    $payTotal = 0;
    foreach ($members as $m) {
        $mid = (int)$m['id'];
        $row = array(
            'id' => $mid,
            'name' => $m['name'],
            'job_type' => $m['job_type'],
            'cells' => array(),
            'sum_q' => 0,
            'sum_ot' => 0,
            'pay_amount' => isset($payMap[$mid]) ? $payMap[$mid] : 0,
        );
        foreach ($dates as $di => $info) {
            $date = $info['date'];
            $c = isset($cells[$mid][$date]) ? $cells[$mid][$date] : null;
            if ($c) {
                $row['cells'][] = array('q' => $c['q'], 'ot' => $c['ot']);
                $row['sum_q'] += $c['q'];
                $row['sum_ot'] += $c['ot'];
                $totals[$di]['q'] += $c['q'];
                $totals[$di]['ot'] += $c['ot'];
            } else {
                $row['cells'][] = array('q' => 0, 'ot' => 0);
            }
        }
        $payTotal += $row['pay_amount'];
        $out[] = $row;
    }

    return array(
        'start' => $start,
        'end' => $end,
        'days' => count($dates),
        'dates' => $dates,
        'project_id' => $projectId,
        'members' => $out,
        'totals' => $totals,
        'pay_total' => $payTotal,
    );
}
