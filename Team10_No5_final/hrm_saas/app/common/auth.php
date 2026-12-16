<?php
declare(strict_types=1);
require_once __DIR__.'/db.php';

function startSession(): void
{
    ini_set('session.use_strict_mode','1');
    ini_set('session.use_only_cookies','1');
    session_name('HRMSESSID');
    session_set_cookie_params([
        'httponly'=>true, 'samesite'=>'Lax', 'path'=>rtrim((string)parse_url(config('APP_URL'),PHP_URL_PATH),'/').'/',
        'secure'=>str_starts_with(config('APP_URL'), 'https://') || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    ]);
    session_start();
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function clearLogin(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function account(string $role, int $id): ?array
{
    $sql = match ($role) {
        'admin'=>'SELECT id,name,email,avatar FROM admins WHERE id=? AND status=1',
        'user'=>'SELECT u.id,u.name,u.email,u.avatar,u.company_id,c.name company_name,c.code company_code
                 FROM users u JOIN companies c ON c.id=u.company_id WHERE u.id=? AND u.status=1',
        'employee'=>'SELECT e.id,e.id employee_id,
                     COALESCE(e.name,CONCAT(e.first_name," ",e.last_name)) name,
                     COALESCE(e.email,e.work_email) email,e.avatar,e.company_id,
                     c.name company_name,c.code company_code
                     FROM employees e JOIN companies c ON c.id=e.company_id
                     JOIN users u ON u.company_id=e.company_id
                     WHERE e.id=? AND u.status=1
                       AND e.status=1 AND e.employment_status <> "resigned"'
    };
    return one($sql, [$id]);
}

function currentAccount(): ?array
{
    $active = array_intersect_key($_SESSION, ROLES);
    if (!$active) return null;
    if (count($active) === 1) {
        $role = array_key_first($active);
        $old = $active[$role];
        $fresh = account($role, (int)$old['id']);
        if ($fresh && ($fresh['company_id'] ?? null) === ($old['company_id'] ?? null)) {
            return $_SESSION[$role] = ['role'=>$role] + $fresh;
        }
    }
    clearLogin();
    return null;
}

function signIn(string $email, string $password, string $company): ?array
{
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email)>190 ||
        strlen($company)>32 || $password === '' || strlen($password)>4096) return null;

    if ($company !== '') {
        $role = 'employee';
        $row = one('SELECT e.id,e.password_hash FROM employees e JOIN companies c ON c.id=e.company_id
                    JOIN users u ON u.company_id=e.company_id
                    WHERE c.code=? AND COALESCE(e.email,e.work_email)=?
                      AND u.status=1 AND e.status=1 AND e.employment_status <> "resigned"',
                    [$company,$email]);
    } else {
        $role = 'user';
        $row = one('SELECT id,password_hash FROM users WHERE email=?', [$email]);
        if (!$row) {
            $role = 'admin';
            $row = one('SELECT id,password_hash FROM admins WHERE email=?', [$email]);
        }
    }
    if (!$row || !$row['password_hash'] || !password_verify($password,$row['password_hash'])) return null;
    $me = account($role, (int)$row['id']);
    if (!$me) return null;
    clearLogin();
    return $_SESSION[$role] = ['role'=>$role] + $me;
}

function companyId(): int
{
    return (int)($_SESSION['user']['company_id'] ?? $_SESSION['employee']['company_id']
        ?? throw new LogicException('Cần tài khoản thuộc công ty.'));
}

function employeeId(): int
{
    return (int)($_SESSION['employee']['employee_id'] ?? throw new LogicException('Cần tài khoản nhân viên.'));
}

function homeAction(string $role): string
{
    return match ($role) {
        'user'=>'hr/home','admin'=>'admin/home','employee'=>'employee/home'
    };
}
