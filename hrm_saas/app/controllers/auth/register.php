<?php
$title = 'Đăng ký công ty';
$errors = [];
$registration = $_SESSION['registration'] ?? [];
$step = (string) ($_GET['step'] ?? 'input');

if ($method === 'POST') {
    $step = postValue('step');
    if ($step === 'input') {
        unset($_SESSION['registration']);
        $registration = [
            'company_name' => trim(postValue('company_name')),
            'company_code' => strtoupper(trim(postValue('company_code'))),
            'name' => trim(postValue('name')),
            'email' => strtolower(trim(postValue('email'))),
        ];
        $password = postValue('password');
        if ($registration['company_name'] === '' || mb_strlen($registration['company_name']) > 180) {
            $errors[] = 'Tên công ty là bắt buộc và tối đa 180 ký tự.';
        }
        if (!preg_match('/^[A-Z0-9_-]{2,32}$/', $registration['company_code'])) {
            $errors[] = 'Mã công ty phải dài 2-32 ký tự, chỉ gồm chữ, số, gạch ngang hoặc gạch dưới.';
        }
        if ($registration['name'] === '' || mb_strlen($registration['name']) > 120) {
            $errors[] = 'Họ tên HR là bắt buộc và tối đa 120 ký tự.';
        }
        if (!filter_var($registration['email'], FILTER_VALIDATE_EMAIL) || strlen($registration['email']) > 190) {
            $errors[] = 'Email không hợp lệ.';
        }
        if (mb_strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
            $errors[] = 'Mật khẩu phải có ít nhất 12 ký tự và tối đa 72 byte.';
        }
        if (!$errors && (one('SELECT id FROM admins WHERE email=? LIMIT 1', [$registration['email']])
            || one('SELECT id FROM users WHERE email=? LIMIT 1', [$registration['email']]))) {
            $errors[] = 'Email đã được đăng ký. Vui lòng dùng email khác.';
        }
        if (!$errors) {
            $_SESSION['registration'] = $registration + [
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'nonce' => bin2hex(random_bytes(16)),
                'deadline' => time() + 1200,
            ];
            $registration = $_SESSION['registration'];
            $step = 'confirm';
        }
    } elseif ($step === 'confirm') {
        $nonce = $registration['nonce'] ?? null;
        $deadline = $registration['deadline'] ?? null;
        if (empty($registration['password_hash']) || !is_string($nonce)
            || !is_int($deadline) || $deadline <= time()
            || !hash_equals($nonce, postValue('nonce'))) {
            $errors[] = 'Phiên đăng ký đã hết hạn. Vui lòng nhập lại thông tin.';
            unset($_SESSION['registration']);
            $step = 'input';
        } else {
            $pdo = db();
            $token = bin2hex(random_bytes(32));
            try {
                $pdo->beginTransaction();
                $pdo->prepare('INSERT INTO companies(code,name) VALUES (?,?)')
                    ->execute([$registration['company_code'], $registration['company_name']]);
                $companyId = (int) $pdo->lastInsertId();
                $pdo->prepare(
                    'INSERT INTO users(company_id,name,email,password_hash,status,activation_token_hash,activation_expires_at)
                     VALUES (?,?,?,?,0,?,DATE_ADD(NOW(), INTERVAL 24 HOUR))'
                )->execute([
                    $companyId,
                    $registration['name'],
                    $registration['email'],
                    $registration['password_hash'],
                    hash('sha256', $token),
                ]);
                $pdo->commit();
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($exception->getCode() !== '23000') {
                    throw $exception;
                }
                $errors[] = 'Mã công ty hoặc email đã được đăng ký.';
                $step = 'input';
            }
            if (!$errors) {
                unset($_SESSION['registration']);
                sendActivation($registration['email'], $token);
                $step = 'done';
            }
        }
    } else {
        http_response_code(400);
        exit('Bước đăng ký không hợp lệ.');
    }
}

$view = match ($step) {
    'confirm' => 'register_confirm.php',
    'done' => 'register_done.php',
    default => 'register_input.php',
};
require ROOT.'/app/views/layouts/guest_header.php';
require ROOT.'/app/views/auth/'.$view;
require ROOT.'/app/views/layouts/footer.php';
