<?php
$pageTitle = 'Nghỉ phép';
$statusNames = ['pending' => 'Chờ duyệt', 'approved' => 'Đã duyệt', 'rejected' => 'Từ chối', 'cancelled' => 'Đã hủy'];
$typeNames = ['annual' => 'Nghỉ năm', 'sick' => 'Nghỉ ốm', 'unpaid' => 'Không lương', 'other' => 'Khác'];
?>
<section class="card">
    <div class="card-heading"><div><h2>Đơn nghỉ phép của tôi</h2><p class="muted">Quỹ phép năm <?= e(date('Y')) ?>: <?= e(number_format($annualQuota, 1, ',', '.')) ?> ngày · đã duyệt/chờ duyệt <?= e(number_format($annualReserved, 1, ',', '.')) ?> ngày · còn <?= e(number_format($annualRemaining, 1, ',', '.')) ?> ngày.</p></div></div>
    <?php if ($success): ?><div class="notice notice-success"><?= e($success) ?></div><?php endif; ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Loại</th><th>Thời gian</th><th>Số ngày</th><th>Lý do</th><th>Trạng thái</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($leaves as $leave): ?>
            <tr>
                <td><?= e($typeNames[$leave['leave_type']] ?? $leave['leave_type']) ?></td>
                <td><?= e(displayDate($leave['start_date'])) ?> – <?= e(displayDate($leave['end_date'])) ?></td>
                <td><?= e((string) $leave['days']) ?></td>
                <td><?= e($leave['reason']) ?><?= $leave['review_note'] ? '<span class="subline">'.e($leave['review_note']).'</span>' : '' ?></td>
                <td><?= e($statusNames[$leave['status']] ?? $leave['status']) ?></td>
                <td><?php if ($leave['status'] === 'pending'): ?>
                    <form method="post" action="<?= e(url('employee/leaves')) ?>">
                        <?= csrfField() ?><input type="hidden" name="operation" value="cancel"><input type="hidden" name="id" value="<?= (int) $leave['id'] ?>">
                        <button class="button button-light button-small">Hủy đơn</button>
                    </form>
                <?php endif; ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$leaves): ?><tr><td class="empty-cell" colspan="6">Bạn chưa gửi đơn nghỉ phép.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>
