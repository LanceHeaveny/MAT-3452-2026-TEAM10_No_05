<?php
$pdo = db();
$companyId = companyId();
$errors = [];
$success = flash('success');
if ($method === 'POST') {
    $leaveId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
    $decision = postValue('decision');
    $note = trim(postValue('review_note'));
    if ($leaveId < 1 || !in_array($decision, ['approved', 'rejected'], true) || mb_strlen($note) > 500) {
        http_response_code(400);
        exit('Thông tin duyệt nghỉ phép không hợp lệ.');
    }
    $update = $pdo->prepare(
        'UPDATE leaves SET status=?,review_note=?,reviewed_at=NOW()
         WHERE id=? AND company_id=? AND status="pending"'
    );
    $update->execute([$decision, $note ?: null, $leaveId, $companyId]);
    if ($update->rowCount() !== 1) {
        $errors[] = 'Đơn không còn ở trạng thái chờ duyệt.';
    } else {
        flash('success', $decision === 'approved' ? 'Đã duyệt đơn nghỉ phép.' : 'Đã từ chối đơn nghỉ phép.');
        redirect('?page=hr/leaves');
    }
}

$status = (string) ($_GET['status'] ?? 'pending');
$validStatuses = ['pending', 'approved', 'rejected', 'cancelled'];
if (!in_array($status, $validStatuses, true)) {
    $status = '';
}
$sql = 'SELECT l.*,e.employee_code,e.first_name,e.last_name,d.name department_name
        FROM leaves l JOIN employees e ON e.id=l.employee_id AND e.company_id=l.company_id
        LEFT JOIN departments d ON d.id=e.department_id AND d.company_id=e.company_id
        WHERE l.company_id=?';
$params = [$companyId];
if ($status !== '') {
    $sql .= ' AND l.status=?';
    $params[] = $status;
}
$sql .= ' ORDER BY CASE WHEN l.status="pending" THEN 0 ELSE 1 END,l.start_date DESC,l.id DESC';
$leaves = many($sql, $params);
require ROOT.'/app/views/layouts/header.php';
require ROOT.'/app/views/hr/leave_approve.php';
require ROOT.'/app/views/layouts/footer.php';
