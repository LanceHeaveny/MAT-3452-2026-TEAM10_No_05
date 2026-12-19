<?php
$pdo = db();
$account = $_SESSION['user'];
$companyId = companyId();
$errors = [];
$success = flash('success');
$profile = one(
    'SELECT name,email,phone,avatar FROM users WHERE id=? AND company_id=? AND status=1',
    [(int) $account['id'], $companyId]
);
if (!$profile) {
    http_response_code(404);
    exit('Không tìm thấy tài khoản HR.');
}

if ($method === 'POST') {
    $name = trim(postValue('name'));
    $phone = trim(postValue('phone'));
    $newAvatar = null;
    if ($name === '' || mb_strlen($name) > 120) {
        $errors[] = 'Họ tên là bắt buộc và tối đa 120 ký tự.';
    }
    if (mb_strlen($phone) > 25) {
        $errors[] = 'Số điện thoại tối đa 25 ký tự.';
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
            $update = $pdo->prepare('UPDATE users SET name=?,phone=?,avatar=? WHERE id=? AND company_id=? AND status=1');
            $update->execute([
                $name,
                $phone ?: null,
                $newAvatar ?? $profile['avatar'],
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
        flash('success', 'Đã cập nhật hồ sơ cá nhân.');
        redirect('?page=hr/profile');
    }
    $profile['name'] = $name;
    $profile['phone'] = $phone;
}
require ROOT.'/app/views/layouts/header.php';
require ROOT.'/app/views/hr/profile.php';
require ROOT.'/app/views/layouts/footer.php';
