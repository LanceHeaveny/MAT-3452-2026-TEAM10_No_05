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

$search = trim((string) ($_GET['q'] ?? ''));
$params = [];
$where = '';
if ($search !== '') {
    $where = 'WHERE u.name LIKE ? OR u.email LIKE ? OR c.name LIKE ? OR c.code LIKE ?';
    $like = '%'.$search.'%';
    $params = [$like, $like, $like, $like];
}
$users = many(
    'SELECT u.id,u.name,u.email,u.status,u.reset_requested,u.created_at,c.name company_name,c.code company_code
     FROM users u JOIN companies c ON c.id=u.company_id '.$where.'
     ORDER BY u.created_at DESC,u.id DESC',
    $params
);
require ROOT.'/app/views/layouts/header.php';
require ROOT.'/app/views/admin/users.php';
require ROOT.'/app/views/layouts/footer.php';
