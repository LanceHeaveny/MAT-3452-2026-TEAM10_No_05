<p>Kiểm tra lại thông tin trước khi tạo tài khoản. Liên kết xác minh sẽ được gửi qua email.</p>
<?php if ($errors): ?><div class="error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<dl>
    <dt>Công ty</dt><dd><?= e($registration['company_name'] ?? '') ?> (<?= e($registration['company_code'] ?? '') ?>)</dd>
    <dt>Người quản lý HR</dt><dd><?= e($registration['name'] ?? '') ?></dd>
    <dt>Email</dt><dd><?= e($registration['email'] ?? '') ?></dd>
</dl>
<form method="post" action="<?= e(url('register')) ?>">
    <?= csrfField() ?>
    <input type="hidden" name="step" value="confirm">
    <input type="hidden" name="nonce" value="<?= e($registration['nonce'] ?? '') ?>">
    <button class="primary">Tạo tài khoản</button>
</form>
<a href="<?= e(url('register')) ?>">Nhập lại thông tin</a>
