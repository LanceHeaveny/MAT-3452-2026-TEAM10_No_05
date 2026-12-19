<?php if ($error !== ''): ?>
    <p class="error" role="alert"><?= e($error) ?></p>
<?php elseif (!empty($success)): ?>
    <p class="notice" role="status"><?= e($success) ?></p>
    <a class="button button-primary" href="<?= e(url('login')) ?>">Đến đăng nhập</a>
<?php else: ?>
    <p>Xin chào <?= e($employee['first_name'].' '.$employee['last_name']) ?> (<?= e($employee['work_email']) ?>). Hãy tạo mật khẩu cho tài khoản.</p>
    <form method="post" action="">
        <?= csrfField() ?>
        <label>Mật khẩu mới<input type="password" name="password" minlength="12" maxlength="4096" required autocomplete="new-password"></label>
        <label>Nhập lại mật khẩu<input type="password" name="password_confirm" minlength="12" maxlength="4096" required autocomplete="new-password"></label>
        <button class="primary">Lưu mật khẩu</button>
    </form>
<?php endif; ?>
