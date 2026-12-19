<section class="welcome">
<span class="eyebrow"><?= e(ROLES[$me['role']]) ?></span>
<h1>Xin chào, <?= e($me['name']) ?></h1>
<p><?= e($me['company_name'] ?? 'Quản trị hệ thống') ?> · <?= e(date('d/m/Y')) ?></p>
</section>
