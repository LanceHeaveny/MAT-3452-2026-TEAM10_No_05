<?php
$pdo = db();
$companyId = companyId();
$errors = [];
$success = flash('success');
$company = one('SELECT * FROM companies WHERE id=?', [$companyId]);
if (!$company) {
    http_response_code(404);
    exit('Không tìm thấy công ty.');
}

if ($method === 'POST') {
    $company['name'] = trim(postValue('name'));
    $company['address'] = trim(postValue('address'));
    $company['phone'] = trim(postValue('phone'));
    $company['work_start'] = postValue('work_start');
    $company['work_end'] = postValue('work_end');
    $company['lunch_start'] = postValue('lunch_start');
    $company['lunch_end'] = postValue('lunch_end');
    $company['break_minutes'] = filter_var($_POST['break_minutes'] ?? null, FILTER_VALIDATE_INT);
    $lateGraceInput = $_POST['late_grace_minutes'] ?? null;
    $company['late_grace_minutes'] = is_string($lateGraceInput)
        ? filter_var($lateGraceInput, FILTER_VALIDATE_INT)
        : false;
    $company['annual_leave_days'] = trim(postValue('annual_leave_days'));
    $days = $_POST['working_days'] ?? [];
    if (!is_array($days)) {
        $days = [];
    }
    $days = array_values(array_unique(array_filter(
        $days,
        static fn($day): bool => is_string($day) && in_array($day, ['1','2','3','4','5','6','7'], true)
    )));
    sort($days);

    if ($company['name'] === '' || mb_strlen($company['name']) > 180) {
        $errors[] = 'Tên công ty là bắt buộc và tối đa 180 ký tự.';
    }
    if (mb_strlen($company['address'] ?? '') > 255 || mb_strlen($company['phone'] ?? '') > 25) {
        $errors[] = 'Địa chỉ tối đa 255 ký tự, số điện thoại tối đa 25 ký tự.';
    }
    if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $company['work_start'])
        || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $company['work_end'])
        || $company['work_end'] <= $company['work_start']) {
        $errors[] = 'Giờ kết thúc phải sau giờ bắt đầu và đúng định dạng giờ:phút.';
    }
    if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $company['lunch_start'])
        || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $company['lunch_end'])
        || $company['lunch_end'] <= $company['lunch_start']
        || $company['lunch_start'] < $company['work_start']
        || $company['lunch_end'] > $company['work_end']) {
        $errors[] = 'Giờ nghỉ trưa phải nằm trong giờ làm việc và giờ kết thúc phải sau giờ bắt đầu.';
    }
    if ($company['break_minutes'] === false || $company['break_minutes'] < 0 || $company['break_minutes'] > 480) {
        $errors[] = 'Thời gian nghỉ giữa ca phải từ 0 đến 480 phút.';
    }
    if ($company['late_grace_minutes'] === false || $company['late_grace_minutes'] < 0 || $company['late_grace_minutes'] > 180) {
        $errors[] = 'Số phút cho phép đi muộn phải từ 0 đến 180.';
    }
    if (!is_numeric($company['annual_leave_days']) || (float) $company['annual_leave_days'] < 0
        || (float) $company['annual_leave_days'] > 365) {
        $errors[] = 'Số ngày phép năm phải từ 0 đến 365.';
    }
    if (!$days) {
        $errors[] = 'Chọn ít nhất một ngày làm việc trong tuần.';
    }
    if (!$errors) {
        $update = $pdo->prepare(
            'UPDATE companies SET name=?,address=?,phone=?,work_start=?,work_end=?,lunch_start=?,lunch_end=?,
             late_grace_minutes=?,break_minutes=?,annual_leave_days=?,working_days=? WHERE id=?'
        );
        $update->execute([
            $company['name'], $company['address'] ?: null, $company['phone'] ?: null,
            $company['work_start'].':00', $company['work_end'].':00',
            $company['lunch_start'].':00', $company['lunch_end'].':00',
            $company['late_grace_minutes'], $company['break_minutes'],
            $company['annual_leave_days'], implode(',', $days), $companyId,
        ]);
        flash('success', 'Đã lưu thiết lập công ty.');
        redirect('?page=hr/company');
    }
    $company['working_days'] = implode(',', $days);
}
require ROOT.'/app/views/layouts/header.php';
require ROOT.'/app/views/hr/company.php';
require ROOT.'/app/views/layouts/footer.php';
