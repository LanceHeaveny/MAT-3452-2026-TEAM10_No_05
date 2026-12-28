<?php require ROOT.'/app/views/layouts/welcome.php'; ?>
<section class="cards">
<?php foreach ($cards as $label=>$value): ?>
<article><p><?= e($label) ?></p><strong><?= e($value) ?></strong></article>
<?php endforeach; ?>
</section>
