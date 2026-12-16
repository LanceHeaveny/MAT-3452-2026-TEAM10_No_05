<?php
$title = 'Kích hoạt tài khoản HR';
$error = '';
$token = is_string($_GET['token'] ?? null) ? $_GET['token'] : '';
if (!preg_match('/^[a-f0-9]{64}$/D', $token)) {
    $error = 'Liên kết kích hoạt không hợp lệ.';
} else {
    $statement = db()->prepare(
        'UPDATE users SET status=1, activation_token_hash=NULL, activation_expires_at=NULL
         WHERE activation_token_hash=? AND activation_expires_at>=NOW() AND status=0'
    );
    $statement->execute([hash('sha256', $token)]);
    if ($statement->rowCount() === 1) {
        $success = 'Tài khoản đã được kích hoạt. Bạn có thể đăng nhập.';
    } else {
        $error = 'Liên kết đã hết hạn hoặc đã được sử dụng.';
    }
}
require ROOT.'/app/views/layouts/guest_header.php';
require ROOT.'/app/views/auth/activate.php';
require ROOT.'/app/views/layouts/footer.php';
