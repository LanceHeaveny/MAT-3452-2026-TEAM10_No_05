<?php
$pageTitle = 'Danh sách nhân viên';
require dirname(__DIR__) . '/layouts/header.php';
$statusLabels = [
    'probation' => 'Thử việc',
    'active' => 'Đang làm việc',
    'on_leave' => 'Tạm nghỉ',
    'resigned' => 'Đã nghỉ việc',
];
?>
<section class="card">
    <div class="card-heading">
        <div><h2>Nhân sự công ty</h2><p class="muted">Tìm kiếm, cập nhật hồ sơ và quản lý trạng thái làm việc.</p></div>
        <div class="row-actions">
            <a class="button button-light" href="?page=hr/employees&amp;action=org">Sơ đồ nhân sự</a>
            <a class="button button-primary" href="?page=hr/employees&amp;action=add">+ Thêm nhân viên</a>
        </div>
    </div>
    <?php if ($success): ?><div class="notice notice-success"><?= e($success) ?></div><?php endif; ?>
    <form class="filter-bar" method="get" action="">
        <input type="hidden" name="page" value="hr/employees">
        <label class="search-field">Tìm nhân viên
            <input type="search" name="q" value="<?= e($search) ?>" placeholder="Tên, mã, email hoặc chức danh">
        </label>
        <label>Phòng ban
            <select name="department">
                <option value="">Tất cả</option>
                <?php foreach ($departments as $department): ?>
                    <option value="<?= (int) $department['id'] ?>" <?= $departmentFilter === (int) $department['id'] ? 'selected' : '' ?>>
                        <?= e($department['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Trạng thái
            <select name="status">
                <option value="">Tất cả</option>
                <?php foreach ($statusLabels as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $statusFilter === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Kỹ năng
            <select name="skill">
                <option value="">Tất cả</option>
                <?php foreach ($skills as $skill): ?>
                    <option value="<?= (int) $skill['id'] ?>" <?= $skillFilter === (int) $skill['id'] ? 'selected' : '' ?>>
                        <?= e($skill['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <button class="button button-light" type="submit">Lọc</button>
        <?php if ($search !== '' || $statusFilter !== '' || $departmentFilter > 0 || $skillFilter > 0): ?><a class="button button-text" href="?page=hr/employees">Xóa bộ lọc</a><?php endif; ?>
    </form>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Nhân viên</th><th>Chức danh</th><th>Phòng ban</th><th>Ngày vào làm</th><th>Trạng thái</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($employees as $row): ?>
                <tr>
                    <td>
                        <a class="employee-name" href="?page=hr/employees&amp;action=profile&amp;id=<?= (int) $row['id'] ?>">
                            <span class="employee-list-identity">
                                <img class="employee-list-avatar" src="<?= e(avatarUrl($row['avatar'] ?? null)) ?>" alt="">
                                <span><?= e($row['last_name'] . ' ' . $row['first_name']) ?></span>
                            </span>
                        </a>
                        <span class="subline"><?= e($row['employee_code']) ?> · <?= e($row['work_email']) ?></span>
                        <?php if ($row['skill_names']): ?><span class="subline">Kỹ năng: <?= e($row['skill_names']) ?></span><?php endif; ?>
                    </td>
                    <td><?= e($row['job_title']) ?></td>
                    <td><?= e($row['department_name'] ?: 'Chưa phân phòng ban') ?></td>
                    <td><?= e(date('d/m/Y', strtotime($row['hire_date']))) ?></td>
                    <td><span class="status status-<?= e($row['employment_status']) ?>"><?= e($statusLabels[$row['employment_status']] ?? $row['employment_status']) ?></span></td>
                    <td class="text-right"><a class="button button-light button-small" href="?page=hr/employees&amp;action=profile&amp;id=<?= (int) $row['id'] ?>">Hồ sơ</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$employees): ?><tr><td class="empty-cell" colspan="6">Không tìm thấy nhân viên phù hợp.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="table-foot muted">Hiển thị <?= count($employees) ?> nhân viên theo bộ lọc hiện tại.</div>
</section>
<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
