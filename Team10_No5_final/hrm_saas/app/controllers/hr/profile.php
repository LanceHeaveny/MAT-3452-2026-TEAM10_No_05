<?php
$pdo = db();
$account = $_SESSION['user'];
$companyId = companyId();
$errors = [];
$success = flash('success');
$profile = one(
    'SELECT name,email,phone,avatar,password_hash FROM users WHERE id=? AND company_id=? AND status=1',
    [(int) $account['id'], $companyId]
);
if (!$profile) {
    http_response_code(404);
    exit('Không tìm thấy tài khoản HR.');
}

if ($method === 'POST') {
    $name = trim(postValue('name'));
    $phone = trim(postValue('phone'));
    $currentPassword = postValue('current_password');
    $newPassword = postValue('new_password');
    $passwordConfirm = postValue('password_confirm');
    $changePassword = $currentPassword !== '' || $newPassword !== '' || $passwordConfirm !== '';
    $newAvatar = null;
    if ($name === '' || mb_strlen($name) > 120) {
        $errors[] = 'Họ tên là bắt buộc và tối đa 120 ký tự.';
    }
    if (mb_strlen($phone) > 25) {
        $errors[] = 'Số điện thoại tối đa 25 ký tự.';
    }
    if ($changePassword) {
        if (!password_verify($currentPassword, $profile['password_hash'])) {
            $errors[] = 'Mật khẩu hiện tại không chính xác.';
        }
        if (strlen($newPassword) < 12 || strlen($newPassword) > 72 || str_contains($newPassword, "\0")) {
            $errors[] = 'Mật khẩu mới phải có ít nhất 12 ký tự và tối đa 72 byte.';
        }
        if (!hash_equals($newPassword, $passwordConfirm)) {
            $errors[] = 'Mật khẩu xác nhận không khớp.';
        }
    }
    $avatarFile = $_FILES['avatar'] ?? null;
    if (!$errors && is_array($avatarFile) && ($avatarFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        try {
            $newAvatar = uploadAvatar($avatarFile);
        } catch (InvalidArgumentException $exception) {
            $errors[] = $exception->getMessage();
        }
    }
    if (!$errors) {
        try {
            $update = $pdo->prepare(
                'UPDATE users SET name=?,phone=?,avatar=?,password_hash=? WHERE id=? AND company_id=? AND status=1'
            );
            $update->execute([
                $name,
                $phone ?: null,
                $newAvatar ?? $profile['avatar'],
                $changePassword ? password_hash($newPassword, PASSWORD_DEFAULT) : $profile['password_hash'],
                (int) $account['id'],
                $companyId,
            ]);
        } catch (Throwable $exception) {
            if ($newAvatar !== null) {
                deleteAvatar($newAvatar);
            }
            throw $exception;
        }
        if ($newAvatar !== null) {
            deleteAvatar($profile['avatar']);
        }
        $_SESSION['user']['name'] = $name;
        $_SESSION['user']['avatar'] = $newAvatar ?? $profile['avatar'];
        if ($changePassword) {
            session_regenerate_id(true);
        }
        flash('success', $changePassword ? 'Đã cập nhật hồ sơ và mật khẩu.' : 'Đã cập nhật hồ sơ cá nhân.');
        redirect('?page=hr/profile');
    }
    $profile['name'] = $name;
    $profile['phone'] = $phone;
}
require ROOT.'/app/views/layouts/header.php';
require ROOT.'/app/views/hr/profile.php';
require ROOT.'/app/views/layouts/footer.php';
