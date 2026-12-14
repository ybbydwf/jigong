<?php
require_once __DIR__ . '/../../inc/db.php';
$pdo = db();
$code = '223181EF6A';
$stmt = $pdo->prepare('SELECT id, project_id FROM member_invites WHERE code = :c LIMIT 1');
$stmt->execute(array(':c' => $code));
$invite = $stmt->fetch();
if (!$invite) { echo "invite not found\n"; exit(1); }
$stmt = $pdo->prepare('SELECT COUNT(*) AS cnt, SUM(status = 0) AS pending, SUM(status = 1) AS approved, SUM(status = 2) AS rejected FROM member_applications WHERE invite_id = :iid');
$stmt->execute(array(':iid' => $invite['id']));
$row = $stmt->fetch();
echo "invite_id={$invite['id']} project_id={$invite['project_id']}\n";
echo "total={$row['cnt']} pending={$row['pending']} approved={$row['approved']} rejected={$row['rejected']}\n";
$stmt = $pdo->prepare('SELECT job_type, COUNT(*) AS cnt FROM member_applications WHERE invite_id = :iid GROUP BY job_type ORDER BY job_type');
$stmt->execute(array(':iid' => $invite['id']));
foreach ($stmt->fetchAll() as $r) { echo "job_type={$r['job_type']} cnt={$r['cnt']}\n"; }
