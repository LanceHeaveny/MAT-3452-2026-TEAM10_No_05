<?php $pageTitle = 'Chấm công'; ?>
<section class="card">
    <div class="card-heading"><div><h2>Chấm công hôm nay</h2><p class="muted"><?= e(displayDate($today)) ?></p></div></div>
    <?php if ($success): ?><div class="notice notice-success"><?= e($success) ?></div><?php endif; ?>
    <?php if ($errors): ?><div class="notice notice-error"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <?php if (!$todayRecord): ?>
        <form method="post" action="<?= e(url('employee/attendance')) ?>"><?= csrfField() ?><input type="hidden" name="operation" value="check_in"><button class="button button-primary">Chấm công vào</button></form>
    <?php elseif (!$todayRecord['check_out']): ?>
        <p>Giờ vào: <strong><?= e(date('H:i', strtotime($todayRecord['check_in']))) ?></strong></p>
        <form method="post" action="<?= e(url('employee/attendance')) ?>"><?= csrfField() ?><input type="hidden" name="operation" value="check_out"><button class="button button-primary">Chấm công ra</button></form>
    <?php else: ?>
        <p>Đã hoàn tất ngày làm việc: <?= e(date('H:i', strtotime($todayRecord['check_in']))) ?> – <?= e(date('H:i', strtotime($todayRecord['check_out']))) ?></p>
    <?php endif; ?>
</section>
<section class="card">
    <div class="card-heading"><div><h2>Lịch sử gần đây</h2><p class="muted">Thời lượng thô là chênh lệch giờ vào/ra, chưa trừ nghỉ giữa ca.</p></div></div>
    <div class="table-wrap"><table>
        <thead><tr><th>Ngày</th><th>Giờ vào</th><th>Giờ ra</th><th>Thời lượng thô</th><th>Ghi chú</th></tr></thead>
        <tbody>
        <?php foreach ($records as $record): ?>
            <tr>
                <td><?= e(displayDate($record['work_date'])) ?></td>
                <td><?= e(date('H:i', strtotime($record['check_in']))) ?></td>
                <td><?= $record['check_out'] ? e(date('H:i', strtotime($record['check_out']))) : '—' ?></td>
                <td><?= $record['gross_minutes'] !== null ? e((string) $record['gross_minutes']) . ' phút' : '—' ?></td>
                <td><?= e($record['note'] ?? '—') ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$records): ?><tr><td class="empty-cell" colspan="5">Chưa có dữ liệu chấm công.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>
