<p>Tạo không gian nhân sự cho công ty. Tài khoản HR cần xác minh email trước khi đăng nhập.</p>
<?php if ($errors): ?><div class="error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" action="<?= e(url('register')) ?>">
    <?= csrfField() ?>
    <input type="hidden" name="step" value="input">
    <label>Tên công ty<input name="company_name" maxlength="180" required value="<?= e($registration['company_name'] ?? '') ?>"></label>
    <label>Mã công ty<input name="company_code" maxlength="32" required value="<?= e($registration['company_code'] ?? '') ?>" autocomplete="organization"></label>
    <label>Họ tên HR<input name="name" maxlength="120" required value="<?= e($registration['name'] ?? '') ?>"></label>
    <label>Email<input type="email" name="email" maxlength="190" required value="<?= e($registration['email'] ?? '') ?>"></label>
    <label>Mật khẩu<input type="password" name="password" minlength="12" maxlength="4096" required autocomplete="new-password"></label>
    <button class="primary">Tiếp tục</button>
</form>
