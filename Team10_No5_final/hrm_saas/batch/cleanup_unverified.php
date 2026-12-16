<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__.'/../app/common/db.php';

$pdo = db();
$delete = $pdo->prepare(
    'DELETE c FROM companies c
     JOIN users u ON u.company_id=c.id
     WHERE u.status=0 AND u.created_at < DATE_SUB(NOW(), INTERVAL 24 HOUR)
       AND NOT EXISTS (SELECT 1 FROM employees e WHERE e.company_id=c.id)
       AND NOT EXISTS (SELECT 1 FROM departments d WHERE d.company_id=c.id)
       AND NOT EXISTS (SELECT 1 FROM leaves l WHERE l.company_id=c.id)
       AND NOT EXISTS (SELECT 1 FROM attendances a WHERE a.company_id=c.id)'
);
$delete->execute();
fwrite(STDOUT, 'Đã xóa '.$delete->rowCount()." công ty chưa xác minh quá 24 giờ.\n");
