<?php
$title = 'Thiết lập mật khẩu nhân viên';
$token = is_string($_GET['token'] ?? null) ? $_GET['token'] : '';
$error = '';
$employee = null;
$accountType = null;
if (!preg_match('/^[a-f0-9]{64}$/D', $token)) {
    $error = 'Liên kết thiết lập mật khẩu không hợp lệ.';
} else {
    $employee = one(
        'SELECT e.id,e.first_name,e.last_name,e.work_email,e.company_id
         FROM employees e JOIN companies c ON c.id=e.company_id
         WHERE e.password_token_hash=? AND e.password_expires_at>=NOW()
           AND e.status=1 AND e.employment_status<>"resigned"',
        [hash('sha256', $token)]
    );
    if ($employee) {
        $accountType = 'employee';
    } else {
        $employee = one(
            'SELECT id,name AS first_name,"" AS last_name,email AS work_email FROM users
             WHERE password_reset_token_hash=? AND password_reset_expires_at>=NOW() AND status=1',
            [hash('sha256', $token)]
        );
        if ($employee) {
            $accountType = 'user';
        }
    }
    if (!$employee) {
        $error = 'Liên kết đã hết hạn hoặc đã được sử dụng.';
    }
}

if ($method === 'POST' && $employee) {
    $password = postValue('password');
    $confirm = postValue('password_confirm');
    if (strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
        $error = 'Mật khẩu phải có ít nhất 12 ký tự và tối đa 72 byte.';
    } elseif (!hash_equals($password, $confirm)) {
        $error = 'Mật khẩu xác nhận không khớp.';
    } else {
        if ($accountType === 'employee') {
            $update = db()->prepare(
                'UPDATE employees SET password_hash=?,status=1,password_token_hash=NULL,password_expires_at=NULL
                 WHERE id=? AND password_token_hash=? AND password_expires_at>=NOW()
                   AND status=1 AND employment_status <> "resigned"'
            );
        } else {
            $update = db()->prepare(
                'UPDATE users SET password_hash=?,password_reset_token_hash=NULL,password_reset_expires_at=NULL,
                   reset_requested=0 WHERE id=? AND password_reset_token_hash=?
                   AND password_reset_expires_at>=NOW() AND status=1'
            );
        }
        $update->execute([password_hash($password, PASSWORD_DEFAULT), $employee['id'], hash('sha256', $token)]);
        if ($update->rowCount() !== 1) {
            $error = 'Liên kết không còn hiệu lực. Vui lòng liên hệ quản trị viên HR.';
        } else {
            $success = $accountType === 'employee'
                ? 'Mật khẩu đã được thiết lập. Đăng nhập bằng mã công ty và email công việc.'
                : 'Mật khẩu đã được cập nhật. Bạn có thể đăng nhập lại.';
            $employee = null;
        }
    }
}

require ROOT.'/app/views/layouts/guest_header.php';
require ROOT.'/app/views/auth/set_password.php';
require ROOT.'/app/views/layouts/footer.php';
