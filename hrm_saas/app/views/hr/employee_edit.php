<?php
$isEdit = $action === 'edit';
$pageTitle = $isEdit ? 'Cập nhật nhân viên' : 'Thêm nhân viên';
require dirname(__DIR__) . '/layouts/header.php';
$employee = $employee ?? [];
$value = static function (string $key, string $default = '') use ($employee): string {
    return (string) ($employee[$key] ?? $default);
};
$genderLabels = ['unspecified' => 'Không muốn nêu', 'female' => 'Nữ', 'male' => 'Nam', 'other' => 'Khác'];
$typeLabels = ['full_time' => 'Toàn thời gian', 'part_time' => 'Bán thời gian', 'contractor' => 'Hợp đồng', 'intern' => 'Thực tập'];
$statusLabels = ['probation' => 'Thử việc', 'active' => 'Đang làm việc', 'on_leave' => 'Tạm nghỉ'];
?>
<section class="card form-card">
    <div class="card-heading"><div><h2><?= $isEdit ? 'Thông tin nhân viên' : 'Hồ sơ nhân viên mới' ?></h2><p class="muted">Các trường có dấu * là bắt buộc.</p></div></div>
    <?php if ($errors): ?><div class="notice notice-error"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" action="?page=hr/employees<?= $isEdit ? '&amp;action=edit&amp;id=' . (int) $employeeId : '&amp;action=add' ?>">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= e((string) ($employee['id'] ?? '')) ?>">
        <div class="form-section">
            <h3>Thông tin công việc</h3>
            <div class="form-grid">
                <label>Mã nhân viên <span class="required">*</span><input name="employee_code" required maxlength="30" value="<?= e($value('employee_code')) ?>" placeholder="VD: NV-001"></label>
                <label>Chức danh <span class="required">*</span><input name="job_title" required maxlength="120" value="<?= e($value('job_title')) ?>"></label>
                <label>Email công việc <span class="required">*</span><input type="email" name="work_email" required maxlength="190" value="<?= e($value('work_email')) ?>"></label>
                <label>Phòng ban
                    <select name="department_id"><option value="">Chưa phân phòng ban</option>
                        <?php foreach ($departments as $department): ?>
                            <option value="<?= (int) $department['id'] ?>" <?= (int) ($employee['department_id'] ?? 0) === (int) $department['id'] ? 'selected' : '' ?>><?= e($department['name']) ?> (<?= e($department['code']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Quản lý trực tiếp
                    <select name="manager_id"><option value="">Không có</option>
                        <?php foreach ($managers as $manager): ?>
                            <?php if ((int) $manager['id'] !== (int) ($employee['id'] ?? 0)): ?>
                                <option value="<?= (int) $manager['id'] ?>" <?= (int) ($employee['manager_id'] ?? 0) === (int) $manager['id'] ? 'selected' : '' ?>>
                                    <?= e($manager['last_name'] . ' ' . $manager['first_name'] . ' · ' . $manager['employee_code']) ?>
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Loại hình làm việc
                    <select name="employment_type"><?php foreach ($typeLabels as $key => $label): ?><option value="<?= e($key) ?>" <?= $value('employment_type', 'full_time') === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
                </label>
                <label>Trạng thái
                    <select name="employment_status"><?php foreach ($statusLabels as $key => $label): ?><option value="<?= e($key) ?>" <?= $value('employment_status', 'probation') === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
                </label>
                <label>Ngày nhận việc <span class="required">*</span><input type="date" name="hire_date" required value="<?= e($value('hire_date', date('Y-m-d'))) ?>"></label>
            </div>
            <fieldset class="full-width">
                <legend>Kỹ năng</legend>
                <?php if (!$skills): ?><p class="muted">Chưa có danh mục kỹ năng.</p><?php endif; ?>
                <?php foreach ($skills as $skill): ?>
                    <label class="checkbox-label">
                        <input type="checkbox" name="skill_ids[]" value="<?= (int) $skill['id'] ?>" <?= in_array((int) $skill['id'], $selectedSkillIds, true) ? 'checked' : '' ?>>
                        <?= e($skill['name']) ?>
                    </label>
                <?php endforeach; ?>
            </fieldset>
        </div>
        <div class="form-section">
            <h3>Thông tin cá nhân</h3>
            <div class="form-grid">
                <label>Họ <span class="required">*</span><input name="last_name" required maxlength="80" value="<?= e($value('last_name')) ?>"></label>
                <label>Tên <span class="required">*</span><input name="first_name" required maxlength="80" value="<?= e($value('first_name')) ?>"></label>
                <label>Email cá nhân<input type="email" name="personal_email" maxlength="190" value="<?= e($value('personal_email')) ?>"></label>
                <label>Số điện thoại<input type="tel" name="phone" maxlength="40" value="<?= e($value('phone')) ?>"></label>
                <label>Ngày sinh<input type="date" name="date_of_birth" value="<?= e($value('date_of_birth')) ?>"></label>
                <label>Giới tính
                    <select name="gender"><?php foreach ($genderLabels as $key => $label): ?><option value="<?= e($key) ?>" <?= $value('gender', 'unspecified') === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
                </label>
                <label class="full-width">Địa chỉ<input name="address" maxlength="255" value="<?= e($value('address')) ?>"></label>
                <label class="full-width">Ghi chú<textarea name="notes" rows="3" maxlength="5000"><?= e($value('notes')) ?></textarea></label>
            </div>
        </div>
        <div class="form-actions">
            <button class="button button-primary" type="submit"><?= $isEdit ? 'Lưu hồ sơ' : 'Tạo hồ sơ nhân viên' ?></button>
            <a class="button button-light" href="<?= $isEdit ? '?page=hr/employees&action=profile&id=' . (int) $employeeId : '?page=hr/employees' ?>">Hủy</a>
        </div>
    </form>
</section>
<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
