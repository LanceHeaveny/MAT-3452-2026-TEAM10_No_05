<?php
$pageTitle = 'Quản lý tài khoản HR';
?>
<section class="card">
    <div class="card-heading"><div><h2>Tài khoản HR</h2><p class="muted">Quản lý trạng thái và yêu cầu đặt lại mật khẩu theo công ty.</p></div></div>
    <?php if ($success): ?><div class="notice notice-success"><?= e($success) ?></div><?php endif; ?>
    <?php if ($errors): ?><div class="notice notice-error"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form class="filter-bar" method="get" action="">
        <input type="hidden" name="action" value="admin/users">
        <label>Tìm tài khoản<input type="search" name="q" value="<?= e($search) ?>" placeholder="Email, tên hoặc công ty"></label>
        <label>Trạng thái
            <select name="status">
                <option value="">Tất cả</option>
                <option value="0" <?= $statusFilter === '0' ? 'selected' : '' ?>>Chờ xác minh</option>
                <option value="1" <?= $statusFilter === '1' ? 'selected' : '' ?>>Hoạt động</option>
                <option value="2" <?= $statusFilter === '2' ? 'selected' : '' ?>>Đã khóa</option>
            </select>
        </label>
        <label>Yêu cầu đặt lại
            <select name="reset">
                <option value="">Tất cả</option>
                <option value="1" <?= $resetFilter === '1' ? 'selected' : '' ?>>Có yêu cầu</option>
                <option value="0" <?= $resetFilter === '0' ? 'selected' : '' ?>>Không có</option>
            </select>
        </label>
        <button class="button button-light" type="submit">Tìm</button>
    </form>
    <div class="table-wrap">
        <table>
            <thead><tr><th>HR</th><th>Công ty</th><th>Trạng thái</th><th>Yêu cầu</th><th>Thao tác</th></tr></thead>
            <tbody>
            <?php foreach ($users as $user): ?>
                <tr>
                    <td><?= e($user['name']) ?><span class="subline"><?= e($user['email']) ?></span></td>
                    <td><?= e($user['company_name']) ?><span class="subline"><?= e($user['company_code']) ?></span></td>
                    <td><?= e(['0' => 'Chờ xác minh', '1' => 'Hoạt động', '2' => 'Đã khóa'][(string) $user['status']] ?? 'Không rõ') ?></td>
                    <td><?= (int) $user['reset_requested'] === 1 ? 'Đặt lại mật khẩu' : '—' ?></td>
                    <td>
                        <?php if ((int) $user['status'] === 1): ?>
                            <form method="post" action="<?= e(url('admin/users')) ?>" class="inline-form">
                                <?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                <button class="button button-light button-small" name="operation" value="lock">Khóa</button>
                                <button class="button button-light button-small" name="operation" value="reset">Gửi liên kết đặt lại</button>
                            </form>
                        <?php elseif ((int) $user['status'] === 2): ?>
                            <form method="post" action="<?= e(url('admin/users')) ?>">
                                <?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                <button class="button button-light button-small" name="operation" value="unlock">Mở khóa</button>
                            </form>
                        <?php else: ?>Chờ HR xác minh<?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$users): ?><tr><td class="empty-cell" colspan="5">Không tìm thấy tài khoản.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="pagination">
        <span><?= (int) $total ?> tài khoản · Trang <?= (int) $page ?>/<?= (int) $pages ?></span>
        <?php if ($page > 1): ?><a href="<?= e($paginationUrl($page - 1)) ?>">Trang trước</a><?php endif; ?>
        <?php if ($page < $pages): ?><a href="<?= e($paginationUrl($page + 1)) ?>">Trang sau</a><?php endif; ?>
    </div>
</section>
