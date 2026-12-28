<?php
$title = 'Trang chủ';

if (!isset($me['role']) || $me['role'] !== 'employee') {
    http_response_code(403);
    exit('Bạn không có quyền xem trang nhân viên.');
}

$companyId = companyId();
$employeeId = employeeId();
$profile = one(
    'SELECT e.id,
            COALESCE(e.employee_code,e.code) employee_code,
            COALESCE(NULLIF(CONCAT_WS(" ",NULLIF(e.first_name,""),NULLIF(e.last_name,"")),""),e.name) employee_name,
            COALESCE(e.job_title,e.position_code) job_title,
            e.employment_status,
            d.name department
     FROM employees e
     LEFT JOIN departments d ON d.id=e.department_id AND d.company_id=e.company_id
     WHERE e.company_id=? AND e.id=? AND e.employment_status<>?
     LIMIT 1',
    [$companyId, $employeeId, 'resigned']
);
if (!$profile) {
    http_response_code(404);
    exit('Không tìm thấy hồ sơ nhân viên đang hoạt động.');
}

$todayAttendance = one(
    'SELECT check_in,check_out FROM attendances
     WHERE company_id=? AND employee_id=? AND work_date=CURRENT_DATE
     LIMIT 1',
    [$companyId, $employeeId]
);
$pendingLeaves = one(
    'SELECT COUNT(*) total FROM leaves
     WHERE company_id=? AND employee_id=? AND status=?',
    [$companyId, $employeeId, 'pending']
);

$attendanceText = 'Chưa chấm công';
if ($todayAttendance) {
    $attendanceText = $todayAttendance['check_out']
        ? 'Đã hoàn thành ngày làm việc'
        : 'Đã chấm công vào';
}

$statusLabels = [
    'probation' => 'Thử việc',
    'active' => 'Đang làm việc',
    'on_leave' => 'Đang nghỉ',
];

$cards = [
    'Mã nhân viên' => $profile['employee_code'] ?: '-',
    'Họ và tên' => $profile['employee_name'] ?: $me['name'],
    'Phòng ban' => $profile['department'] ?? 'Chưa phân phòng',
    'Chức danh' => $profile['job_title'] ?: 'Chưa cập nhật',
    'Tình trạng làm việc' => $statusLabels[$profile['employment_status']] ?? 'Không xác định',
    'Chấm công hôm nay' => $attendanceText,
    'Đơn nghỉ chờ duyệt' => (string) ((int) ($pendingLeaves['total'] ?? 0)),
];

require ROOT.'/app/views/layouts/header.php';
require ROOT.'/app/views/employee/home.php';
require ROOT.'/app/views/layouts/footer.php';
