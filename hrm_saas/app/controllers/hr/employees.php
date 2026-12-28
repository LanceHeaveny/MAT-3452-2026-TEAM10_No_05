<?php

require_hr();
$pdo = db();
$companyId = company_id();
$errors = [];
$employee = null;
$action = $_GET['action'] ?? '';
$employeeId = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT) ?: 0;
$routeAction = $action;
$routeEmployeeId = $employeeId;

$departmentsQuery = $pdo->prepare('SELECT id, name, code FROM departments WHERE company_id = :company_id ORDER BY name');
$departmentsQuery->execute(['company_id' => $companyId]);
$departments = $departmentsQuery->fetchAll();
$departmentNames = array_column($departments, 'name', 'id');
$skillsQuery = $pdo->query('SELECT id, name FROM skills ORDER BY name');
$skills = $skillsQuery->fetchAll();
$selectedSkillIds = [];
$finalCreate = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    if ($postAction === 'confirm_create') {
        $pending = $_SESSION['hr_employee_creation'] ?? null;
        $confirmationNonce = is_string($_POST['confirmation_nonce'] ?? null)
            ? $_POST['confirmation_nonce']
            : '';
        if (!is_array($pending) || ($pending['company_id'] ?? null) !== $companyId
            || !is_int($pending['expires_at'] ?? null) || $pending['expires_at'] <= time()
            || !is_string($pending['nonce'] ?? null) || !hash_equals($pending['nonce'], $confirmationNonce)
            || !is_array($pending['employee'] ?? null) || !is_array($pending['skill_ids'] ?? null)) {
            unset($_SESSION['hr_employee_creation']);
            $errors[] = 'Phiên xác nhận đã hết hạn. Vui lòng nhập lại hồ sơ.';
            $action = 'add';
            $postAction = 'invalid_confirm';
        } else {
            $_POST = array_merge($_POST, $pending['employee']);
            $_POST['id'] = '';
            $_POST['action'] = 'save';
            $_POST['skill_ids'] = $pending['skill_ids'];
            $postAction = 'save';
            $finalCreate = true;
        }
    }
    if ($postAction === 'save' && !$finalCreate && $routeAction === 'add') {
        unset($_SESSION['hr_employee_creation']);
    }
    $employeeId = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT) ?: 0;

    if ($postAction === 'save') {
        if (!in_array($routeAction, ['add', 'edit'], true)
            || ($routeAction === 'edit' && ($employeeId < 1 || $employeeId !== $routeEmployeeId))
            || ($routeAction === 'add' && $employeeId !== 0)) {
            http_response_code(400);
            exit('Thông tin hồ sơ gửi lên không khớp với trang hiện tại.');
        }
        $employee = [
            'id' => $employeeId ?: null,
            'employee_code' => strtoupper(trim((string) ($_POST['employee_code'] ?? ''))),
            'first_name' => trim((string) ($_POST['first_name'] ?? '')),
            'last_name' => trim((string) ($_POST['last_name'] ?? '')),
            'work_email' => strtolower(trim((string) ($_POST['work_email'] ?? ''))),
            'personal_email' => strtolower(trim((string) ($_POST['personal_email'] ?? ''))),
            'phone' => trim((string) ($_POST['phone'] ?? '')),
            'address' => trim((string) ($_POST['address'] ?? '')),
            'date_of_birth' => trim((string) ($_POST['date_of_birth'] ?? '')),
            'gender' => $_POST['gender'] ?? 'unspecified',
            'job_title' => trim((string) ($_POST['job_title'] ?? '')),
            'employment_type' => $_POST['employment_type'] ?? 'full_time',
            'employment_status' => $_POST['employment_status'] ?? 'probation',
            'hire_date' => trim((string) ($_POST['hire_date'] ?? '')),
            'department_id' => filter_var($_POST['department_id'] ?? '', FILTER_VALIDATE_INT) ?: null,
            'manager_id' => filter_var($_POST['manager_id'] ?? '', FILTER_VALIDATE_INT) ?: null,
            'notes' => trim((string) ($_POST['notes'] ?? '')),
        ];
        $skillInput = $_POST['skill_ids'] ?? [];
        if (!is_array($skillInput)) {
            $errors[] = 'Danh sách kỹ năng không hợp lệ.';
        } else {
            foreach ($skillInput as $rawSkillId) {
                if (!is_string($rawSkillId) && !is_int($rawSkillId)) {
                    $errors[] = 'Danh sách kỹ năng không hợp lệ.';
                    break;
                }
                $skillId = filter_var($rawSkillId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($skillId === false) {
                    $errors[] = 'Danh sách kỹ năng không hợp lệ.';
                    break;
                }
                $selectedSkillIds[] = (int) $skillId;
            }
            $selectedSkillIds = array_values(array_unique($selectedSkillIds));
        }
        if (!$errors && $selectedSkillIds) {
            $placeholders = implode(',', array_fill(0, count($selectedSkillIds), '?'));
            $skillCheck = $pdo->prepare('SELECT COUNT(*) FROM skills WHERE id IN ('.$placeholders.')');
            $skillCheck->execute($selectedSkillIds);
            if ((int) $skillCheck->fetchColumn() !== count($selectedSkillIds)) {
                $errors[] = 'Một hoặc nhiều kỹ năng không tồn tại.';
            }
        }

        if ($employee['employee_code'] === '' || !preg_match('/^[A-Z0-9_-]{2,30}$/', $employee['employee_code'])) {
            $errors[] = 'Mã nhân viên phải dài 2-30 ký tự, chỉ gồm chữ, số, gạch ngang hoặc gạch dưới.';
        }
        foreach (['first_name' => ['Tên', 80], 'last_name' => ['Họ', 80], 'job_title' => ['Chức danh', 120]] as $field => [$label, $maximum]) {
            if ($employee[$field] === '' || mb_strlen($employee[$field]) > $maximum) {
                $errors[] = "{$label} là bắt buộc và không quá {$maximum} ký tự.";
            }
        }
        if (!filter_var($employee['work_email'], FILTER_VALIDATE_EMAIL) || mb_strlen($employee['work_email']) > 190) {
            $errors[] = 'Email công việc không hợp lệ.';
        }
        if ($employee['personal_email'] !== '' && (!filter_var($employee['personal_email'], FILTER_VALIDATE_EMAIL) || mb_strlen($employee['personal_email']) > 190)) {
            $errors[] = 'Email cá nhân không hợp lệ.';
        }
        if (mb_strlen($employee['phone']) > 40 || mb_strlen($employee['address']) > 255) {
            $errors[] = 'Số điện thoại tối đa 40 ký tự, địa chỉ tối đa 255 ký tự.';
        }
        if (!in_array($employee['gender'], ['female', 'male', 'other', 'unspecified'], true)) {
            $errors[] = 'Giới tính không hợp lệ.';
        }
        if (!in_array($employee['employment_type'], ['full_time', 'part_time', 'contractor', 'intern'], true)) {
            $errors[] = 'Loại hình làm việc không hợp lệ.';
        }
        if (!in_array($employee['employment_status'], ['probation', 'active', 'on_leave'], true)) {
            $errors[] = 'Trạng thái nhân viên không hợp lệ.';
        }

        $validDate = static function (string $value): bool {
            $date = DateTime::createFromFormat('!Y-m-d', $value);
            return $date !== false && $date->format('Y-m-d') === $value;
        };
        if (!$validDate($employee['hire_date'])) {
            $errors[] = 'Ngày nhận việc không hợp lệ.';
        }
        if ($employee['date_of_birth'] !== '' && !$validDate($employee['date_of_birth'])) {
            $errors[] = 'Ngày sinh không hợp lệ.';
        }
        if ($employee['date_of_birth'] !== '' && $validDate($employee['date_of_birth']) && $employee['date_of_birth'] >= date('Y-m-d')) {
            $errors[] = 'Ngày sinh phải nằm trong quá khứ.';
        }
        if ($employee['date_of_birth'] !== '' && $employee['hire_date'] !== '' && $validDate($employee['date_of_birth']) && $validDate($employee['hire_date']) && $employee['date_of_birth'] > $employee['hire_date']) {
            $errors[] = 'Ngày sinh phải trước ngày nhận việc.';
        }

        if ($employee['department_id'] !== null) {
            $departmentCheck = $pdo->prepare('SELECT id FROM departments WHERE id = :id AND company_id = :company_id');
            $departmentCheck->execute(['id' => $employee['department_id'], 'company_id' => $companyId]);
            if (!$departmentCheck->fetchColumn()) {
                $errors[] = 'Phòng ban đã chọn không tồn tại.';
            }
        }

        $originalStatus = null;
        if ($employeeId > 0) {
            $currentQuery = $pdo->prepare('SELECT employment_status FROM employees WHERE id = :id AND company_id = :company_id');
            $currentQuery->execute(['id' => $employeeId, 'company_id' => $companyId]);
            $originalStatus = $currentQuery->fetchColumn();
            if ($originalStatus === false) {
                $errors[] = 'Không tìm thấy nhân viên cần cập nhật.';
            } elseif ($originalStatus === 'resigned') {
                $errors[] = 'Nhân viên đã nghỉ việc. Hãy dùng chức năng tiếp nhận lại để khôi phục hồ sơ.';
            }
        }

        if ($employee['manager_id'] !== null) {
            $managerQuery = $pdo->prepare(
                'SELECT id, manager_id FROM employees
                 WHERE id = :id AND company_id = :company_id
                   AND employment_status <> :resigned'
            );
            $managerQuery->execute([
                'id' => $employee['manager_id'],
                'company_id' => $companyId,
                'resigned' => 'resigned',
            ]);
            $manager = $managerQuery->fetch();
            if (!$manager || (int) $manager['id'] === $employeeId) {
                $errors[] = 'Quản lý trực tiếp không hợp lệ.';
            } else {
                $managerId = (int) $manager['id'];
                $seenManagers = [];
                while ($managerId > 0) {
                    if ($managerId === $employeeId) {
                        $errors[] = 'Không thể tạo vòng lặp trong tuyến quản lý.';
                        break;
                    }
                    if (isset($seenManagers[$managerId])) {
                        $errors[] = 'Tuyến quản lý hiện có vòng lặp; hãy sửa dữ liệu quản lý trước.';
                        break;
                    }
                    $seenManagers[$managerId] = true;
                    $managerChain = $pdo->prepare(
                        'SELECT manager_id FROM employees WHERE id = :id AND company_id = :company_id'
                    );
                    $managerChain->execute(['id' => $managerId, 'company_id' => $companyId]);
                    $nextManager = $managerChain->fetchColumn();
                    $managerId = $nextManager ? (int) $nextManager : 0;
                }
            }
        }

        if (!$errors) {
            $duplicate = $pdo->prepare(
                'SELECT id FROM employees WHERE company_id = :company_id
                 AND (employee_code = :code OR work_email = :email) AND id <> :id'
            );
            $duplicate->execute([
                'company_id' => $companyId,
                'code' => $employee['employee_code'],
                'email' => $employee['work_email'],
                'id' => $employeeId,
            ]);
            if ($duplicate->fetchColumn()) {
                $errors[] = 'Mã nhân viên hoặc email công việc đã được sử dụng.';
            }
        }

        if (!$errors && $employeeId === 0 && !$finalCreate) {
            $nonce = bin2hex(random_bytes(16));
            $_SESSION['hr_employee_creation'] = [
                'company_id' => $companyId,
                'employee' => $employee,
                'skill_ids' => $selectedSkillIds,
                'nonce' => $nonce,
                'expires_at' => time() + 900,
            ];
            require dirname(__DIR__, 2) . '/views/hr/employee_confirm.php';
            exit;
        }

        if (!$errors) {
            $invitationToken = $employeeId === 0 ? bin2hex(random_bytes(32)) : null;
            $savedEmployeeId = $employeeId;
            $values = [
                'company_id' => $companyId,
                'department_id' => $employee['department_id'],
                'manager_id' => $employee['manager_id'],
                'employee_code' => $employee['employee_code'],
                'code' => $employee['employee_code'],
                'first_name' => $employee['first_name'],
                'last_name' => $employee['last_name'],
                'name' => trim($employee['first_name'].' '.$employee['last_name']),
                'work_email' => $employee['work_email'],
                'email' => $employee['work_email'],
                'personal_email' => $employee['personal_email'] ?: null,
                'phone' => $employee['phone'] ?: null,
                'address' => $employee['address'] ?: null,
                'birth_date' => $employee['date_of_birth'] ?: null,
                'gender' => $employee['gender'],
                'job_title' => $employee['job_title'],
                'employment_type' => $employee['employment_type'],
                'employment_status' => $employee['employment_status'],
                'hire_date' => $employee['hire_date'],
                'hired_at' => $employee['hire_date'],
                'status' => $employee['employment_status'] === 'resigned' ? 2 : 1,
                'notes' => $employee['notes'] ?: null,
            ];
            try {
                $pdo->beginTransaction();
                if ($employeeId > 0) {
                    $statement = $pdo->prepare(
                        'UPDATE employees SET department_id = :department_id, manager_id = :manager_id,
                         employee_code = :employee_code, code = :code, first_name = :first_name, last_name = :last_name,
                         name = :name, work_email = :work_email, email = :email, personal_email = :personal_email, phone = :phone,
                         address = :address, birth_date = :birth_date, gender = :gender,
                         job_title = :job_title, employment_type = :employment_type,
                         employment_status = :employment_status, hire_date = :hire_date, hired_at = :hired_at,
                         status = :status, notes = :notes
                         WHERE id = :id AND company_id = :company_id'
                    );
                    $values['id'] = $employeeId;
                    $statement->execute($values);
                    if ($originalStatus !== $employee['employment_status']) {
                        record_employee_status(
                            $pdo,
                            $companyId,
                            $employeeId,
                            (string) $originalStatus,
                            $employee['employment_status'],
                            date('Y-m-d'),
                            'Cập nhật trạng thái nhân viên'
                        );
                    }
                    $successMessage = 'Đã cập nhật hồ sơ nhân viên.';
                } else {
                    $statement = $pdo->prepare(
                        'INSERT INTO employees
                         (company_id, department_id, manager_id, employee_code, code, first_name, last_name, name,
                          work_email, email, personal_email, phone, address, birth_date, gender, job_title,
                          employment_type, employment_status, hire_date, hired_at, status, notes,
                          password_token_hash, password_expires_at)
                         VALUES (:company_id, :department_id, :manager_id, :employee_code, :code, :first_name,
                          :last_name, :name, :work_email, :email, :personal_email, :phone, :address, :birth_date,
                          :gender, :job_title, :employment_type, :employment_status, :hire_date, :hired_at,
                          :status, :notes, :password_token_hash, DATE_ADD(NOW(), INTERVAL 7 DAY))'
                    );
                    $values['password_token_hash'] = hash('sha256', $invitationToken);
                    $statement->execute($values);
                    $savedEmployeeId = (int) $pdo->lastInsertId();
                    record_employee_status(
                        $pdo,
                        $companyId,
                        $savedEmployeeId,
                        null,
                        $employee['employment_status'],
                        $employee['hire_date'],
                        'Tạo hồ sơ nhân viên'
                    );
                    $successMessage = 'Đã tạo hồ sơ nhân viên.';
                }
                $pdo->prepare('DELETE FROM employee_skills WHERE employee_id = ?')
                    ->execute([$savedEmployeeId]);
                if ($selectedSkillIds) {
                    $skillInsert = $pdo->prepare(
                        'INSERT INTO employee_skills (employee_id, skill_id) VALUES (?, ?)'
                    );
                    foreach ($selectedSkillIds as $skillId) {
                        $skillInsert->execute([$savedEmployeeId, $skillId]);
                    }
                }
                $pdo->commit();
                if ($employeeId === 0) {
                    unset($_SESSION['hr_employee_creation']);
                }
                if ($employeeId === 0) {
                    sendInvitation($employee['work_email'], $me['company_code'], $invitationToken);
                }
                flash('success', $successMessage);
                redirect('?page=hr/employees');
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($exception->getCode() !== '23000') {
                    throw $exception;
                }
                $errors[] = 'Mã nhân viên hoặc email công việc đã tồn tại.';
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }
        }

        $action = $employeeId > 0 ? 'edit' : 'add';
        if ($finalCreate && $errors) {
            unset($_SESSION['hr_employee_creation']);
        }
    } elseif ($postAction === 'invalid_confirm') {
        $action = 'add';
    } elseif ($postAction === 'resign') {
        if ($routeAction !== 'profile' || $employeeId !== $routeEmployeeId) {
            http_response_code(400);
            exit('Thông tin hồ sơ gửi lên không khớp với trang hiện tại.');
        }
        $date = trim((string) ($_POST['resignation_date'] ?? ''));
        $validDate = DateTime::createFromFormat('!Y-m-d', $date);
        $currentQuery = $pdo->prepare(
            'SELECT hire_date, employment_status FROM employees WHERE id = :id AND company_id = :company_id'
        );
        $currentQuery->execute(['id' => $employeeId, 'company_id' => $companyId]);
        $current = $currentQuery->fetch();
        if (!$current) {
            $errors[] = 'Không tìm thấy nhân viên.';
        } elseif ($current['employment_status'] === 'resigned') {
            $errors[] = 'Nhân viên này đã được ghi nhận nghỉ việc.';
        } elseif (!$validDate || $validDate->format('Y-m-d') !== $date || $date < $current['hire_date'] || $date > date('Y-m-d')) {
            $errors[] = 'Ngày nghỉ việc phải nằm trong khoảng từ ngày nhận việc đến hôm nay.';
        } else {
            $pdo->beginTransaction();
            try {
                $terminate = $pdo->prepare(
                    'UPDATE employees SET employment_status = :status, resignation_date = :date, status = 2
                     WHERE id = :id AND company_id = :company_id'
                );
                $terminate->execute([
                    'status' => 'resigned',
                    'date' => $date,
                    'id' => $employeeId,
                    'company_id' => $companyId,
                ]);
                record_employee_status(
                    $pdo,
                    $companyId,
                    $employeeId,
                    $current['employment_status'],
                    'resigned',
                    $date,
                    'Ghi nhận nghỉ việc'
                );
                $pdo->commit();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }
            flash('success', 'Đã lưu ngày nghỉ việc. Hồ sơ được giữ lại để tra cứu lịch sử.');
            redirect('?page=hr/employees&action=profile&id=' . $employeeId);
        }
        $action = 'profile';
    } elseif ($postAction === 'reset_password') {
        if ($routeAction !== 'profile' || $employeeId < 1 || $employeeId !== $routeEmployeeId) {
            http_response_code(400);
            exit('Thông tin hồ sơ gửi lên không khớp với trang hiện tại.');
        }
        $resetEmployee = $pdo->prepare(
            'SELECT work_email FROM employees
             WHERE id = :id AND company_id = :company_id AND employment_status <> :resigned'
        );
        $resetEmployee->execute([
            'id' => $employeeId,
            'company_id' => $companyId,
            'resigned' => 'resigned',
        ]);
        $employeeAccount = $resetEmployee->fetch();
        if (!$employeeAccount) {
            $errors[] = 'Không thể gửi liên kết cho nhân viên đã nghỉ việc hoặc không tồn tại.';
            $action = 'profile';
        } else {
            $token = bin2hex(random_bytes(32));
            $reset = $pdo->prepare(
                'UPDATE employees SET password_token_hash = ?, password_expires_at = DATE_ADD(NOW(), INTERVAL 7 DAY)
                 WHERE id = ? AND company_id = ? AND employment_status <> ?'
            );
            $reset->execute([hash('sha256', $token), $employeeId, $companyId, 'resigned']);
            if ($reset->rowCount() !== 1) {
                $errors[] = 'Không thể cấp liên kết thiết lập mật khẩu.';
                $action = 'profile';
            } else {
                sendEmployeePasswordReset($employeeAccount['work_email'], $me['company_code'], $token);
                flash('success', 'Đã gửi liên kết thiết lập mật khẩu tới email công việc của nhân viên.');
                redirect('?page=hr/employees&action=profile&id=' . $employeeId);
            }
        }
    } elseif ($postAction === 'rehire') {
        if ($routeAction !== 'profile' || $employeeId !== $routeEmployeeId) {
            http_response_code(400);
            exit('Thông tin hồ sơ gửi lên không khớp với trang hiện tại.');
        }
        $pdo->beginTransaction();
        try {
            $restore = $pdo->prepare(
                'UPDATE employees SET employment_status = :status, resignation_date = NULL, status = 1
                 WHERE id = :id AND company_id = :company_id AND employment_status = :resigned'
            );
            $restore->execute([
                'status' => 'probation',
                'id' => $employeeId,
                'company_id' => $companyId,
                'resigned' => 'resigned',
            ]);
            if ($restore->rowCount() !== 1) {
                $pdo->rollBack();
                $errors[] = 'Không thể tiếp nhận lại hồ sơ này.';
                $action = 'profile';
            } else {
                record_employee_status(
                    $pdo,
                    $companyId,
                    $employeeId,
                    'resigned',
                    'probation',
                    date('Y-m-d'),
                    'Tiếp nhận lại nhân viên'
                );
                $pdo->commit();
                flash('success', 'Đã tiếp nhận lại nhân viên với trạng thái thử việc.');
                redirect('?page=hr/employees&action=profile&id=' . $employeeId);
            }
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    } else {
        http_response_code(400);
        exit('Thao tác không hợp lệ.');
    }
}

if ($action === 'add' || $action === 'edit') {
    if ($action === 'add' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
        $pending = $_SESSION['hr_employee_creation'] ?? null;
        if (is_array($pending) && ($pending['company_id'] ?? null) === $companyId
            && is_int($pending['expires_at'] ?? null) && $pending['expires_at'] > time()
            && is_array($pending['employee'] ?? null) && is_array($pending['skill_ids'] ?? null)) {
            $employee = $pending['employee'];
            $selectedSkillIds = array_map('intval', $pending['skill_ids']);
        } elseif ($pending !== null) {
            unset($_SESSION['hr_employee_creation']);
        }
    }
    if ($employee === null && $action === 'edit') {
        $employeeQuery = $pdo->prepare('SELECT * FROM employees WHERE id = :id AND company_id = :company_id');
        $employeeQuery->execute(['id' => $employeeId, 'company_id' => $companyId]);
        $employee = $employeeQuery->fetch() ?: null;
        if ($employee) {
            $employee['date_of_birth'] = $employee['birth_date'] ?? null;
        }
    }
    if ($action === 'edit' && !$employee) {
        http_response_code(404);
        exit('Không tìm thấy hồ sơ nhân viên.');
    }
    if ($action === 'edit' && $employee && $_SERVER['REQUEST_METHOD'] !== 'POST') {
        $employeeSkillsQuery = $pdo->prepare(
            'SELECT skill_id FROM employee_skills WHERE employee_id = :employee_id ORDER BY skill_id'
        );
        $employeeSkillsQuery->execute(['employee_id' => $employeeId]);
        $selectedSkillIds = array_map('intval', $employeeSkillsQuery->fetchAll(PDO::FETCH_COLUMN));
    }
    $managersQuery = $pdo->prepare(
        'SELECT id, employee_code, first_name, last_name, job_title
         FROM employees WHERE company_id = :company_id AND employment_status <> :resigned
         ORDER BY first_name, last_name'
    );
    $managersQuery->execute(['company_id' => $companyId, 'resigned' => 'resigned']);
    $managers = $managersQuery->fetchAll();
    $formView = $action === 'add' ? 'employee_add.php' : 'employee_edit.php';
    require dirname(__DIR__, 2) . '/views/hr/' . $formView;
    exit;
}

if ($action === 'profile') {
    $profileQuery = $pdo->prepare(
        'SELECT e.*, d.name AS department_name, d.code AS department_code,
                CONCAT(m.first_name, " ", m.last_name) AS manager_name
         FROM employees e
         LEFT JOIN departments d ON d.id = e.department_id AND d.company_id = e.company_id
         LEFT JOIN employees m ON m.id = e.manager_id AND m.company_id = e.company_id
         WHERE e.id = :id AND e.company_id = :company_id'
    );
    $profileQuery->execute(['id' => $employeeId, 'company_id' => $companyId]);
    $employee = $profileQuery->fetch() ?: null;
    if (!$employee) {
        http_response_code(404);
        exit('Không tìm thấy hồ sơ nhân viên.');
    }
    $success = flash('success');
    $historyQuery = $pdo->prepare(
        'SELECT previous_status, new_status, effective_date, note, changed_at
         FROM employee_status_history
         WHERE company_id = :company_id AND employee_id = :employee_id
         ORDER BY effective_date DESC, id DESC'
    );
    $historyQuery->execute(['company_id' => $companyId, 'employee_id' => $employeeId]);
    $statusHistory = $historyQuery->fetchAll();
    require dirname(__DIR__, 2) . '/views/hr/employee_profile.php';
    exit;
}

if ($action === 'org') {
    $orgQuery = $pdo->prepare(
        'SELECT e.id, e.manager_id, e.employee_code, e.first_name, e.last_name, e.job_title,
                e.employment_status, d.name AS department_name
         FROM employees e
         LEFT JOIN departments d ON d.id = e.department_id AND d.company_id = e.company_id
         WHERE e.company_id = :company_id AND e.employment_status <> :resigned
         ORDER BY e.last_name, e.first_name'
    );
    $orgQuery->execute(['company_id' => $companyId, 'resigned' => 'resigned']);
    $orgEmployees = $orgQuery->fetchAll();
    require dirname(__DIR__, 2) . '/views/hr/employee_org.php';
    exit;
}

$search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$statusFilter = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
$departmentInput = is_string($_GET['department'] ?? null) ? $_GET['department'] : '';
$departmentFilter = filter_var($departmentInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$skillInput = is_string($_GET['skill'] ?? null) ? $_GET['skill'] : '';
$skillFilter = filter_var($skillInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$where = ['e.company_id = :company_id'];
$params = ['company_id' => $companyId];
if ($search !== '') {
    $where[] = '(e.employee_code LIKE :code_query OR e.first_name LIKE :first_query
        OR e.last_name LIKE :last_query OR e.work_email LIKE :email_query OR e.job_title LIKE :title_query)';
    $like = '%' . $search . '%';
    $params['code_query'] = $like;
    $params['first_query'] = $like;
    $params['last_query'] = $like;
    $params['email_query'] = $like;
    $params['title_query'] = $like;
}
if (in_array($statusFilter, ['probation', 'active', 'on_leave', 'resigned'], true)) {
    $where[] = 'e.employment_status = :status';
    $params['status'] = $statusFilter;
}
if ($departmentFilter > 0) {
    $where[] = 'e.department_id = :department';
    $params['department'] = $departmentFilter;
}
if ($skillFilter > 0) {
    $where[] = 'EXISTS (
        SELECT 1 FROM employee_skills es
        WHERE es.employee_id = e.id AND es.skill_id = :skill_id
    )';
    $params['skill_id'] = $skillFilter;
}
$listQuery = $pdo->prepare(
    'SELECT e.id, e.employee_code, e.first_name, e.last_name, e.work_email, e.job_title,
            e.employment_status, e.hire_date, e.avatar, d.name AS department_name,
            (SELECT GROUP_CONCAT(s.name ORDER BY s.name SEPARATOR ", ")
             FROM employee_skills es
             JOIN skills s ON s.id = es.skill_id
             WHERE es.employee_id = e.id) AS skill_names
     FROM employees e
     LEFT JOIN departments d ON d.id = e.department_id AND d.company_id = e.company_id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY CASE WHEN e.employment_status = "resigned" THEN 1 ELSE 0 END,
              e.last_name, e.first_name'
);
$listQuery->execute($params);
$employees = $listQuery->fetchAll();
$success = flash('success');
require dirname(__DIR__, 2) . '/views/hr/employee_list.php';
