<?php require ROOT.'/app/views/layouts/welcome.php'; ?>
<?php require ROOT.'/app/views/attendance_leave/start.php'; ?>
<section class="card">
<h2>Chấm công nhanh</h2>
<div class="tv3-clock" data-tv3-clock="<?= e($serverTime) ?>"><?= e(date('H:i:s')) ?></div>
<p><?= e(['','Thứ 2','Thứ 3','Thứ 4','Thứ 5','Thứ 6','Thứ 7','Chủ nhật'][(int) date('N')].', '.displayDate($today)) ?> (giờ server)</p>
<p>Giờ làm: <?= e(substr($company['work_start'],0,5).' – '.substr($company['work_end'],0,5)) ?> · Nghỉ trưa: <?= e(substr($company['lunch_start'],0,5).' – '.substr($company['lunch_end'],0,5)) ?> · Cho phép muộn <?= (int) $company['late_grace_minutes'] ?> phút.</p>
<?php if (!$todayWorking): ?><p>Ngoài ngày làm việc.</p><?php endif; ?>
<?php if ($todayLeaves): ?><p>Đang nghỉ phép: <?php foreach ($todayLeaves as $leave): ?><?= e(TV3_TYPES[$leave['leave_type']].' ('.TV3_HALF[(int) $leave['half_day']].')') ?>; <?php endforeach; ?></p><?php endif; ?>
<?php if (!$todayAttendance): ?>
<p>Hôm nay bạn chưa check-in.</p>
<?php else: ?>
<p>Đã check-in lúc <?= e(tv3Time($todayAttendance['check_in'])) ?> · <?= (int) $todayAttendance['late_minutes'] > 0 ? 'Muộn '.(int) $todayAttendance['late_minutes'].' phút' : 'Đúng giờ' ?>.
<?php if ($todayAttendance['check_out']): ?>Đã check-out lúc <?= e(tv3Time($todayAttendance['check_out'])) ?> · Làm <?= intdiv((int) $todayAttendance['work_minutes'],60) ?> giờ <?= (int) $todayAttendance['work_minutes'] % 60 ?> phút.<?php endif; ?></p>
<?php endif; ?>
<form method="post" action="<?= e(url('employee/attendance')) ?>" <?= $todayAttendance && $todayAttendance['check_out'] ? 'data-confirm="Cập nhật giờ ra thành giờ server hiện tại?"' : '' ?>>
<?= csrfField() ?>
<input type="hidden" name="operation" value="<?= $todayAttendance ? 'check_out' : 'check_in' ?>">
<button class="button button-primary"><?= $todayAttendance ? ($todayAttendance['check_out'] ? 'Cập nhật Check-out' : 'Check-out') : 'Check-in' ?></button>
</form>
</section>
<section class="tv3-stats">
<?php foreach ([
    'Phép năm' => tv3Num($balance['quota']).' ngày',
    'Đã dùng' => tv3Num($balance['used']).' ngày',
    'Chờ duyệt' => tv3Num($balance['pending']).' ngày',
    'Còn lại' => tv3Num($balance['remaining']).' ngày',
] as $label=>$value): ?>
<div class="tv3-stat"><?= e($label) ?><strong><?= e($value) ?></strong></div>
<?php endforeach; ?>
</section>
<p><a class="button button-light" href="<?= e(url('employee/leaves')) ?>">Xem đơn nghỉ phép</a></p>
<section class="cards">
<?php foreach ($cards as $label=>$value): ?>
<article><p><?= e($label) ?></p><strong><?= e($value) ?></strong></article>
<?php endforeach; ?>
</section>
<section class="row-actions">
<a class="button button-primary" href="<?= e(url('employee/attendance')) ?>">Chấm công</a>
<a class="button button-light" href="<?= e(url('employee/leaves')) ?>">Quản lý nghỉ phép</a>
<a class="button button-light" href="<?= e(url('employee/profile')) ?>">Hồ sơ cá nhân</a>
</section>
<?php require ROOT.'/app/views/attendance_leave/end.php'; ?>
