<?php
if ($action === 'logout') {
    clearLogin();
    go('login');
}
$email = trim(postValue('email'));
$company = trim(postValue('company_code'));
$error = '';
if ($method === 'POST') {
    $user = signIn($email,postValue('password'),$company);
    if ($user) go(homeAction($user['role']));
    $error = 'Không thể đăng nhập. Kiểm tra thông tin hoặc liên hệ quản trị viên.';
}
$title = 'Đăng nhập';
require ROOT.'/app/views/layouts/guest_header.php';
require ROOT.'/app/views/auth/login.php';
require ROOT.'/app/views/layouts/footer.php';
