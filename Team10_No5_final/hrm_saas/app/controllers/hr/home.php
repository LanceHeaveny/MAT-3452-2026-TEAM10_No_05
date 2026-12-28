<?php
$title = 'Trang chủ';
$cards = [
    'Nhân viên đang làm việc'=>one("SELECT COUNT(*) AS total FROM employees WHERE company_id=? AND employment_status IN ('probation','active','on_leave')",[companyId()])['total'],
    'Phòng ban'=>one("SELECT COUNT(*) AS total FROM departments WHERE company_id=?",[companyId()])['total'],
    'Đơn nghỉ chờ duyệt'=>one("SELECT COUNT(*) AS total FROM leaves WHERE company_id=? AND status='pending'",[companyId()])['total'],
];
require ROOT.'/app/views/layouts/header.php';
require ROOT.'/app/views/hr/home.php';
require ROOT.'/app/views/layouts/footer.php';
