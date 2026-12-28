<?php if ($error === ''): ?>
    <p class="notice" role="status"><?= e($success) ?></p>
    <a class="button button-primary" href="<?= e(url('login')) ?>">Đăng nhập</a>
<?php endif; ?>
