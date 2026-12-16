<?php
declare(strict_types=1);
require_once __DIR__.'/define.php';

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            config('DB_HOST', '127.0.0.1'),
            (int) config('DB_PORT', '3306'),
            config('DB_NAME', 'hrm_saas')
        );
        $pdo = new PDO($dsn, config('DB_USER', ''), config('DB_PASS', ''), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET time_zone = '+07:00'");
    }
    return $pdo;
}

function one(string $sql, array $params = []): ?array
{
    $query = db()->prepare($sql);
    $query->execute($params);
    $row = $query->fetch();
    return $row === false ? null : $row;
}

function many(string $sql, array $params = []): array
{
    $query = db()->prepare($sql);
    $query->execute($params);
    return $query->fetchAll();
}

function company_id(): int
{
    $companyId = (int) ($_SESSION['user']['company_id'] ?? $_SESSION['employee']['company_id'] ?? 0);
    if ($companyId < 1) {
        throw new LogicException('Phiên đăng nhập không thuộc công ty nào.');
    }
    return $companyId;
}

function require_hr(): void
{
    if (!isset($_SESSION['user'])) {
        http_response_code(403);
        exit('Bạn không có quyền truy cập khu vực nhân sự.');
    }

    $companyId = (int) ($_SESSION['user']['company_id'] ?? 0);
    if ($companyId < 1) {
        http_response_code(403);
        exit('Tài khoản nhân sự chưa được liên kết với công ty.');
    }
}

function checkCsrf(): void
{
    $submitted = postValue('csrf');
    if (!isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $submitted)) {
        http_response_code(403);
        exit('Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang.');
    }
}

function redirect(string $location): never
{
    header('Location: '.$location, true, 303);
    exit;
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return null;
    }

    $value = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return is_string($value) ? $value : null;
}

function record_employee_status(
    PDO $pdo,
    int $companyId,
    int $employeeId,
    ?string $previousStatus,
    string $newStatus,
    string $effectiveDate,
    ?string $note = null
): void {
    $statement = $pdo->prepare(
        'INSERT INTO employee_status_history
         (company_id, employee_id, previous_status, new_status, effective_date, note)
         VALUES (:company_id, :employee_id, :previous_status, :new_status, :effective_date, :note)'
    );
    $statement->execute([
        'company_id' => $companyId,
        'employee_id' => $employeeId,
        'previous_status' => $previousStatus,
        'new_status' => $newStatus,
        'effective_date' => $effectiveDate,
        'note' => $note,
    ]);
}
