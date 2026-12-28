<?php
$currentPage = $_GET['page'] ?? null;
if (!is_string($currentPage)) {
    $currentPage = $_GET['action'] ?? null;
}
if (!is_string($currentPage)) {
    $currentPage = homeAction($me['role']);
}
$navigation = match ($me['role']) {
    'user' => [
        ['action' => 'hr/home', 'label' => 'Trang chủ'],
        ['action' => 'hr/company', 'label' => 'Công ty'],
        ['action' => 'hr/departments', 'label' => 'Phòng ban'],
        ['action' => 'hr/employees', 'label' => 'Nhân viên'],
        ['action' => 'hr/attendances', 'label' => 'Chấm công'],
        ['action' => 'hr/leaves', 'label' => 'Nghỉ phép'],
        ['action' => 'hr/profile', 'label' => 'Hồ sơ'],
    ],
    'employee' => [
        ['action' => 'employee/home', 'label' => 'Trang chủ'],
        ['action' => 'employee/attendance', 'label' => 'Chấm công'],
        ['action' => 'employee/leaves', 'label' => 'Nghỉ phép'],
        ['action' => 'employee/profile', 'label' => 'Hồ sơ'],
    ],
    'admin' => [
        ['action' => 'admin/home', 'label' => 'Trang chủ'],
        ['action' => 'admin/users', 'label' => 'Tài khoản HR'],
    ],
    default => [],
};
$pageTitles = [
    'admin/home' => 'Trang chủ',
    'admin/users' => 'Quản lý tài khoản HR',
    'hr/home' => 'Trang chủ',
    'hr/profile' => 'Hồ sơ cá nhân',
    'hr/company' => 'Thiết lập công ty',
    'hr/departments' => 'Cơ cấu tổ chức',
    'hr/employees' => 'Danh sách nhân viên',
    'hr/attendances' => 'Bảng chấm công',
    'hr/leaves' => 'Duyệt nghỉ phép',
    'employee/home' => 'Trang chủ',
    'employee/profile' => 'Hồ sơ cá nhân',
    'employee/attendance' => 'Chấm công',
    'employee/leaves' => 'Nghỉ phép',
];
$pageTitle = $pageTitles[$currentPage] ?? 'HRM';
if ($currentPage === 'hr/employees') {
    $pageTitle = match ($_GET['action'] ?? '') {
        'add' => 'Thêm nhân viên',
        'edit' => 'Cập nhật nhân viên',
        'org' => 'Sơ đồ nhân sự',
        'profile' => 'Hồ sơ nhân viên',
        default => $pageTitle,
    };
}
$title = $title ?? $pageTitle;
require __DIR__.'/head.php';
?>
<div class="app-shell">
    <aside class="sidebar" id="menu" aria-label="Điều hướng chính">
        <div class="sidebar-head">
            <a href="index.php" class="logo"><b>H</b> HRM</a>
            <button class="sidebar-close" id="mclose" type="button" aria-label="Đóng menu" aria-controls="menu" aria-expanded="false">×</button>
        </div>
        <p class="sidebar-caption">Giai đoạn 1</p>
        <nav class="sidebar-nav" aria-label="Trang làm việc">
            <?php foreach ($navigation as $item): ?>
                <a class="tab" href="<?= e(url($item['action'])) ?>" <?= $currentPage === $item['action'] ? 'aria-current="page"' : '' ?>>
                    <?= e($item['label']) ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-foot">TEAM 10 · No05</div>
    </aside>
    <button class="sidebar-backdrop" id="menu-backdrop" type="button" aria-label="Đóng menu" hidden></button>
    <div class="app-main">
        <header class="topbar">
            <button class="menu-toggle" id="mopen" type="button" aria-label="Mở menu" aria-controls="menu" aria-expanded="false">☰</button>
            <div class="page-context">
                <p><?= e(ROLES[$me['role']] ?? 'HRM') ?></p>
                <h1><?= e($title) ?></h1>
            </div>
            <details class="account-menu">
                <summary>
                    <img src="<?= e(avatarUrl($me['avatar'])) ?>" alt="">
                    <span class="account-name"><?= e($me['name']) ?></span>
                    <span aria-hidden="true">⌄</span>
                </summary>
                <div class="menu">
                    <strong><?= e(ROLES[$me['role']]) ?></strong>
                    <button type="button" data-photo="<?= e(avatarUrl($me['avatar'])) ?>">Xem ảnh đại diện</button>
                    <form action="<?= e(url('logout')) ?>" method="post"><?= csrfField() ?><button>Đăng xuất</button></form>
                </div>
            </details>
        </header>
        <main class="content">
