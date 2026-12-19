<?php
$pdo = db();
$companyId = companyId();
$errors = [];
$success = flash('success');
$month = (string) ($_GET['month'] ?? $_POST['month'] ?? date('Y-m'));
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $month)) {
    $month = date('Y-m');
}

if ($method === 'POST') {
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
    $checkInValue = postValue('check_in');
    $checkOutValue = postValue('check_out');
    $note = trim(postValue('note'));
    $parseDateTime = static function (string $value): ?DateTimeImmutable {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value);
        return $date && $date->format('Y-m-d\TH:i') === $value ? $date : null;
    };
    $checkIn = $parseDateTime($checkInValue);
    $checkOut = $checkOutValue === '' ? null : $parseDateTime($checkOutValue);
    $record = one('SELECT id,work_date FROM attendances WHERE id=? AND company_id=?', [$id, $companyId]);
    if (!$record || !$checkIn || ($checkOutValue !== '' && !$checkOut)
        || ($checkOut && $checkOut < $checkIn) || mb_strlen($note) > 500) {
        $errors[] = 'Thông tin chấm công không hợp lệ.';
    } else {
        $update = $pdo->prepare(
            'UPDATE attendances SET check_in=?,check_out=?,note=? WHERE id=? AND company_id=?'
        );
        $update->execute([
            $checkIn->format('Y-m-d H:i:s'),
            $checkOut ? $checkOut->format('Y-m-d H:i:s') : null,
            $note ?: null,
            $id,
            $companyId,
        ]);
        flash('success', 'Đã cập nhật bản ghi chấm công.');
        redirect('?page=hr/attendances&month='.rawurlencode($month));
    }
}

$start = $month.'-01';
$end = (new DateTimeImmutable($start))->modify('+1 month')->format('Y-m-d');
$records = many(
    'SELECT a.*,TIMESTAMPDIFF(MINUTE,a.check_in,a.check_out) AS gross_minutes,
            e.employee_code,e.first_name,e.last_name
     FROM attendances a JOIN employees e ON e.id=a.employee_id AND e.company_id=a.company_id
     WHERE a.company_id=? AND a.work_date>=? AND a.work_date<?
     ORDER BY a.work_date DESC,e.last_name,e.first_name',
    [$companyId, $start, $end]
);
require ROOT.'/app/views/layouts/header.php';
require ROOT.'/app/views/hr/attendance_month.php';
require ROOT.'/app/views/layouts/footer.php';
