<?php require __DIR__.'/head.php'; ?>
<header><nav>
<a href="index.php" class="logo"><b>H</b> HRM</a>
<a class="tab" aria-current="page" href="<?= e(url(homeAction($me['role']))) ?>">Trang chủ</a>
<?php if ($me['role'] === 'user'): ?>
<a class="tab" href="<?= e(url('hr/company')) ?>">Công ty</a>
<a class="tab" href="<?= e(url('hr/departments')) ?>">Phòng ban</a>
<a class="tab" href="<?= e(url('hr/employees')) ?>">Nhân viên</a>
<a class="tab" href="<?= e(url('hr/attendances')) ?>">Chấm công</a>
<a class="tab" href="<?= e(url('hr/leaves')) ?>">Nghỉ phép</a>
<a class="tab" href="<?= e(url('hr/profile')) ?>">Hồ sơ</a>
<?php elseif ($me['role'] === 'employee'): ?>
<a class="tab" href="<?= e(url('employee/attendance')) ?>">Chấm công</a>
<a class="tab" href="<?= e(url('employee/leaves')) ?>">Nghỉ phép</a>
<a class="tab" href="<?= e(url('employee/profile')) ?>">Hồ sơ</a>
<?php elseif ($me['role'] === 'admin'): ?>
<a class="tab" href="<?= e(url('admin/users')) ?>">Tài khoản HR</a>
<?php endif; ?>
<details>
<summary><img src="<?= e(avatarUrl($me['avatar'])) ?>" alt=""> <?= e($me['name']) ?> ▾</summary>
<div class="menu">
<strong><?= e(ROLES[$me['role']]) ?></strong>
<button type="button" data-photo="<?= e(avatarUrl($me['avatar'])) ?>">Xem ảnh đại diện</button>
<form action="<?= e(url('logout')) ?>" method="post"><?= csrfField() ?><button>Đăng xuất</button></form>
</div>
</details>
</nav></header><main class="content">
