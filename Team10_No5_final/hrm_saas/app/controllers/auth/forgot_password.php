<?php
$error = '';
if ($method === 'POST') {
    $email = trim(postValue('email'));
    if (filter_var($email,FILTER_VALIDATE_EMAIL) && strlen($email)<=190) {
        db()->prepare('UPDATE users SET reset_requested=1 WHERE email=? AND status=1')->execute([$email]);
        $_SESSION['notice'] = 'Nếu email thuộc tài khoản HR đang hoạt động, yêu cầu đã được chuyển cho quản trị viên.';
        go('login');
    }
    $error = 'Vui lòng nhập email hợp lệ.';
}
$title = 'Quên mật khẩu HR';
require ROOT.'/app/views/layouts/guest_header.php';
require ROOT.'/app/views/auth/forgot_password.php';
require ROOT.'/app/views/layouts/footer.php';
