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
        <thead><tr><th>Ngày</th><th>Nhân viên</th><th>Giờ vào</th><th>Giờ ra</th><th>Thời lượng thô</th><th>Ghi chú</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($records as $record): ?>
            <?php $formId = 'attendance-' . (int) $record['id']; ?>
            <tr>
                <td><?= e(displayDate($record['work_date'])) ?></td>
                <td><?= e($record['last_name'].' '.$record['first_name']) ?><span class="subline"><?= e($record['employee_code']) ?></span></td>
                <td><label class="sr-only" for="<?= e($formId) ?>-check-in">Giờ vào</label><input id="<?= e($formId) ?>-check-in" form="<?= e($formId) ?>" type="datetime-local" name="check_in" required value="<?= e(date('Y-m-d\TH:i', strtotime($record['check_in']))) ?>"></td>
                <td><label class="sr-only" for="<?= e($formId) ?>-check-out">Giờ ra</label><input id="<?= e($formId) ?>-check-out" form="<?= e($formId) ?>" type="datetime-local" name="check_out" value="<?= $record['check_out'] ? e(date('Y-m-d\TH:i', strtotime($record['check_out']))) : '' ?>"></td>
                <td><?= $record['gross_minutes'] !== null ? e((string) $record['gross_minutes']) . ' phút' : '—' ?></td>
                <td><label class="sr-only" for="<?= e($formId) ?>-note">Ghi chú</label><input id="<?= e($formId) ?>-note" form="<?= e($formId) ?>" name="note" maxlength="500" value="<?= e($record['note'] ?? '') ?>"></td>
                <td>
                    <form id="<?= e($formId) ?>" method="post" action="<?= e(url('hr/attendances')) ?>">
                        <?= csrfField() ?>
                        <input type="hidden" name="id" value="<?= (int) $record['id'] ?>">
                        <input type="hidden" name="month" value="<?= e($month) ?>">
                        <button class="button button-light button-small">Lưu</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$records): ?><tr><td class="empty-cell" colspan="7">Chưa có dữ liệu chấm công trong tháng này.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
    <p class="attendance-note muted">Thời lượng thô chỉ là chênh lệch giờ vào/ra; chưa trừ nghỉ giữa ca và chưa tính muộn/về sớm.</p>
</section>
