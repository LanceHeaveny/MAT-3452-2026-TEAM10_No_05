<?php
$pageTitle = 'Hồ sơ cá nhân';
$genderLabels = ['unspecified' => 'Không muốn nêu', 'female' => 'Nữ', 'male' => 'Nam', 'other' => 'Khác'];
$typeLabels = ['full_time' => 'Toàn thời gian', 'part_time' => 'Bán thời gian', 'contractor' => 'Hợp đồng', 'intern' => 'Thực tập'];
$statusLabels = ['probation' => 'Thử việc', 'active' => 'Đang làm việc', 'on_leave' => 'Tạm nghỉ'];
?>
<section class="card form-card">
    <div class="card-heading"><div><h2><?= e($employee['last_name'].' '.$employee['first_name']) ?></h2><p class="muted"><?= e($employee['employee_code']) ?> · <?= e($employee['job_title']) ?> · <?= e($employee['work_email']) ?></p></div></div>
    <?php if ($success): ?><div class="notice notice-success"><?= e($success) ?></div><?php endif; ?>
    <?php if ($errors): ?><div class="notice notice-error"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <section class="profile-section">
        <h3>Thông tin công việc (chỉ xem)</h3>
        <dl class="detail-list">
            <div><dt>Công ty</dt><dd><?= e($employee['company_name']) ?></dd></div>
            <div><dt>Mã nhân viên</dt><dd><?= e($employee['employee_code']) ?></dd></div>
            <div><dt>Email công việc</dt><dd><?= e($employee['work_email']) ?></dd></div>
            <div><dt>Chức danh</dt><dd><?= e($employee['job_title']) ?></dd></div>
            <div><dt>Phòng ban</dt><dd><?= e($employee['department_name'] ?: 'Chưa phân phòng ban') ?></dd></div>
            <div><dt>Quản lý trực tiếp</dt><dd><?= e($employee['manager_name'] ?: 'Không có') ?></dd></div>
            <div><dt>Loại hình làm việc</dt><dd><?= e($typeLabels[$employee['employment_type']] ?? $employee['employment_type']) ?></dd></div>
            <div><dt>Trạng thái</dt><dd><?= e($statusLabels[$employee['employment_status']] ?? $employee['employment_status']) ?></dd></div>
            <div><dt>Ngày nhận việc</dt><dd><?= e(displayDate($employee['hire_date'])) ?></dd></div>
            <?php if ($employee['resignation_date']): ?><div><dt>Ngày nghỉ việc</dt><dd><?= e(displayDate($employee['resignation_date'])) ?></dd></div><?php endif; ?>
            <div><dt>Kỹ năng</dt><dd><?= e($employeeSkills ? implode(', ', $employeeSkills) : 'Chưa cập nhật') ?></dd></div>
        </dl>
    </section>
    <form method="post" action="<?= e(url('employee/profile')) ?>" enctype="multipart/form-data">
        <?= csrfField() ?>
        <div class="avatar-upload">
            <img class="avatar-preview" src="<?= e(avatarUrl($employee['avatar'] ?? null)) ?>" alt="Ảnh đại diện hiện tại">
            <label>Đổi ảnh đại diện<input type="file" name="avatar" accept="image/jpeg,image/png"></label>
        </div>
        <p class="form-hint muted">Ảnh JPG hoặc PNG, tối đa 2 MB.</p>
        <div class="form-grid">
            <label>Email cá nhân<input type="email" name="personal_email" maxlength="190" value="<?= e($employee['personal_email'] ?? '') ?>"></label>
            <label>Số điện thoại<input type="tel" name="phone" maxlength="40" value="<?= e($employee['phone'] ?? '') ?>"></label>
            <label>Ngày sinh<input type="date" name="date_of_birth" max="<?= e(date('Y-m-d')) ?>" value="<?= e($employee['date_of_birth'] ?? '') ?>"></label>
            <label>Giới tính<select name="gender"><?php foreach ($genderLabels as $key => $label): ?><option value="<?= e($key) ?>" <?= ($employee['gender'] ?? 'unspecified') === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
            <label class="full-width">Địa chỉ<input name="address" maxlength="255" value="<?= e($employee['address'] ?? '') ?>"></label>
        </div>
        <h3>Đổi mật khẩu</h3>
        <div class="form-grid">
            <label>Mật khẩu hiện tại<input type="password" name="current_password" maxlength="4096" autocomplete="current-password"></label>
            <label>Mật khẩu mới<input type="password" name="new_password" minlength="12" maxlength="72" autocomplete="new-password"></label>
            <label>Xác nhận mật khẩu mới<input type="password" name="password_confirm" minlength="12" maxlength="72" autocomplete="new-password"></label>
        </div>
        <p class="muted">Để trống các trường mật khẩu nếu không muốn đổi.</p>
        <div class="form-actions"><button class="button button-primary">Lưu thay đổi</button></div>
    </form>
</section>
