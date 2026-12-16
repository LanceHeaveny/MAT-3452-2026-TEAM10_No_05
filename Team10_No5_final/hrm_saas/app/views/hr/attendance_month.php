<?php $pageTitle = 'Bảng chấm công'; ?>
<section class="card">
    <div class="card-heading"><div><h2>Bảng chấm công</h2><p class="muted">Tra cứu và hiệu chỉnh bản ghi trong công ty.</p></div></div>
    <?php if ($success): ?><div class="notice notice-success"><?= e($success) ?></div><?php endif; ?>
    <?php if ($errors): ?><div class="notice notice-error"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form class="filter-bar" method="get" action="">
        <input type="hidden" name="page" value="hr/attendances">
        <label>Tháng<input type="month" name="month" value="<?= e($month) ?>"></label>
        <button class="button button-light">Xem</button>
    </form>
    <div class="table-wrap"><table>
        <thead><tr><th>Ngày</th><th>Nhân viên</th><th>Giờ vào</th><th>Giờ ra</th><th>Ghi chú</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($records as $record): ?>
            <tr>
                <td><?= e(displayDate($record['work_date'])) ?></td>
                <td><?= e($record['last_name'].' '.$record['first_name']) ?><span class="subline"><?= e($record['employee_code']) ?></span></td>
                <td colspan="4">
                    <form method="post" action="<?= e(url('hr/attendances')) ?>" class="inline-form">
                        <?= csrfField() ?>
                        <input type="hidden" name="id" value="<?= (int) $record['id'] ?>">
                        <input type="hidden" name="month" value="<?= e($month) ?>">
                        <label class="sr-only">Giờ vào<input type="datetime-local" name="check_in" required value="<?= e(date('Y-m-d\TH:i', strtotime($record['check_in']))) ?>"></label>
                        <label class="sr-only">Giờ ra<input type="datetime-local" name="check_out" value="<?= $record['check_out'] ? e(date('Y-m-d\TH:i', strtotime($record['check_out']))) : '' ?>"></label>
                        <label class="sr-only">Ghi chú<input name="note" maxlength="500" value="<?= e($record['note'] ?? '') ?>"></label>
                        <button class="button button-light button-small">Lưu</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$records): ?><tr><td class="empty-cell" colspan="6">Chưa có dữ liệu chấm công trong tháng này.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>
