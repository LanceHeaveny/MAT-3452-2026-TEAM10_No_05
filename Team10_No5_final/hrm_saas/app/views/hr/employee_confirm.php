<?php
$pageTitle = 'Xác nhận nhân viên mới';
require dirname(__DIR__) . '/layouts/header.php';
$genderLabels = ['unspecified' => 'Không muốn nêu', 'female' => 'Nữ', 'male' => 'Nam', 'other' => 'Khác'];
$typeLabels = ['full_time' => 'Toàn thời gian', 'part_time' => 'Bán thời gian', 'contractor' => 'Hợp đồng', 'intern' => 'Thực tập'];
$statusLabels = ['probation' => 'Thử việc', 'active' => 'Đang làm việc', 'on_leave' => 'Tạm nghỉ'];
$selectedSkills = array_filter(
    $skills,
    static fn(array $skill): bool => in_array((int) $skill['id'], $selectedSkillIds, true)
);
?>
<section class="card form-card">
    <div class="card-heading">
        <div><h2>Kiểm tra hồ sơ trước khi tạo</h2><p class="muted">Sau khi xác nhận, nhân viên sẽ nhận được liên kết thiết lập mật khẩu qua email.</p></div>
    </div>
    <div class="profile-grid">
        <section class="profile-section">
            <h3>Thông tin công việc</h3>
            <dl class="detail-list">
                <div><dt>Mã nhân viên</dt><dd><?= e($employee['employee_code']) ?></dd></div>
                <div><dt>Chức danh</dt><dd><?= e($employee['job_title']) ?></dd></div>
                <div><dt>Email công việc</dt><dd><?= e($employee['work_email']) ?></dd></div>
                <div><dt>Phòng ban</dt><dd><?= e($departmentNames[$employee['department_id'] ?? 0] ?? 'Chưa phân phòng ban') ?></dd></div>
                <div><dt>Loại hình</dt><dd><?= e($typeLabels[$employee['employment_type']] ?? $employee['employment_type']) ?></dd></div>
                <div><dt>Trạng thái</dt><dd><?= e($statusLabels[$employee['employment_status']] ?? $employee['employment_status']) ?></dd></div>
                <div><dt>Ngày nhận việc</dt><dd><?= e(displayDate($employee['hire_date'])) ?></dd></div>
            </dl>
        </section>
        <section class="profile-section">
            <h3>Thông tin cá nhân</h3>
            <dl class="detail-list">
                <div><dt>Họ tên</dt><dd><?= e($employee['last_name'].' '.$employee['first_name']) ?></dd></div>
                <div><dt>Email cá nhân</dt><dd><?= e($employee['personal_email'] ?: '—') ?></dd></div>
                <div><dt>Số điện thoại</dt><dd><?= e($employee['phone'] ?: '—') ?></dd></div>
                <div><dt>Ngày sinh</dt><dd><?= e($employee['date_of_birth'] ? displayDate($employee['date_of_birth']) : '—') ?></dd></div>
                <div><dt>Giới tính</dt><dd><?= e($genderLabels[$employee['gender']] ?? '—') ?></dd></div>
                <div><dt>Địa chỉ</dt><dd><?= e($employee['address'] ?: '—') ?></dd></div>
                <div><dt>Kỹ năng</dt><dd><?= e(implode(', ', array_column($selectedSkills, 'name')) ?: '—') ?></dd></div>
            </dl>
        </section>
    </div>
    <div class="form-actions">
        <a class="button button-light" href="?page=hr/employees&amp;action=add">Quay lại chỉnh sửa</a>
        <form method="post" action="?page=hr/employees&amp;action=add">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="confirm_create">
            <input type="hidden" name="confirmation_nonce" value="<?= e($_SESSION['hr_employee_creation']['nonce'] ?? '') ?>">
            <button class="button button-primary" type="submit">Xác nhận tạo nhân viên</button>
        </form>
    </div>
</section>
<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
