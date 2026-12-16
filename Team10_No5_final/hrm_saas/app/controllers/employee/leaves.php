<?php
$pdo = db();
$companyId = companyId();
$employeeId = employeeId();
$errors = [];
$success = flash('success');

if ($method === 'POST') {
    $operation = postValue('operation');
    if ($operation === 'cancel') {
        $leaveId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
        $cancel = $pdo->prepare(
            'UPDATE leaves SET status="cancelled"
             WHERE id=? AND company_id=? AND employee_id=? AND status="pending"'
        );
        $cancel->execute([$leaveId, $companyId, $employeeId]);
        if ($cancel->rowCount() !== 1) {
            $errors[] = 'Chỉ có thể hủy đơn đang chờ duyệt của bạn.';
        } else {
            flash('success', 'Đã hủy đơn nghỉ phép.');
            redirect('index.php?action=employee/leaves');
        }
    } elseif ($operation === 'create') {
        $type = postValue('leave_type');
        $startDate = postValue('start_date');
        $endDate = postValue('end_date');
        $reason = trim(postValue('reason'));
        $validDate = static function (string $value): bool {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            return $date !== false && $date->format('Y-m-d') === $value;
        };
        if (!in_array($type, array_keys(LEAVE_TYPES), true)) {
            $errors[] = 'Loại nghỉ phép không hợp lệ.';
        }
        if (!$validDate($startDate) || !$validDate($endDate) || $endDate < $startDate) {
            $errors[] = 'Khoảng thời gian nghỉ phép không hợp lệ.';
        } elseif ((new DateTimeImmutable($startDate))->diff(new DateTimeImmutable($endDate))->days > 365) {
            $errors[] = 'Khoảng nghỉ phép không được vượt quá 366 ngày.';
        }
        if ($reason === '' || mb_strlen($reason) > 1000) {
            $errors[] = 'Lý do là bắt buộc và tối đa 1000 ký tự.';
        }
        $company = one('SELECT working_days FROM companies WHERE id=?', [$companyId]);
        $days = !$errors
            ? leaveDays($startDate, $endDate, explode(',', (string) $company['working_days']))
            : 0;
        if (!$errors && $days < 1) {
            $errors[] = 'Khoảng thời gian đã chọn không có ngày làm việc.';
        }
        if (!$errors) {
            $overlap = one(
                'SELECT id FROM leaves WHERE company_id=? AND employee_id=?
                 AND status IN ("pending","approved") AND start_date<=? AND end_date>=? LIMIT 1',
                [$companyId, $employeeId, $endDate, $startDate]
            );
            if ($overlap) {
                $errors[] = 'Khoảng thời gian này trùng với một đơn đang chờ hoặc đã được duyệt.';
            }
        }
        if (!$errors) {
            $insert = $pdo->prepare(
                'INSERT INTO leaves(company_id,employee_id,leave_type,start_date,end_date,days,reason)
                 VALUES(?,?,?,?,?,?,?)'
            );
            $insert->execute([$companyId, $employeeId, $type, $startDate, $endDate, $days, $reason]);
            flash('success', 'Đã gửi đơn nghỉ phép để HR xem xét.');
            redirect('index.php?action=employee/leaves');
        }
    } else {
        http_response_code(400);
        exit('Thao tác nghỉ phép không hợp lệ.');
    }
}

$leaves = many(
    'SELECT * FROM leaves WHERE company_id=? AND employee_id=? ORDER BY created_at DESC,id DESC',
    [$companyId, $employeeId]
);
$company = one('SELECT annual_leave_days FROM companies WHERE id=?', [$companyId]);
require ROOT.'/app/views/layouts/header.php';
require ROOT.'/app/views/employee/leave_list.php';
require ROOT.'/app/views/employee/leave_create.php';
require ROOT.'/app/views/layouts/footer.php';
