<?php
$pdo = db();
$companyId = companyId();
$employeeId = employeeId();
$errors = [];
$success = flash('success');
$employee = one(
    'SELECT e.employee_code,e.first_name,e.last_name,e.work_email,e.job_title,e.personal_email,
            e.phone,e.address,e.birth_date AS date_of_birth,e.gender,e.password_hash,e.avatar,
            e.employment_type,e.employment_status,e.hire_date,e.resignation_date,
            c.name AS company_name,d.name AS department_name,
            CONCAT(m.last_name," ",m.first_name) AS manager_name
     FROM employees e
     JOIN companies c ON c.id=e.company_id
     LEFT JOIN departments d ON d.id=e.department_id AND d.company_id=e.company_id
     LEFT JOIN employees m ON m.id=e.manager_id AND m.company_id=e.company_id
     WHERE e.id=? AND e.company_id=? AND e.employment_status<>"resigned"',
    [$employeeId, $companyId]
);
if (!$employee) {
    http_response_code(404);
    exit('Không tìm thấy hồ sơ nhân viên đang hoạt động.');
}
$employeeSkillsQuery = $pdo->prepare(
    'SELECT s.name FROM employee_skills es
     JOIN skills s ON s.id=es.skill_id
     WHERE es.employee_id=? ORDER BY s.name'
);
$employeeSkillsQuery->execute([$employeeId]);
$employeeSkills = $employeeSkillsQuery->fetchAll(PDO::FETCH_COLUMN);

if ($method === 'POST') {
    $personalEmail = strtolower(trim(postValue('personal_email')));
    $phone = trim(postValue('phone'));
    $address = trim(postValue('address'));
    $dateOfBirth = postValue('date_of_birth');
    $gender = postValue('gender');
    $currentPassword = postValue('current_password');
    $newPassword = postValue('new_password');
    $passwordConfirm = postValue('password_confirm');
    $newAvatar = null;
    if ($personalEmail !== '' && (!filter_var($personalEmail, FILTER_VALIDATE_EMAIL) || strlen($personalEmail) > 190)) {
        $errors[] = 'Email cá nhân không hợp lệ.';
    }
    if (mb_strlen($phone) > 40 || mb_strlen($address) > 255) {
        $errors[] = 'Số điện thoại tối đa 40 ký tự, địa chỉ tối đa 255 ký tự.';
    }
    $dateValid = $dateOfBirth === '';
    if ($dateOfBirth !== '') {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $dateOfBirth);
        $dateValid = $date !== false && $date->format('Y-m-d') === $dateOfBirth && $dateOfBirth < date('Y-m-d');
    }
    if (!$dateValid) {
        $errors[] = 'Ngày sinh phải là ngày hợp lệ trong quá khứ.';
    }
    if (!in_array($gender, ['female', 'male', 'other', 'unspecified'], true)) {
        $errors[] = 'Giới tính không hợp lệ.';
    }
    $changePassword = $currentPassword !== '' || $newPassword !== '' || $passwordConfirm !== '';
    if ($changePassword) {
        if (!$employee['password_hash'] || !password_verify($currentPassword, $employee['password_hash'])) {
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
        $pdo->beginTransaction();
        try {
            $update = $pdo->prepare(
                'UPDATE employees SET personal_email=?,phone=?,address=?,birth_date=?,gender=?,avatar=?
                 WHERE id=? AND company_id=?'
            );
            $update->execute([
                $personalEmail ?: null, $phone ?: null, $address ?: null, $dateOfBirth ?: null,
                $gender, $newAvatar ?? $employee['avatar'], $employeeId, $companyId,
            ]);
            if ($changePassword) {
                $pdo->prepare('UPDATE employees SET password_hash=? WHERE id=? AND company_id=?')
                    ->execute([password_hash($newPassword, PASSWORD_DEFAULT), $employeeId, $companyId]);
            }
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($newAvatar !== null) {
                deleteAvatar($newAvatar);
            }
            throw $exception;
        }
        if ($newAvatar !== null) {
            deleteAvatar($employee['avatar']);
        }
        if ($changePassword) {
            session_regenerate_id(true);
        }
        flash('success', $changePassword ? 'Đã cập nhật hồ sơ và mật khẩu.' : 'Đã cập nhật thông tin cá nhân.');
        redirect('index.php?action=employee/profile');
    }
    $employee['personal_email'] = $personalEmail;
    $employee['phone'] = $phone;
    $employee['address'] = $address;
    $employee['date_of_birth'] = $dateOfBirth;
    $employee['gender'] = $gender;
}
require ROOT.'/app/views/layouts/header.php';
require ROOT.'/app/views/employee/profile.php';
require ROOT.'/app/views/layouts/footer.php';
