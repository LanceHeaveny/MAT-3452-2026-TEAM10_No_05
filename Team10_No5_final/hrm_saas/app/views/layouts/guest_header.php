<?php require __DIR__.'/head.php'; ?>
<main class="guest">
<section class="brand">
<a href="index.php" class="logo"><b>H</b> HRM</a>
<div><span class="eyebrow">CỔNG NHÂN SỰ</span><h1>Gắn kết<br>đội ngũ.</h1><p>Không gian làm việc chung cho nhân viên, nhân sự và quản trị viên.</p></div>
<small>HRM &nbsp; / &nbsp; Team 10</small>
</section>
<section class="panel"><div class="form">
<h2><?= e($title) ?></h2>
<?php if (!empty($_SESSION['notice'])): ?>
<p class="notice" role="status"><?= e($_SESSION['notice']) ?></p>
<?php unset($_SESSION['notice']); endif; ?>
<?php if (!empty($error)): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
