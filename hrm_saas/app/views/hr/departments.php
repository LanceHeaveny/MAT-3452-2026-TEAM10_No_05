<?php
$pageTitle = 'Cơ cấu tổ chức';
require dirname(__DIR__) . '/layouts/header.php';
$childrenByParent = [];
foreach ($departments as $department) {
    $parentKey = $department['parent_id'] === null ? 0 : (int) $department['parent_id'];
    $childrenByParent[$parentKey][] = $department;
}
$renderedIds = [];
$renderDepartment = function (array $department, int $depth = 0) use (&$renderDepartment, &$renderedIds, $childrenByParent): void {
    $id = (int) $department['id'];
    if (isset($renderedIds[$id])) {
        return;
    }
    $renderedIds[$id] = true;
    ?>
    <div class="department-node" style="--depth: <?= min($depth, 8) ?>">
        <div class="department-details">
            <span class="tree-marker" aria-hidden="true"><?= $depth > 0 ? '↳' : '◆' ?></span>
            <div>
                <strong><?= e($department['name']) ?></strong>
                <span class="muted"><?= e($department['code']) ?> · <?= (int) $department['employee_count'] ?> nhân viên</span>
                <span class="subline">Trưởng phòng: <?= e($department['manager_name'] ?: 'Chưa phân công') ?><?= $department['manager_code'] ? ' · ' . e($department['manager_code']) : '' ?></span>
                <?php if ($department['description']): ?>
                    <p class="department-description"><?= e($department['description']) ?></p>
                <?php endif; ?>
            </div>
        </div>
        <div class="row-actions">
            <a class="button button-light button-small" href="?page=hr/departments&amp;edit=<?= $id ?>">Sửa</a>
            <form method="post" action="?page=hr/departments" data-confirm="Xóa phòng ban này?">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $id ?>">
                <button class="button button-danger button-small" type="submit">Xóa</button>
            </form>
        </div>
    </div>
    <?php
    foreach ($childrenByParent[$id] ?? [] as $child) {
        $renderDepartment($child, $depth + 1);
    }
};
?>
<section class="two-column">
    <div class="card">
        <div class="card-heading">
            <div><h2>Cây phòng ban</h2><p class="muted">Tổ chức theo cấp cha–con và quy mô nhân sự.</p></div>
            <span class="count-pill"><?= count($departments) ?> phòng ban</span>
        </div>
        <?php if ($success): ?><div class="notice notice-success"><?= e($success) ?></div><?php endif; ?>
        <?php if ($errors): ?>
            <div class="notice notice-error"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <?php if (!$departments): ?>
            <div class="empty-state"><strong>Chưa có phòng ban</strong><span>Tạo phòng ban đầu tiên để bắt đầu dựng cây tổ chức.</span></div>
        <?php else: ?>
            <div class="department-tree">
                <?php
                foreach ($childrenByParent[0] ?? [] as $root) {
                    $renderDepartment($root);
                }
                foreach ($departments as $department) {
                    if (!isset($renderedIds[(int) $department['id']])) {
                        $renderDepartment($department);
                    }
                }
                ?>
            </div>
        <?php endif; ?>
    </div>
    <aside class="card">
        <h2><?= !empty($editing['id']) ? 'Cập nhật phòng ban' : 'Thêm phòng ban' ?></h2>
        <p class="muted">Chọn phòng ban cha để tạo cấp trực thuộc.</p>
        <form method="post" action="?page=hr/departments" class="form-stack">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= e((string) ($editing['id'] ?? '')) ?>">
            <label>Tên phòng ban <span class="required">*</span>
                <input name="name" maxlength="120" required value="<?= e((string) ($editing['name'] ?? '')) ?>">
            </label>
            <label>Mã phòng ban <span class="required">*</span>
                <input name="code" maxlength="30" required value="<?= e((string) ($editing['code'] ?? '')) ?>" placeholder="VD: ENG">
            </label>
            <label>Phòng ban cha
                <select name="parent_id">
                    <option value="">Cấp cao nhất</option>
                    <?php foreach ($departments as $option): ?>
                        <?php if ((int) $option['id'] !== (int) ($editing['id'] ?? 0)): ?>
                            <option value="<?= (int) $option['id'] ?>" <?= (int) ($editing['parent_id'] ?? 0) === (int) $option['id'] ? 'selected' : '' ?>>
                                <?= e($option['name']) ?> (<?= e($option['code']) ?>)
                            </option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Trưởng phòng
                <select name="manager_id">
                    <option value="">Chưa phân công</option>
                    <?php foreach ($managers as $manager): ?>
                        <option value="<?= (int) $manager['id'] ?>" <?= (int) ($editing['manager_id'] ?? 0) === (int) $manager['id'] ? 'selected' : '' ?>>
                            <?= e($manager['last_name'] . ' ' . $manager['first_name'] . ' · ' . $manager['employee_code']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Mô tả
                <textarea name="description" rows="3" maxlength="2000"><?= e((string) ($editing['description'] ?? '')) ?></textarea>
            </label>
            <div class="form-actions">
                <button class="button button-primary" type="submit"><?= !empty($editing['id']) ? 'Lưu thay đổi' : 'Tạo phòng ban' ?></button>
                <?php if (!empty($editing['id'])): ?><a class="button button-light" href="?page=hr/departments">Hủy</a><?php endif; ?>
            </div>
        </form>
    </aside>
</section>
<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
