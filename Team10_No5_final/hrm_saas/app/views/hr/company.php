<?php
$pageTitle = 'Thiết lập công ty';
$selectedDays = array_map('intval', explode(',', (string) $company['working_days']));
$weekdays = [1 => 'Thứ Hai', 2 => 'Thứ Ba', 3 => 'Thứ Tư', 4 => 'Thứ Năm', 5 => 'Thứ Sáu', 6 => 'Thứ Bảy', 7 => 'Chủ Nhật'];
?>
<section class="card form-card">
    <div class="card-heading"><div><h2><?= e($company['name']) ?></h2><p class="muted">Mã công ty: <?= e($company['code']) ?></p></div></div>
    <?php if ($success): ?><div class="notice notice-success"><?= e($success) ?></div><?php endif; ?>
    <?php if ($errors): ?><div class="notice notice-error"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" action="?page=hr/company">
        <?= csrfField() ?>
        <div class="form-grid">
            <label>Tên công ty<input name="name" maxlength="180" required value="<?= e($company['name']) ?>"></label>
            <label>Số điện thoại<input name="phone" maxlength="25" value="<?= e($company['phone'] ?? '') ?>"></label>
            <label class="full-width">Địa chỉ<input name="address" maxlength="255" value="<?= e($company['address'] ?? '') ?>"></label>
            <label>Giờ bắt đầu<input type="time" name="work_start" required value="<?= e(substr((string) $company['work_start'], 0, 5)) ?>"></label>
            <label>Giờ kết thúc<input type="time" name="work_end" required value="<?= e(substr((string) $company['work_end'], 0, 5)) ?>"></label>
            <label>Bắt đầu nghỉ trưa<input type="time" name="lunch_start" required value="<?= e(substr((string) $company['lunch_start'], 0, 5)) ?>"></label>
            <label>Kết thúc nghỉ trưa<input type="time" name="lunch_end" required value="<?= e(substr((string) $company['lunch_end'], 0, 5)) ?>"></label>
            <label>Cho phép đi muộn (phút)<input type="number" name="late_grace_minutes" min="0" max="180" required value="<?= e((string) $company['late_grace_minutes']) ?>"></label>
            <label>Nghỉ giữa ca (phút)<input type="number" name="break_minutes" min="0" max="480" required value="<?= e((string) $company['break_minutes']) ?>"></label>
            <label>Phép năm (ngày)<input type="number" name="annual_leave_days" min="0" max="365" step="0.5" required value="<?= e((string) $company['annual_leave_days']) ?>"></label>
            <fieldset class="full-width"><legend>Ngày làm việc</legend>
                <?php foreach ($weekdays as $number => $label): ?>
                    <label class="checkbox-label"><input type="checkbox" name="working_days[]" value="<?= $number ?>" <?= in_array($number, $selectedDays, true) ? 'checked' : '' ?>> <?= e($label) ?></label>
                <?php endforeach; ?>
            </fieldset>
        </div>
        <div class="form-actions"><button class="button button-primary" type="submit">Lưu thiết lập</button></div>
    </form>
</section>
