<?php $pageTitle = 'Hồ sơ cá nhân'; ?>
<section class="card form-card">
    <div class="card-heading"><div><h2>Thông tin HR</h2><p class="muted"><?= e($profile['email']) ?></p></div></div>
    <?php if ($success): ?><div class="notice notice-success"><?= e($success) ?></div><?php endif; ?>
    <?php if ($errors): ?><div class="notice notice-error"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" action="?page=hr/profile" enctype="multipart/form-data">
        <?= csrfField() ?>
        <div class="avatar-upload">
            <img class="avatar-preview" src="<?= e(avatarUrl($profile['avatar'] ?? null)) ?>" alt="Ảnh đại diện hiện tại">
            <label>Đổi ảnh đại diện<input type="file" name="avatar" accept="image/jpeg,image/png"></label>
        </div>
        <p class="form-hint muted">Ảnh JPG hoặc PNG, tối đa 2 MB.</p>
        <label>Họ tên<input name="name" maxlength="120" required value="<?= e($profile['name']) ?>"></label>
        <label>Email<input type="email" value="<?= e($profile['email']) ?>" disabled></label>
        <label>Số điện thoại<input type="tel" name="phone" maxlength="25" value="<?= e($profile['phone'] ?? '') ?>"></label>
        <div class="form-actions"><button class="button button-primary" type="submit">Lưu thay đổi</button></div>
    </form>
</section>
