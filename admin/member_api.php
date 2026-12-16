<?php
/**
 * 成员接口
 */
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/helpers.php';
require __DIR__ . '/../inc/auth.php';
require __DIR__ . '/../inc/schema.php';

require_login_api();
ensure_schema();

$uid = current_uid();
$pdo = db();
$input = request_input();
$action = isset($_GET['action']) ? $_GET['action'] : (isset($input['action']) ? $input['action'] : '');
$id = isset($input['id']) ? (int)$input['id'] : (isset($_GET['id']) ? (int)$_GET['id'] : 0);

/** 成员证件照片字段白名单 */
function member_photo_field($key)
{
    $map = array(
        'bank_card_photo' => 'bank_card_photo',
        'id_card_front' => 'id_card_front',
        'id_card_back' => 'id_card_back',
    );
    return isset($map[$key]) ? $map[$key] : '';
}

/** 资料完整性：返回未填写的字段名，口径与「报名资料详情」一致 */
function member_missing_fields($m)
{
    $checks = array(
        'phone' => '手机号',
        'job_type' => '工种',
        'id_card' => '身份证号',
        'bank_card' => '银行卡号',
        'bank_name' => '开户行',
        'bank_card_photo' => '银行卡照片',
        'id_card_front' => '身份证正面',
        'id_card_back' => '身份证反面',
    );
    $missing = array();
    foreach ($checks as $key => $label) {
        if (trim((string)(isset($m[$key]) ? $m[$key] : '')) === '') {
            $missing[] = $label;
        }
    }
    return $missing;
}

if ($action === 'list') {
    $projectId = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
    $dataUid = $uid;
    if ($projectId > 0) {
        $ctx = project_ctx($uid, $projectId);
        if (!$ctx) { json_out(1, '无权访问该项目'); }
        $dataUid = $ctx['owner_uid'];
    }
    // 按项目隔离：只返回「归属该项目」或「通用成员(project_id=0，历史遗留)」；
    // 不传 project_id 时保持旧行为（返回该用户全部成员），兼容旧版 App。
    $where = 'm.user_id = :uid AND m.status = 1';
    $params = array(':uid' => $dataUid);
    if ($projectId > 0) {
        $where .= ' AND (m.project_id = :pid OR m.project_id = 0)';
        $params[':pid'] = $projectId;
    }
    $stmt = $pdo->prepare('SELECT m.id, m.name, m.phone, m.job_type, m.avatar, m.is_default, m.id_card,
                           m.bank_card, m.bank_name, m.bank_card_photo, m.id_card_front, m.id_card_back,
                           m.star_finance, m.star_skill, m.star_reliable,
                           COALESCE(j.daily_wage, 0) AS wage, COALESCE(j.hours_per_unit, 0) AS hours
                           FROM members m
                           LEFT JOIN job_types j ON j.user_id = m.user_id AND j.name = m.job_type
                           WHERE ' . $where . '
                           ORDER BY m.is_default DESC, m.id ASC');
    $stmt->execute($params);
    json_out(0, 'ok', array_map(function ($m) {
        $starF = (int)$m['star_finance'];
        $starS = (int)$m['star_skill'];
        $starR = (int)$m['star_reliable'];
        return array(
            'id' => (int)$m['id'], 'name' => $m['name'], 'phone' => $m['phone'],
            'jobType' => (string)$m['job_type'], 'wage' => (float)$m['wage'],
            'hours' => (float)$m['hours'], 'age' => id_card_age($m['id_card']),
            'avatar' => $m['avatar'], 'isDefault' => (int)$m['is_default'] === 1,
            'missing' => member_missing_fields($m),
            'starFinance' => $starF, 'starSkill' => $starS, 'starReliable' => $starR,
            'starTotal' => $starF + $starS + $starR,
        );
    }, $stmt->fetchAll()));
}

if ($action === 'get') {
    $stmt = $pdo->prepare('SELECT * FROM members WHERE id = :id AND user_id = :uid AND status IN (1, 2) LIMIT 1');
    $stmt->execute(array(':id' => $id, ':uid' => $uid));
    $m = $stmt->fetch();
    if (!$m) { json_out(1, '成员不存在'); }
    // 未付工资：归档前提示用，历史记工与付款照常统计
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(i.amount), 0) FROM work_record_items i
                           JOIN work_records r ON r.id = i.record_id
                           WHERE i.member_id = :mid AND r.user_id = :uid AND r.status = 1');
    $stmt->execute(array(':mid' => $id, ':uid' => $uid));
    $earn = (float)$stmt->fetchColumn();
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE member_id = :mid AND user_id = :uid');
    $stmt->execute(array(':mid' => $id, ':uid' => $uid));
    $paid = (float)$stmt->fetchColumn();
    json_out(0, 'ok', array(
        'id' => (int)$m['id'], 'name' => $m['name'], 'phone' => $m['phone'],
        'jobType' => (string)$m['job_type'], 'avatar' => $m['avatar'],
        'idCard' => (string)$m['id_card'], 'age' => id_card_age($m['id_card']),
        'bankCard' => (string)$m['bank_card'], 'bankName' => (string)$m['bank_name'],
        'bankCode' => (string)$m['bank_code'], 'bankCardPhoto' => (string)$m['bank_card_photo'],
        'idCardFront' => (string)$m['id_card_front'], 'idCardBack' => (string)$m['id_card_back'],
        'isDefault' => (int)$m['is_default'] === 1,
        'archived' => (int)$m['status'] === 2,
        'unpaid' => round($earn - $paid, 2),
        'starFinance' => (int)$m['star_finance'],
        'starSkill' => (int)$m['star_skill'],
        'starReliable' => (int)$m['star_reliable'],
    ));
}

