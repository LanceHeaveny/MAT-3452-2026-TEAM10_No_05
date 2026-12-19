<?php
$pdo = db();
$companyId = companyId();
$employeeId = employeeId();
$errors = [];
$success = flash('success');
$company = one('SELECT working_days,annual_leave_days FROM companies WHERE id=?', [$companyId]);
if (!$company) {
    http_response_code(404);
    exit('Không tìm thấy công ty.');
}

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
        $halfDayValue = postValue('half_day');
        $halfDay = $halfDayValue === '1' ? 1 : 0;
        $validDate = static function (string $value): bool {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            return $date !== false && $date->format('Y-m-d') === $value;
        };
        if (!in_array($type, array_keys(LEAVE_TYPES), true)) {
            $errors[] = 'Loại nghỉ phép không hợp lệ.';
        }
        if (!in_array($halfDayValue, ['', '0', '1'], true)) {
            $errors[] = 'Lựa chọn nghỉ nửa ngày không hợp lệ.';
        }
        if (!$validDate($startDate) || !$validDate($endDate) || $endDate < $startDate) {
            $errors[] = 'Khoảng thời gian nghỉ phép không hợp lệ.';
        } elseif ((new DateTimeImmutable($startDate))->diff(new DateTimeImmutable($endDate))->days > 365) {
            $errors[] = 'Khoảng nghỉ phép không được vượt quá 366 ngày.';
        } elseif ($halfDay && $startDate !== $endDate) {
            $errors[] = 'Nghỉ nửa ngày chỉ áp dụng cho một ngày.';
        } elseif ($type === 'annual' && substr($startDate, 0, 4) !== substr($endDate, 0, 4)) {
            $errors[] = 'Đơn phép năm phải nằm trong cùng một năm để tính đúng quỹ phép.';
        }
        if ($reason === '' || mb_strlen($reason) > 1000) {
            $errors[] = 'Lý do là bắt buộc và tối đa 1000 ký tự.';
        }
        $days = 0.0;
        if (!$errors) {
            $days = (float) leaveDays(
                $startDate,
                $endDate,
                explode(',', (string) $company['working_days'])
            );
            if ($halfDay) {
                $days *= 0.5;
            }
        }
        if (!$errors && $days <= 0) {
            $errors[] = 'Khoảng thời gian đã chọn không có ngày làm việc.';
        }
        if (!$errors) {
            $pdo->beginTransaction();
            try {
                $employee = one(
                    'SELECT id FROM employees WHERE id=? AND company_id=? FOR UPDATE',
                    [$employeeId, $companyId]
                );
                if (!$employee) {
                    $errors[] = 'Không tìm thấy hồ sơ nhân viên.';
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

                if (!$errors && $type === 'annual') {
                    $yearStart = substr($startDate, 0, 4) . '-01-01';
                    $yearEnd = substr($startDate, 0, 4) . '-12-31';
                    $reserved = one(
                        'SELECT COALESCE(SUM(days),0) AS reserved_days FROM leaves
                         WHERE company_id=? AND employee_id=? AND leave_type=?
                           AND status IN ("pending","approved") AND start_date>=? AND start_date<=?',
                        [$companyId, $employeeId, 'annual', $yearStart, $yearEnd]
                    );
                    $remaining = max(
                        0.0,
                        (float) $company['annual_leave_days'] - (float) $reserved['reserved_days']
                    );
                    if ($days > $remaining) {
                        $errors[] = 'Quỹ phép năm còn lại không đủ cho đơn này.';
                    }
                }

                if (!$errors) {
                    $insert = $pdo->prepare(
                        'INSERT INTO leaves(company_id,employee_id,leave_type,start_date,end_date,days,reason)
                         VALUES(?,?,?,?,?,?,?)'
                    );
                    $insert->execute([$companyId, $employeeId, $type, $startDate, $endDate, $days, $reason]);
                    $pdo->commit();
                    flash('success', 'Đã gửi đơn nghỉ phép để HR xem xét.');
                    redirect('index.php?action=employee/leaves');
                }
                $pdo->rollBack();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }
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
$currentYearStart = date('Y') . '-01-01';
$currentYearEnd = date('Y') . '-12-31';
$annualUsage = one(
    'SELECT COALESCE(SUM(days),0) AS reserved_days FROM leaves
     WHERE company_id=? AND employee_id=? AND leave_type=?
       AND status IN ("pending","approved") AND start_date>=? AND start_date<=?',
    [$companyId, $employeeId, 'annual', $currentYearStart, $currentYearEnd]
);
$annualQuota = (float) $company['annual_leave_days'];
$annualReserved = (float) $annualUsage['reserved_days'];
$annualRemaining = max(0.0, $annualQuota - $annualReserved);
require ROOT.'/app/views/layouts/header.php';
require ROOT.'/app/views/employee/leave_list.php';
require ROOT.'/app/views/employee/leave_create.php';
require ROOT.'/app/views/layouts/footer.php';
