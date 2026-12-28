<?php
$pageTitle = 'Hồ sơ nhân viên';
require dirname(__DIR__) . '/layouts/header.php';
$statusLabels = ['probation' => 'Thử việc', 'active' => 'Đang làm việc', 'on_leave' => 'Tạm nghỉ', 'resigned' => 'Đã nghỉ việc'];
$typeLabels = ['full_time' => 'Toàn thời gian', 'part_time' => 'Bán thời gian', 'contractor' => 'Hợp đồng', 'intern' => 'Thực tập'];
?>
<section class="card">
    <div class="profile-heading">
        <div class="avatar-placeholder"><?= e(mb_strtoupper(mb_substr($employee['first_name'], 0, 1))) ?></div>
        <div class="profile-title">
            <p class="eyebrow"><?= e($employee['employee_code']) ?></p>
            <h2><?= e($employee['last_name'] . ' ' . $employee['first_name']) ?></h2>
            <p class="muted"><?= e($employee['job_title']) ?><?= $employee['department_name'] ? ' · ' . e($employee['department_name']) : '' ?></p>
            <span class="status status-<?= e($employee['employment_status']) ?>"><?= e($statusLabels[$employee['employment_status']] ?? $employee['employment_status']) ?></span>
        </div>
        <div class="profile-actions">
            <?php if ($employee['employment_status'] !== 'resigned'): ?>
                <form method="post" action="?page=hr/employees&amp;action=profile&amp;id=<?= (int) $employee['id'] ?>" data-confirm="Gửi liên kết thiết lập mật khẩu mới tới email công việc của nhân viên?">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="reset_password">
                    <input type="hidden" name="id" value="<?= (int) $employee['id'] ?>">
                    <button class="button button-light" type="submit">Gửi lại link đặt mật khẩu</button>
                </form>
                <a class="button button-light" href="?page=hr/employees&amp;action=edit&amp;id=<?= (int) $employee['id'] ?>">Chỉnh sửa</a>
            <?php endif; ?>
            <a class="button button-text" href="?page=hr/employees">Quay lại danh sách</a>
        </div>
    </div>
    <?php if ($success): ?><div class="notice notice-success"><?= e($success) ?></div><?php endif; ?>
    <?php if ($errors): ?><div class="notice notice-error"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <div class="profile-grid">
        <section class="profile-section">
            <h3>Thông tin công việc</h3>
            <dl class="detail-list">
                <div><dt>Email công việc</dt><dd><a href="mailto:<?= e($employee['work_email']) ?>"><?= e($employee['work_email']) ?></a></dd></div>
                <div><dt>Phòng ban</dt><dd><?= e($employee['department_name'] ?: 'Chưa phân phòng ban') ?></dd></div>
                <div><dt>Quản lý trực tiếp</dt><dd><?= e($employee['manager_name'] ?: 'Không có') ?></dd></div>
                <div><dt>Loại hình làm việc</dt><dd><?= e($typeLabels[$employee['employment_type']] ?? $employee['employment_type']) ?></dd></div>
                <div><dt>Ngày nhận việc</dt><dd><?= e(date('d/m/Y', strtotime($employee['hire_date']))) ?></dd></div>
                <?php if ($employee['resignation_date']): ?><div><dt>Ngày nghỉ việc</dt><dd><?= e(date('d/m/Y', strtotime($employee['resignation_date']))) ?></dd></div><?php endif; ?>
            </dl>
        </section>
        <section class="profile-section">
            <h3>Thông tin cá nhân</h3>
            <dl class="detail-list">
                <div><dt>Email cá nhân</dt><dd><?= $employee['personal_email'] ? e($employee['personal_email']) : '—' ?></dd></div>
                <div><dt>Số điện thoại</dt><dd><?= e($employee['phone'] ?: '—') ?></dd></div>
                <div><dt>Ngày sinh</dt><dd><?= !empty($employee['birth_date']) ? e(date('d/m/Y', strtotime($employee['birth_date']))) : '—' ?></dd></div>
                <div><dt>Giới tính</dt><dd><?= e(['female' => 'Nữ', 'male' => 'Nam', 'other' => 'Khác', 'unspecified' => 'Không muốn nêu'][$employee['gender']] ?? '—') ?></dd></div>
                <div><dt>Địa chỉ</dt><dd><?= e($employee['address'] ?: '—') ?></dd></div>
            </dl>
        </section>
        <?php if ($employee['notes']): ?>
            <section class="profile-section full-width"><h3>Ghi chú</h3><p><?= nl2br(e($employee['notes'])) ?></p></section>
        <?php endif; ?>
    </div>
        <section class="history-section">
            <h3>Lịch sử vòng đời</h3>
            <?php if (!$statusHistory): ?>
                <p class="muted">Chưa có sự kiện trạng thái được ghi nhận.</p>
            <?php else: ?>
                <ol class="history-list">
                    <?php foreach ($statusHistory as $event): ?>
                        <li>
                            <time datetime="<?= e($event['effective_date']) ?>"><?= e(date('d/m/Y', strtotime($event['effective_date']))) ?></time>
                            <div>
                                <strong>
                                    <?= $event['previous_status'] ? e($statusLabels[$event['previous_status']] ?? $event['previous_status']) . ' → ' : '' ?>
                                    <?= e($statusLabels[$event['new_status']] ?? $event['new_status']) ?>
                                </strong>
                                <span><?= e($event['note'] ?: 'Cập nhật trạng thái') ?></span>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </section>
    <?php if ($employee['employment_status'] === 'resigned'): ?>
        <form class="lifecycle-panel" method="post" action="?page=hr/employees&amp;action=profile&amp;id=<?= (int) $employee['id'] ?>" data-confirm="Tiếp nhận lại nhân viên này? Ngày nghỉ việc sẽ được xóa.">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="rehire"><input type="hidden" name="id" value="<?= (int) $employee['id'] ?>">
            <div><strong>Hồ sơ đã kết thúc</strong><span>Tiếp nhận lại sẽ đặt trạng thái về thử việc.</span></div>
            <button class="button button-primary" type="submit">Tiếp nhận lại</button>
        </form>
    <?php else: ?>
        <details class="lifecycle-panel">
            <summary>Ghi nhận nghỉ việc</summary>
            <form method="post" action="?page=hr/employees&amp;action=profile&amp;id=<?= (int) $employee['id'] ?>" data-confirm="Xác nhận ghi nhận nhân viên nghỉ việc? Hồ sơ sẽ được lưu trữ, không bị xóa.">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="resign"><input type="hidden" name="id" value="<?= (int) $employee['id'] ?>">
                <label>Ngày nghỉ việc <input type="date" name="resignation_date" required min="<?= e($employee['hire_date']) ?>" max="<?= e(date('Y-m-d')) ?>" value="<?= e(date('Y-m-d')) ?>"></label>
                <button class="button button-danger" type="submit">Xác nhận nghỉ việc</button>
            </form>
        </details>
    <?php endif; ?>
</section>
<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
