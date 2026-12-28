<?php require ROOT.'/app/views/layouts/welcome.php'; ?>
<section class="cards">
<?php foreach ($cards as $label=>$value): ?>
<article><p><?= e($label) ?></p><strong><?= e($value) ?></strong></article>
<?php endforeach; ?>
</section>
<section class="row-actions">
<a class="button button-primary" href="<?= e(url('employee/attendance')) ?>">Chấm công</a>
<a class="button button-light" href="<?= e(url('employee/leaves')) ?>">Quản lý nghỉ phép</a>
<a class="button button-light" href="<?= e(url('employee/profile')) ?>">Hồ sơ cá nhân</a>
</section>
