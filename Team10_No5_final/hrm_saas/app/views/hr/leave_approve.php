<?php
$pageTitle = 'Duyệt nghỉ phép';
$statusNames = ['pending' => 'Chờ duyệt', 'approved' => 'Đã duyệt', 'rejected' => 'Từ chối', 'cancelled' => 'Đã hủy'];
$typeNames = ['annual' => 'Nghỉ năm', 'sick' => 'Nghỉ ốm', 'unpaid' => 'Không lương', 'other' => 'Khác'];
?>
<section class="card">
    <div class="card-heading"><div><h2>Đơn nghỉ phép</h2><p class="muted">Duyệt đơn thuộc công ty của bạn.</p></div></div>
    <?php if ($success): ?><div class="notice notice-success"><?= e($success) ?></div><?php endif; ?>
    <?php if ($errors): ?><div class="notice notice-error"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form class="filter-bar" method="get" action="">
        <input type="hidden" name="page" value="hr/leaves">
        <label>Trạng thái<select name="status"><option value="">Tất cả</option>
            <?php foreach ($statusNames as $value => $label): ?><option value="<?= e($value) ?>" <?= $status === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
        </select></label>
        <button class="button button-light">Lọc</button>
    </form>
    <div class="table-wrap"><table>
        <thead><tr><th>Nhân viên</th><th>Loại</th><th>Thời gian</th><th>Lý do</th><th>Trạng thái / xử lý</th></tr></thead>
        <tbody>
        <?php foreach ($leaves as $leave): ?>
            <tr>
                <td><?= e($leave['last_name'].' '.$leave['first_name']) ?><span class="subline"><?= e($leave['employee_code']) ?><?= $leave['department_name'] ? ' · '.e($leave['department_name']) : '' ?></span></td>
                <td><?= e($typeNames[$leave['leave_type']] ?? $leave['leave_type']) ?></td>
                <td><?= e(displayDate($leave['start_date'])) ?> – <?= e(displayDate($leave['end_date'])) ?><span class="subline"><?= e((string) $leave['days']) ?> ngày</span></td>
                <td><?= e($leave['reason']) ?></td>
                <td>
                    <strong><?= e($statusNames[$leave['status']] ?? $leave['status']) ?></strong>
                    <?php if ($leave['status'] === 'pending'): ?>
                        <form method="post" action="<?= e(url('hr/leaves')) ?>" class="form-stack">
                            <?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $leave['id'] ?>">
                            <input name="review_note" maxlength="500" placeholder="Ghi chú (không bắt buộc)">
                            <div class="row-actions">
                                <button class="button button-primary button-small" name="decision" value="approved">Duyệt</button>
                                <button class="button button-light button-small" name="decision" value="rejected">Từ chối</button>
                            </div>
                        </form>
                    <?php elseif ($leave['review_note']): ?><span class="subline"><?= e($leave['review_note']) ?></span><?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$leaves): ?><tr><td class="empty-cell" colspan="5">Không có đơn phù hợp.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>
