<?php
$title = 'Trang chủ';
$cards = [
    'Công ty'=>one("SELECT COUNT(*) AS total FROM companies",[])['total'],
    'HR chờ kích hoạt'=>one("SELECT COUNT(*) AS total FROM users WHERE status=0",[])['total'],
    'Yêu cầu cấp lại mật khẩu'=>one("SELECT COUNT(*) AS total FROM users WHERE reset_requested=1",[])['total'],
];
require ROOT.'/app/views/layouts/header.php';
require ROOT.'/app/views/admin/home.php';
require ROOT.'/app/views/layouts/footer.php';
