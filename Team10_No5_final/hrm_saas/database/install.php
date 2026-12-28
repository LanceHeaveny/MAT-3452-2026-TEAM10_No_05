<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__.'/../app/common/db.php';

$conn = db();
if ($conn->query('SHOW TABLES')->fetchColumn() !== false) {
    exit("Cần database trống. Hãy chọn DB khác trong .env.\n");
}
function statements(string $file): array
{
    $source = file_get_contents(__DIR__.'/'.$file);
    if ($source === false) throw new RuntimeException($file);
    $delimiter = ';';
    $buffer = '';
    $statements = [];

    foreach (preg_split('/\R/', $source) as $line) {
        if (preg_match('/^\s*DELIMITER\s+(\S+)\s*$/i', $line, $match)) {
            $delimiter = $match[1];
            continue;
        }

        $buffer .= $line."\n";
        while (($position = strpos($buffer, $delimiter)) !== false) {
            $statement = trim(substr($buffer, 0, $position));
            if ($statement !== '') $statements[] = $statement;
            $buffer = substr($buffer, $position + strlen($delimiter));
        }
    }

    $remainder = trim($buffer);
    if ($remainder !== '') $statements[] = $remainder;
    return $statements;
}
foreach (statements('schema.sql') as $sql) $conn->exec($sql);
function newPassword(string $label): string
{
    global $accounts;
    $password = bin2hex(random_bytes(10));
    $accounts[] = "$label  $password";
    return password_hash($password, PASSWORD_DEFAULT);
}
$accounts = [];
$conn->beginTransaction();
try {
    $conn->prepare('SET @admin_hash = ?')->execute([newPassword('Admin  admin@example.com')]);
    foreach (statements('seed.sql') as $sql) $conn->exec($sql);
    if (in_array('--demo', $argv, true)) {
        $conn->exec("INSERT INTO companies(code,name) VALUES ('DEMO','Công ty Mẫu')");
        $cid = $conn->lastInsertId();
        $conn->prepare("INSERT INTO users(company_id,name,email,password_hash,status)
            VALUES (?,'Hà Nguyễn','hr@example.com',?,1)")->execute([$cid,newPassword('HR     hr@example.com')]);
        $conn->prepare(
            "INSERT INTO employees
             (company_id,employee_code,code,first_name,last_name,name,work_email,email,job_title,
              hire_date,hired_at,password_hash,status,employment_status)
             VALUES (?,'NV01','NV01','Minh','Trần','Minh Trần','nv@example.com','nv@example.com',
              'Nhân viên mẫu',CURDATE(),CURDATE(),?,1,'active')"
        )->execute([$cid,newPassword('NV     nv@example.com (mã DEMO)')]);
    }
    $conn->commit();
    echo "Đã tạo dữ liệu. Lưu lại mật khẩu này cho máy cá nhân.\n", implode("\n", $accounts), "\n";
} catch (Throwable $e) {
    if ($conn->inTransaction()) $conn->rollBack();
    throw $e;
}