/* 图片字段只允许本站上传目录下的文件 */
function clean_image_path($value)
{
    $value = trim((string)$value);
    if ($value === '') { return ''; }
    return preg_match('#^uploads/[A-Za-z0-9_\-/]+\.(jpg|jpeg|png|gif|webp)$#i', $value) ? $value : '';
}

if ($action === 'add') {
    $name = isset($input['name']) ? trim($input['name']) : '';
    $phone = isset($input['phone']) ? trim($input['phone']) : '';
    $job = isset($input['job_type']) ? trim($input['job_type']) : '';
    $bankCard = isset($input['bank_card']) ? trim($input['bank_card']) : '';
    $bankName = isset($input['bank_name']) ? trim($input['bank_name']) : '';
    $bankCode = isset($input['bank_code']) ? trim($input['bank_code']) : '';
    $idCard = isset($input['id_card']) ? trim($input['id_card']) : '';
    $starF = isset($input['star_finance']) ? max(0, min(5, (int)$input['star_finance'])) : 0;
    $starS = isset($input['star_skill']) ? max(0, min(5, (int)$input['star_skill'])) : 0;
    $starR = isset($input['star_reliable']) ? max(0, min(5, (int)$input['star_reliable'])) : 0;
    $projectId = isset($input['project_id']) ? (int)$input['project_id'] : 0;
    if ($name === '') { json_out(1, '请输入姓名'); }
    if ($phone !== '' && !preg_match('/^\d{11}$/', $phone)) { json_out(1, '手机号需为 11 位'); }
    // 指定项目时校验权限，成员归属该项目；未指定则保持通用成员(project_id=0)，兼容旧版 App
    if ($projectId > 0 && !project_ctx($uid, $projectId)) { json_out(1, '无权访问该项目'); }
    $stmt = $pdo->prepare('INSERT INTO members (project_id, user_id, name, phone, job_type, id_card, bank_card, bank_name, bank_code, bank_card_photo, id_card_front, id_card_back, star_finance, star_skill, star_reliable, is_default, status)
                           VALUES (:pid, :uid, :n, :p, :j, :idc, :bc, :bn, :bcode, :bphoto, :front, :back, :sf, :ss, :sr, 0, 1)');
    $stmt->execute(array(
        ':pid' => $projectId, ':uid' => $uid, ':n' => mb_substr($name, 0, 20), ':p' => $phone, ':j' => mb_substr($job, 0, 20),
        ':idc' => mb_substr($idCard, 0, 18),
        ':bc' => mb_substr($bankCard, 0, 30), ':bn' => mb_substr($bankName, 0, 100), ':bcode' => mb_substr($bankCode, 0, 30),
        ':bphoto' => clean_image_path(isset($input['bank_card_photo']) ? $input['bank_card_photo'] : ''),
        ':front' => clean_image_path(isset($input['id_card_front']) ? $input['id_card_front'] : ''),
        ':back' => clean_image_path(isset($input['id_card_back']) ? $input['id_card_back'] : ''),
        ':sf' => $starF, ':ss' => $starS, ':sr' => $starR,
    ));
    json_out(0, '已添加', array('id' => (int)$pdo->lastInsertId()));
}

if ($action === 'update') {
    $stmt = $pdo->prepare('SELECT * FROM members WHERE id = :id AND user_id = :uid AND status IN (1, 2) LIMIT 1');
    $stmt->execute(array(':id' => $id, ':uid' => $uid));
    $m = $stmt->fetch();
    if (!$m) { json_out(1, '成员不存在'); }
    $name = array_key_exists('name', $input) ? trim($input['name']) : $m['name'];
    $phone = array_key_exists('phone', $input) ? trim($input['phone']) : $m['phone'];
    $job = array_key_exists('job_type', $input) ? trim($input['job_type']) : $m['job_type'];
    $bankCard = array_key_exists('bank_card', $input) ? trim($input['bank_card']) : $m['bank_card'];
    $bankName = array_key_exists('bank_name', $input) ? trim($input['bank_name']) : $m['bank_name'];
    $bankCode = array_key_exists('bank_code', $input) ? trim($input['bank_code']) : $m['bank_code'];
    $idCard = array_key_exists('id_card', $input) ? trim($input['id_card']) : $m['id_card'];
    $starF = array_key_exists('star_finance', $input) ? max(0, min(5, (int)$input['star_finance'])) : (int)$m['star_finance'];
    $starS = array_key_exists('star_skill', $input) ? max(0, min(5, (int)$input['star_skill'])) : (int)$m['star_skill'];
    $starR = array_key_exists('star_reliable', $input) ? max(0, min(5, (int)$input['star_reliable'])) : (int)$m['star_reliable'];
    if ($name === '') { json_out(1, '请输入姓名'); }
    if ($phone !== '' && !preg_match('/^\d{11}$/', $phone)) { json_out(1, '手机号需为 11 位'); }

    $newB = array_key_exists('bank_card_photo', $input) ? clean_image_path($input['bank_card_photo']) : (string)$m['bank_card_photo'];
    $newF = array_key_exists('id_card_front', $input) ? clean_image_path($input['id_card_front']) : (string)$m['id_card_front'];
    $newBk = array_key_exists('id_card_back', $input) ? clean_image_path($input['id_card_back']) : (string)$m['id_card_back'];

    $stmt = $pdo->prepare('UPDATE members SET name = :n, phone = :p, job_type = :j, id_card = :idc, bank_card = :bc, bank_name = :bn, bank_code = :bcode,
                                bank_card_photo = :bphoto, id_card_front = :front, id_card_back = :back,
                                star_finance = :sf, star_skill = :ss, star_reliable = :sr
                           WHERE id = :id AND user_id = :uid');
    $stmt->execute(array(
        ':n' => mb_substr($name, 0, 20), ':p' => $phone, ':j' => mb_substr($job, 0, 20), ':idc' => mb_substr($idCard, 0, 18),
        ':bc' => mb_substr($bankCard, 0, 30), ':bn' => mb_substr($bankName, 0, 100), ':bcode' => mb_substr($bankCode, 0, 30),
        ':bphoto' => $newB,
        ':front' => $newF,
        ':back' => $newBk,
        ':sf' => $starF, ':ss' => $starS, ':sr' => $starR,
        ':id' => $id, ':uid' => $uid,
    ));
    // 替换掉的照片删除旧文件，避免上传目录堆积
    if ($newB !== (string)$m['bank_card_photo']) { delete_upload_file($m['bank_card_photo']); }
    if ($newF !== (string)$m['id_card_front']) { delete_upload_file($m['id_card_front']); }
    if ($newBk !== (string)$m['id_card_back']) { delete_upload_file($m['id_card_back']); }
    json_out(0, '已保存');
}

/* 成员资料照片上传（银行卡 / 身份证），再次上传会删除旧文件并立即更新成员记录 */
if ($action === 'upload_photo') {
    $key = member_photo_field(isset($_POST['key']) ? $_POST['key'] : '');
    $pid = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $prev = isset($_POST['prev']) ? str_replace('\\', '/', trim($_POST['prev'])) : '';

    $path = save_upload('photo', 'members');
    if (!$path) { json_out(1, '图片上传失败（支持 jpg/png，5MB 内）'); }

    if ($prev !== '' && $prev !== $path) { delete_upload_file($prev); }

    if ($pid > 0 && $key !== '') {
        $stmt = $pdo->prepare('SELECT ' . $key . ' AS old_path FROM members WHERE id = :id AND user_id = :uid AND status IN (1, 2) LIMIT 1');
        $stmt->execute(array(':id' => $pid, ':uid' => $uid));
        $row = $stmt->fetch();
        if ($row) {
            if ((string)$row['old_path'] !== '' && (string)$row['old_path'] !== $path) {
                delete_upload_file($row['old_path']);
            }
            $stmt = $pdo->prepare('UPDATE members SET ' . $key . ' = :p WHERE id = :id AND user_id = :uid');
            $stmt->execute(array(':p' => $path, ':id' => $pid, ':uid' => $uid));
        }
    }
    json_out(0, 'ok', array('path' => $path));
}

if ($action === 'delete') {
    $stmt = $pdo->prepare('SELECT is_default FROM members WHERE id = :id AND user_id = :uid LIMIT 1');
    $stmt->execute(array(':id' => $id, ':uid' => $uid));
    $row = $stmt->fetch();
    if (!$row) { json_out(1, '成员不存在'); }
    if ((int)$row['is_default'] === 1) { json_out(1, '默认成员不能删除'); }
    $stmt = $pdo->prepare('UPDATE members SET status = 0 WHERE id = :id AND user_id = :uid');
    $stmt->execute(array(':id' => $id, ':uid' => $uid));
    json_out(0, '已删除');
}

/* 归档：成员不再属于该项目，但保留历史记工与付款（status=2） */
if ($action === 'archive') {
    $stmt = $pdo->prepare('SELECT id, is_default FROM members WHERE id = :id AND user_id = :uid AND status = 1 LIMIT 1');
    $stmt->execute(array(':id' => $id, ':uid' => $uid));
    $row = $stmt->fetch();
    if (!$row) { json_out(1, '成员不存在'); }
    if ((int)$row['is_default'] === 1) { json_out(1, '本人不能归档'); }
    $stmt = $pdo->prepare('UPDATE members SET status = 2 WHERE id = :id AND user_id = :uid');
    $stmt->execute(array(':id' => $id, ':uid' => $uid));
    json_out(0, '已归档');
}

/* 同一自然人的识别键：优先身份证号，其次手机号，都没有才按记录区分 */
function member_person_key($m)
{
    $idCard = trim((string)(isset($m['id_card']) ? $m['id_card'] : ''));
    if ($idCard !== '') { return 'i:' . $idCard; }
    $phone = trim((string)(isset($m['phone']) ? $m['phone'] : ''));
    if ($phone !== '') { return 'p:' . $phone; }
    return 'm:' . (int)$m['id'];
}

/* 批量归档：勾选的成员一次性移出项目名单，历史记工与付款保留 */
if ($action === 'archive_batch') {
    $ids = isset($input['ids']) && is_array($input['ids']) ? $input['ids'] : array();
    $clean = array();
    foreach ($ids as $v) {
        $n = (int)$v;
        if ($n > 0) { $clean[] = $n; }
    }
    if (!$clean) { json_out(1, '请先选择要归档的成员'); }
    $in = implode(',', $clean);
    $stmt = $pdo->prepare('SELECT id FROM members WHERE user_id = :uid AND status = 1 AND is_default = 0 AND id IN (' . $in . ')');
    $stmt->execute(array(':uid' => $uid));
    $rows = $stmt->fetchAll();
    if (!$rows) { json_out(1, '没有可归档的成员'); }
    $stmt = $pdo->prepare('UPDATE members SET status = 2 WHERE user_id = :uid AND status = 1 AND is_default = 0 AND id IN (' . $in . ')');
    $stmt->execute(array(':uid' => $uid));
    json_out(0, '已归档 ' . count($rows) . ' 位成员');
}

/* 归档人员：按「人」聚合，且只有这个人当前不在任何项目时才出现在归档里 */
if ($action === 'archived_list') {
    $active = array();
    $stmt = $pdo->prepare('SELECT id, phone, id_card FROM members WHERE user_id = :uid AND status = 1');
    $stmt->execute(array(':uid' => $uid));
    foreach ($stmt->fetchAll() as $r) { $active[member_person_key($r)] = true; }

    $stmt = $pdo->prepare('SELECT id, name, phone, id_card, job_type, avatar FROM members
                           WHERE user_id = :uid AND status = 2 ORDER BY id DESC');
    $stmt->execute(array(':uid' => $uid));
    $groups = array();
    foreach ($stmt->fetchAll() as $m) {
        $key = member_person_key($m);
        if (isset($active[$key]) || isset($groups[$key])) { continue; }
        $groups[$key] = array(
            'key' => $key, 'id' => (int)$m['id'], 'name' => (string)$m['name'],
            'phone' => trim((string)$m['phone']), 'jobType' => (string)$m['job_type'],
            'age' => id_card_age($m['id_card']), 'avatar' => (string)$m['avatar'],
        );
    }
    json_out(0, 'ok', array_values($groups));
}

/* 从归档加入项目：把这个人的记录整体挪到目标项目并恢复在册（不复制）。
   同一人多出来的归档记录合并作废（status=3），历史记工/付款仍能正常显示 */
if ($action === 'restore') {
    $targetPid = isset($input['project_id']) ? (int)$input['project_id'] : 0;
    $key = isset($input['key']) ? trim((string)$input['key']) : '';
    $rows = array();
    if ($key !== '' && strpos($key, 'p:') === 0) {
        $stmt = $pdo->prepare('SELECT * FROM members WHERE user_id = :uid AND status = 2 AND phone = :v ORDER BY id DESC');
        $stmt->execute(array(':uid' => $uid, ':v' => substr($key, 2)));
        $rows = $stmt->fetchAll();
    } elseif ($key !== '' && strpos($key, 'i:') === 0) {
        $stmt = $pdo->prepare('SELECT * FROM members WHERE user_id = :uid AND status = 2 AND id_card = :v ORDER BY id DESC');
        $stmt->execute(array(':uid' => $uid, ':v' => substr($key, 2)));
        $rows = $stmt->fetchAll();
    } elseif ($key !== '' && strpos($key, 'm:') === 0) {
        $stmt = $pdo->prepare('SELECT * FROM members WHERE user_id = :uid AND status = 2 AND id = :v');
        $stmt->execute(array(':uid' => $uid, ':v' => (int)substr($key, 2)));
        $rows = $stmt->fetchAll();
    } else {
        $stmt = $pdo->prepare('SELECT * FROM members WHERE id = :id AND user_id = :uid AND status = 2 LIMIT 1');
        $stmt->execute(array(':id' => $id, ':uid' => $uid));
        $rows = $stmt->fetchAll();
    }
    if (!$rows) { json_out(1, '归档成员不存在'); }

    $ownerUid = $uid;
    if ($targetPid > 0) {
        $ctx = project_ctx($uid, $targetPid);
        if (!$ctx) { json_out(1, '无权访问该项目'); }
        $ownerUid = (int)$ctx['owner_uid'];
    }

    // 优先用「原本就属于目标项目」的那条记录，其余同人记录随后合并
    $pick = $rows[0];
    foreach ($rows as $r) {
        if ((int)$r['project_id'] === $targetPid) { $pick = $r; break; }
    }
    $pickId = (int)$pick['id'];

    $phone = trim((string)$pick['phone']);
    $idCard = trim((string)$pick['id_card']);
    if ($phone !== '') {
        $dup = $pdo->prepare('SELECT id FROM members WHERE user_id = :u AND phone = :p AND project_id = :pid AND status = 1 AND id <> :rowid LIMIT 1');
        $dup->execute(array(':u' => $ownerUid, ':p' => $phone, ':pid' => $targetPid, ':rowid' => $pickId));
        if ($dup->fetch()) { json_out(1, '该项目已有同手机号的成员'); }
    } elseif ($idCard !== '') {
        $dup = $pdo->prepare('SELECT id FROM members WHERE user_id = :u AND id_card = :c AND project_id = :pid AND status = 1 AND id <> :rowid LIMIT 1');
        $dup->execute(array(':u' => $ownerUid, ':c' => $idCard, ':pid' => $targetPid, ':rowid' => $pickId));
        if ($dup->fetch()) { json_out(1, '该项目已有同身份证号的成员'); }
    }

    $stmt = $pdo->prepare('UPDATE members SET status = 1, project_id = :pid, user_id = :u WHERE id = :rowid');
    $stmt->execute(array(':pid' => $targetPid, ':u' => $ownerUid, ':rowid' => $pickId));

    foreach ($rows as $r) {
        if ((int)$r['id'] === $pickId) { continue; }
        $stmt = $pdo->prepare('UPDATE members SET status = 3 WHERE id = :rowid');
        $stmt->execute(array(':rowid' => (int)$r['id']));
    }

    json_out(0, '已加入该项目', array('id' => $pickId, 'copied' => false));
}

/* 彻底删除归档人员：从数据库删除记录并清理照片文件，不可恢复 */
if ($action === 'purge') {
    $keys = isset($input['keys']) && is_array($input['keys']) ? $input['keys'] : array();
    if (!$keys) { json_out(1, '请先选择要删除的人员'); }
    $wanted = array();
    foreach ($keys as $k) { $wanted[(string)$k] = true; }

    $stmt = $pdo->prepare('SELECT id, phone, id_card FROM members WHERE user_id = :uid AND status = 2');
    $stmt->execute(array(':uid' => $uid));
    $ids = array();
    foreach ($stmt->fetchAll() as $r) {
        if (isset($wanted[member_person_key($r)])) { $ids[] = (int)$r['id']; }
    }
    if (!$ids) { json_out(1, '没有可删除的归档人员'); }

    $in = implode(',', $ids);
    $stmt = $pdo->prepare('SELECT avatar, id_card_front, id_card_back, bank_card_photo FROM members
                           WHERE user_id = :uid AND id IN (' . $in . ')');
    $stmt->execute(array(':uid' => $uid));
    foreach ($stmt->fetchAll() as $r) {
        foreach (array('avatar', 'id_card_front', 'id_card_back', 'bank_card_photo') as $f) {
            if ((string)$r[$f] !== '') { delete_upload_file($r[$f]); }
        }
    }

    $stmt = $pdo->prepare('DELETE FROM members WHERE user_id = :uid AND status = 2 AND id IN (' . $in . ')');
    $stmt->execute(array(':uid' => $uid));
    json_out(0, '已彻底删除 ' . count($ids) . ' 位归档人员');
}

if ($action === 'upload_avatar') {
    if ($id <= 0) { json_out(1, '参数错误'); }
    $stmt = $pdo->prepare('SELECT id, avatar FROM members WHERE id = :id AND user_id = :uid AND status IN (1, 2) LIMIT 1');
    $stmt->execute(array(':id' => $id, ':uid' => $uid));
    $row = $stmt->fetch();
    if (!$row) { json_out(1, '成员不存在'); }
    $path = save_upload('avatar', 'avatars');
    if (!$path) { json_out(1, '头像上传失败'); }
    $stmt = $pdo->prepare('UPDATE members SET avatar = :a WHERE id = :id AND user_id = :uid');
    $stmt->execute(array(':a' => $path, ':id' => $id, ':uid' => $uid));
    if ((string)$row['avatar'] !== '' && (string)$row['avatar'] !== $path) {
        delete_upload_file($row['avatar']);
    }
    json_out(0, 'ok', array('avatar' => $path));
}

/* 生成项目专属填写链接（同一项目复用同一链接） */
if ($action === 'invite_create') {
    $projectId = isset($input['project_id']) ? (int)$input['project_id'] : 0;
    $stmt = $pdo->prepare('SELECT id, name FROM projects WHERE id = :id AND user_id = :uid LIMIT 1');
    $stmt->execute(array(':id' => $projectId, ':uid' => $uid));
    $project = $stmt->fetch();
    if (!$project) { json_out(1, '请选择自己的项目'); }

    $stmt = $pdo->prepare("SELECT code FROM member_invites WHERE user_id = :uid AND project_id = :pid AND status = 'active' LIMIT 1");
    $stmt->execute(array(':uid' => $uid, ':pid' => $projectId));
    $code = $stmt->fetchColumn();
    if (!$code) {
        $code = '';
        for ($i = 0; $i < 5; $i++) {
            $try = strtoupper(substr(md5(uniqid('minvite', true)), 0, 10));
            $stmt = $pdo->prepare('SELECT id FROM member_invites WHERE code = :c LIMIT 1');
            $stmt->execute(array(':c' => $try));
            if (!$stmt->fetch()) { $code = $try; break; }
        }
        if ($code === '') { json_out(1, '生成失败，请重试'); }
        $stmt = $pdo->prepare('INSERT INTO member_invites (user_id, project_id, code) VALUES (:uid, :pid, :c)');
        $stmt->execute(array(':uid' => $uid, ':pid' => $projectId, ':c' => $code));
    }
    json_out(0, 'ok', array(
        'code' => $code,
        'project_name' => $project['name'],
        'url' => 'member_join.php?code=' . $code,
    ));
}

/* 报名待确认列表 */
if ($action === 'applications') {
    $status = isset($_GET['status']) ? (int)$_GET['status'] : 0;
    $stmt = $pdo->prepare('SELECT a.*, p.name AS project_name
                           FROM member_applications a
                           LEFT JOIN projects p ON p.id = a.project_id
                           WHERE a.user_id = :uid AND a.status = :st
                           ORDER BY a.id DESC LIMIT 100');
    $stmt->execute(array(':uid' => $uid, ':st' => $status));
    json_out(0, 'ok', array_map(function ($r) {
        return array(
            'id' => (int)$r['id'], 'name' => $r['name'], 'phone' => $r['phone'],
            'job_type' => $r['job_type'], 'project_name' => (string)$r['project_name'],
            'age' => id_card_age($r['id_card']),
            'id_card' => $r['id_card'], 'bank_card' => $r['bank_card'],
            'bank_name' => $r['bank_name'], 'bank_code' => $r['bank_code'],
            'bank_card_photo' => (string)$r['bank_card_photo'],
            'id_card_front' => (string)$r['id_card_front'],
            'id_card_back' => (string)$r['id_card_back'],
            'created_at' => $r['created_at'],
        );
    }, $stmt->fetchAll()));
}

/* 确认报名：写入正式成员 */
if ($action === 'approve') {
    $stmt = $pdo->prepare('SELECT * FROM member_applications WHERE id = :id AND user_id = :uid AND status = 0 LIMIT 1');
    $stmt->execute(array(':id' => $id, ':uid' => $uid));
    $app = $stmt->fetch();
    if (!$app) { json_out(1, '报名记录不存在或已处理'); }

    $memberId = 0;
    if ($app['phone'] !== '') {
        $stmt = $pdo->prepare('SELECT id FROM members WHERE user_id = :uid AND phone = :p AND status = 1 LIMIT 1');
        $stmt->execute(array(':uid' => $uid, ':p' => $app['phone']));
        $memberId = (int)$stmt->fetchColumn();
    }
    if ($memberId <= 0) {
        // 报成员来自项目专属链接，确认后归属到报名时所选项目
        $appProjectId = (int)$app['project_id'];
        $stmt = $pdo->prepare('INSERT INTO members (project_id, user_id, name, phone, job_type, id_card, bank_card, bank_name, bank_code, bank_card_photo, id_card_front, id_card_back, is_default, status)
                               VALUES (:pid, :uid, :n, :p, :j, :idc, :bc, :bn, :bcode, :bphoto, :front, :back, 0, 1)');
        $stmt->execute(array(
            ':pid' => $appProjectId, ':uid' => $uid, ':n' => $app['name'], ':p' => $app['phone'], ':j' => $app['job_type'],
            ':idc' => $app['id_card'], ':bc' => $app['bank_card'], ':bn' => $app['bank_name'], ':bcode' => $app['bank_code'],
            ':bphoto' => $app['bank_card_photo'], ':front' => $app['id_card_front'], ':back' => $app['id_card_back'],
        ));
        $memberId = (int)$pdo->lastInsertId();
    }
    $stmt = $pdo->prepare('UPDATE member_applications SET status = 1, member_id = :mid, confirmed_at = NOW() WHERE id = :id');
    $stmt->execute(array(':mid' => $memberId, ':id' => $id));
    json_out(0, '已确认为正式成员');
}

/* 驳回报名 */
if ($action === 'reject') {
    $stmt = $pdo->prepare('UPDATE member_applications SET status = 2, confirmed_at = NOW() WHERE id = :id AND user_id = :uid AND status = 0');
    $stmt->execute(array(':id' => $id, ':uid' => $uid));
    if ($stmt->rowCount() <= 0) { json_out(1, '报名记录不存在或已处理'); }
    json_out(0, '已驳回');
}

json_out(1, '未知操作');
