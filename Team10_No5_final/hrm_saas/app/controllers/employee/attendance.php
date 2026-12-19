<?php
$pdo = db();
$companyId = companyId();
$employeeId = employeeId();
$today = date('Y-m-d');
$errors = [];
$success = flash('success');

if ($method === 'POST') {
    $operation = postValue('operation');
    if ($operation === 'check_in') {
        try {
            $insert = $pdo->prepare(
                'INSERT INTO attendances(company_id,employee_id,work_date,check_in)
                 VALUES(?,?,?,NOW())'
            );
            $insert->execute([$companyId, $employeeId, $today]);
            flash('success', 'Đã ghi nhận giờ vào.');
            redirect('index.php?action=employee/attendance');
        } catch (PDOException $exception) {
            if ($exception->getCode() !== '23000') {
                throw $exception;
            }
            $errors[] = 'Bạn đã chấm công vào trong ngày hôm nay.';
        }
    } elseif ($operation === 'check_out') {
        $update = $pdo->prepare(
            'UPDATE attendances SET check_out=NOW()
             WHERE company_id=? AND employee_id=? AND work_date=? AND check_out IS NULL'
        );
        $update->execute([$companyId, $employeeId, $today]);
        if ($update->rowCount() !== 1) {
            $errors[] = 'Chưa có giờ vào hoặc bạn đã chấm công ra hôm nay.';
        } else {
            flash('success', 'Đã ghi nhận giờ ra.');
            redirect('index.php?action=employee/attendance');
        }
    } else {
        http_response_code(400);
        exit('Thao tác chấm công không hợp lệ.');
    }
}

$todayRecord = one(
    'SELECT * FROM attendances WHERE company_id=? AND employee_id=? AND work_date=?',
    [$companyId, $employeeId, $today]
);
$records = many(
    'SELECT work_date,check_in,check_out,note,
            TIMESTAMPDIFF(MINUTE,check_in,check_out) AS gross_minutes
     FROM attendances
     WHERE company_id=? AND employee_id=? ORDER BY work_date DESC LIMIT 31',
    [$companyId, $employeeId]
);
require ROOT.'/app/views/layouts/header.php';
require ROOT.'/app/views/employee/attendance.php';
require ROOT.'/app/views/layouts/footer.php';
