<?php
$pdo = db();
$errors = [];
$success = flash('success');
if ($method === 'POST') {
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
    $operation = postValue('operation');
    if ($id < 1 || !in_array($operation, ['lock', 'unlock', 'reset'], true)) {
        http_response_code(400);
        exit('Thao tác tài khoản không hợp lệ.');
    }

    if ($operation === 'lock') {
        $query = $pdo->prepare('UPDATE users SET status=2 WHERE id=? AND status=1');
        $query->execute([$id]);
        if ($query->rowCount() !== 1) {
            $errors[] = 'Chỉ có thể khóa tài khoản HR đang hoạt động.';
        }
    } elseif ($operation === 'unlock') {
        $query = $pdo->prepare('UPDATE users SET status=1 WHERE id=? AND status=2');
        $query->execute([$id]);
        if ($query->rowCount() !== 1) {
            $errors[] = 'Không tìm thấy tài khoản HR đang bị khóa.';
        }
    } else {
        $user = one('SELECT email FROM users WHERE id=? AND status=1', [$id]);
        if (!$user) {
            $errors[] = 'Chỉ tài khoản HR đang hoạt động mới có thể đặt lại mật khẩu.';
        } else {
            $token = bin2hex(random_bytes(32));
            $query = $pdo->prepare(
                'UPDATE users SET password_reset_token_hash=?,password_reset_expires_at=DATE_ADD(NOW(), INTERVAL 1 HOUR)
                 WHERE id=? AND status=1'
            );
            $query->execute([hash('sha256', $token), $id]);
            sendUserReset($user['email'], $token);
            flash('success', 'Đã gửi liên kết đặt lại mật khẩu.');
            redirect('index.php?action=admin/users');
        }
    }
    if (!$errors) {
        flash('success', $operation === 'lock' ? 'Đã khóa tài khoản HR.' : 'Đã mở khóa tài khoản HR.');
        redirect('index.php?action=admin/users');
    }
}

$search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
if (mb_strlen($search) > 190) {
    $search = mb_substr($search, 0, 190);
}
$statusFilter = in_array($_GET['status'] ?? '', ['0', '1', '2'], true)
    ? $_GET['status']
    : '';
$resetFilter = in_array($_GET['reset'] ?? '', ['0', '1'], true)
    ? $_GET['reset']
    : '';
$pageInput = is_string($_GET['p'] ?? null) ? $_GET['p'] : '1';
$pageValue = filter_var($pageInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$page = $pageValue === false ? 1 : $pageValue;
$from = ' FROM users u JOIN companies c ON c.id=u.company_id WHERE 1=1';
$params = [];
if ($search !== '') {
    $like = '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
    $from .= " AND (u.name LIKE ? ESCAPE '!' OR u.email LIKE ? ESCAPE '!'
                 OR c.name LIKE ? ESCAPE '!' OR c.code LIKE ? ESCAPE '!')";
    $params = [$like, $like, $like, $like];
}
if ($statusFilter !== '') {
    $from .= ' AND u.status=?';
    $params[] = (int) $statusFilter;
}
if ($resetFilter !== '') {
    $from .= ' AND u.reset_requested=?';
    $params[] = (int) $resetFilter;
}
$count = one('SELECT COUNT(*) AS total'.$from, $params);
$total = (int) ($count['total'] ?? 0);
$pages = max(1, (int) ceil($total / 15));
$page = min($page, $pages);
$users = many(
    'SELECT u.id,u.name,u.email,u.status,u.reset_requested,u.created_at,c.name company_name,c.code company_code
     '.$from.' ORDER BY u.created_at DESC,u.id DESC LIMIT 15 OFFSET '.(($page - 1) * 15),
    $params
);
$paginationUrl = static function (int $targetPage) use ($search, $statusFilter, $resetFilter): string {
    return url('admin/users').'&'.http_build_query([
        'q' => $search,
        'status' => $statusFilter,
        'reset' => $resetFilter,
        'p' => $targetPage,
    ]);
};
require ROOT.'/app/views/layouts/header.php';
require ROOT.'/app/views/admin/users.php';
require ROOT.'/app/views/layouts/footer.php';
