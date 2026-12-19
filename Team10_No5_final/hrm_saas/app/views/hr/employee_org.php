<?php
$pageTitle = 'Sơ đồ nhân sự';
require dirname(__DIR__) . '/layouts/header.php';
$statusLabels = ['probation' => 'Thử việc', 'active' => 'Đang làm việc', 'on_leave' => 'Tạm nghỉ'];
$childrenByManager = [];
foreach ($orgEmployees as $orgEmployee) {
    $managerKey = $orgEmployee['manager_id'] === null ? 0 : (int) $orgEmployee['manager_id'];
    $childrenByManager[$managerKey][] = $orgEmployee;
}
$renderedEmployeeIds = [];
$renderEmployee = function (array $orgEmployee) use (&$renderEmployee, &$renderedEmployeeIds, $childrenByManager, $statusLabels): void {
    $id = (int) $orgEmployee['id'];
    if (isset($renderedEmployeeIds[$id])) {
        return;
    }
    $renderedEmployeeIds[$id] = true;
    ?>
    <div class="org-node">
        <div class="org-card">
            <div class="avatar-placeholder org-avatar"><?= e(mb_strtoupper(mb_substr($orgEmployee['first_name'], 0, 1))) ?></div>
            <div class="org-identity">
                <a href="?page=hr/employees&amp;action=profile&amp;id=<?= $id ?>"><?= e($orgEmployee['last_name'] . ' ' . $orgEmployee['first_name']) ?></a>
                <span><?= e($orgEmployee['job_title']) ?><?= $orgEmployee['department_name'] ? ' · ' . e($orgEmployee['department_name']) : '' ?></span>
                <small><?= e($orgEmployee['employee_code']) ?> · <?= e($statusLabels[$orgEmployee['employment_status']] ?? $orgEmployee['employment_status']) ?></small>
            </div>
            <a class="button button-light button-small org-edit" href="?page=hr/employees&amp;action=edit&amp;id=<?= $id ?>">Sửa</a>
        </div>
        <?php if (!empty($childrenByManager[$id])): ?>
            <div class="org-children">
                <?php foreach ($childrenByManager[$id] as $report): ?>
                    <?php $renderEmployee($report); ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    <?php
};
?>
<section class="card">
    <div class="card-heading">
        <div><h2>Tuyến quản lý trực tiếp</h2><p class="muted">Sơ đồ hiển thị nhân viên đang làm việc, thử việc và tạm nghỉ.</p></div>
        <div class="row-actions"><a class="button button-light" href="?page=hr/departments">Cây phòng ban</a><a class="button button-light" href="?page=hr/employees">Danh sách</a></div>
    </div>
    <?php if (!$orgEmployees): ?>
        <div class="empty-state"><strong>Chưa có nhân viên</strong><span>Thêm hồ sơ để dựng sơ đồ nhân sự.</span></div>
    <?php else: ?>
        <div class="org-chart">
            <?php
            foreach ($childrenByManager[0] ?? [] as $root) {
                $renderEmployee($root);
            }
            foreach ($orgEmployees as $orgEmployee) {
                if (!isset($renderedEmployeeIds[(int) $orgEmployee['id']])) {
                    $renderEmployee($orgEmployee);
                }
            }
            ?>
        </div>
    <?php endif; ?>
</section>
<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
