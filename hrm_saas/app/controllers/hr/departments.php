<?php

require_hr();
$pdo = db();
$companyId = company_id();
$errors = [];
$editing = null;
$managerQuery = $pdo->prepare(
    'SELECT id, employee_code, first_name, last_name
     FROM employees
     WHERE company_id = :company_id AND status = 1 AND employment_status <> :resigned
     ORDER BY last_name, first_name'
);
$managerQuery->execute(['company_id' => $companyId, 'resigned' => 'resigned']);
$managers = $managerQuery->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT) ?: 0;
        $name = trim((string) ($_POST['name'] ?? ''));
        $code = strtoupper(trim((string) ($_POST['code'] ?? '')));
        $description = trim((string) ($_POST['description'] ?? ''));
        $parentId = filter_var($_POST['parent_id'] ?? '', FILTER_VALIDATE_INT) ?: null;
        $managerInput = $_POST['manager_id'] ?? '';
        $managerId = null;
        if ($managerInput !== '') {
            $managerId = (is_string($managerInput) || is_int($managerInput))
                ? filter_var($managerInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
                : false;
            if ($managerId === false) {
                $errors[] = 'Trưởng phòng đã chọn không hợp lệ.';
                $managerId = null;
            }
        }

        if ($name === '' || mb_strlen($name) > 120) {
            $errors[] = 'Tên phòng ban là bắt buộc và không quá 120 ký tự.';
        }
        if ($code === '' || !preg_match('/^[A-Z0-9_-]{2,30}$/', $code)) {
            $errors[] = 'Mã phòng ban phải dài 2-30 ký tự, chỉ gồm chữ, số, gạch ngang hoặc gạch dưới.';
        }
        if ($parentId !== null) {
            $parentQuery = $pdo->prepare(
                'SELECT id, parent_id FROM departments WHERE id = :id AND company_id = :company_id'
            );
            $parentQuery->execute(['id' => $parentId, 'company_id' => $companyId]);
            $parent = $parentQuery->fetch();
            if (!$parent || $parentId === $id) {
                $errors[] = 'Phòng ban cha không hợp lệ.';
            } elseif ($id > 0) {
                $ancestorId = $parentId;
                $seenAncestors = [];
                while ($ancestorId !== null) {
                    if ((int) $ancestorId === $id) {
                        $errors[] = 'Không thể chuyển phòng ban vào chính nhánh con của nó.';
                        break;
                    }
                    if (isset($seenAncestors[$ancestorId])) {
                        $errors[] = 'Cây phòng ban hiện có vòng lặp; hãy sửa dữ liệu trước.';
                        break;
                    }
                    $seenAncestors[$ancestorId] = true;
                    $ancestorQuery = $pdo->prepare(
                        'SELECT parent_id FROM departments WHERE id = :id AND company_id = :company_id'
                    );
                    $ancestorQuery->execute(['id' => $ancestorId, 'company_id' => $companyId]);
                    $ancestorId = $ancestorQuery->fetchColumn();
                    $ancestorId = $ancestorId === false ? null : (int) $ancestorId;
                }
            }
        }
        if ($managerId !== null) {
            $departmentManager = $pdo->prepare(
                'SELECT id FROM employees
                 WHERE id = :id AND company_id = :company_id AND status = 1
                   AND employment_status <> :resigned'
            );
            $departmentManager->execute([
                'id' => $managerId,
                'company_id' => $companyId,
                'resigned' => 'resigned',
            ]);
            if (!$departmentManager->fetchColumn()) {
                $errors[] = 'Trưởng phòng phải là nhân viên đang làm việc trong công ty.';
            }
        }
        if ($id > 0) {
            $exists = $pdo->prepare('SELECT id FROM departments WHERE id = :id AND company_id = :company_id');
            $exists->execute(['id' => $id, 'company_id' => $companyId]);
            if (!$exists->fetchColumn()) {
                $errors[] = 'Không tìm thấy phòng ban cần cập nhật.';
            }
        }

        if (!$errors) {
            $duplicate = $pdo->prepare(
                'SELECT id FROM departments WHERE company_id = :company_id AND code = :code AND id <> :id'
            );
            $duplicate->execute(['company_id' => $companyId, 'code' => $code, 'id' => $id]);
            if ($duplicate->fetchColumn()) {
                $errors[] = 'Mã phòng ban đã được sử dụng.';
            }
        }

        if (!$errors) {
            if ($id > 0) {
                $statement = $pdo->prepare(
                    'UPDATE departments SET parent_id = :parent_id, manager_id = :manager_id, name = :name, code = :code,
                     description = :description WHERE id = :id AND company_id = :company_id'
                );
                $statement->execute([
                    'parent_id' => $parentId,
                    'manager_id' => $managerId,
                    'name' => $name,
                    'code' => $code,
                    'description' => $description ?: null,
                    'id' => $id,
                    'company_id' => $companyId,
                ]);
                flash('success', 'Đã cập nhật phòng ban.');
            } else {
                $statement = $pdo->prepare(
                    'INSERT INTO departments (company_id, parent_id, manager_id, name, code, description)
                     VALUES (:company_id, :parent_id, :manager_id, :name, :code, :description)'
                );
                $statement->execute([
                    'company_id' => $companyId,
                    'parent_id' => $parentId,
                    'manager_id' => $managerId,
                    'name' => $name,
                    'code' => $code,
                    'description' => $description ?: null,
                ]);
                flash('success', 'Đã tạo phòng ban.');
            }
            redirect('?page=hr/departments');
        }

        $editing = [
            'id' => $id ?: null,
            'name' => $name,
            'code' => $code,
            'description' => $description,
            'parent_id' => $parentId,
            'manager_id' => $managerId,
        ];
    } elseif ($action === 'delete') {
        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT) ?: 0;
        if ($id < 1) {
            $errors[] = 'Phòng ban cần xóa không hợp lệ.';
        }
        $counts = $pdo->prepare(
            'SELECT
                (SELECT COUNT(*) FROM departments WHERE company_id = :child_company_id AND parent_id = :child_id) AS children,
                (SELECT COUNT(*) FROM employees WHERE company_id = :employee_company_id AND department_id = :employee_department_id) AS employees,
                (SELECT COUNT(*) FROM departments WHERE company_id = :manager_company_id AND manager_id = :manager_id) AS managers'
        );
        $references = null;
        if ($id > 0) {
            $counts->execute([
                'child_company_id' => $companyId,
                'child_id' => $id,
                'employee_company_id' => $companyId,
                'employee_department_id' => $id,
                'manager_company_id' => $companyId,
                'manager_id' => $id,
            ]);
            $references = $counts->fetch();
        }
        if (!$errors && (!$references || (int) $references['children'] > 0
            || (int) $references['employees'] > 0 || (int) $references['managers'] > 0)) {
            $errors[] = 'Chỉ có thể xóa phòng ban chưa có phòng ban con, nhân viên hoặc trưởng phòng.';
        } elseif (!$errors) {
            $delete = $pdo->prepare('DELETE FROM departments WHERE id = :id AND company_id = :company_id');
            $delete->execute(['id' => $id, 'company_id' => $companyId]);
            if ($delete->rowCount() === 1) {
                flash('success', 'Đã xóa phòng ban.');
                redirect('?page=hr/departments');
            }
            $errors[] = 'Không tìm thấy phòng ban cần xóa.';
        }
    } else {
        http_response_code(400);
        exit('Thao tác không hợp lệ.');
    }
}

if ($editing === null && isset($_GET['edit'])) {
    $editQuery = $pdo->prepare('SELECT * FROM departments WHERE id = :id AND company_id = :company_id');
    $editQuery->execute(['id' => (int) $_GET['edit'], 'company_id' => $companyId]);
    $editing = $editQuery->fetch() ?: null;
}

$departmentQuery = $pdo->prepare(
    'SELECT d.*, COUNT(e.id) AS employee_count,
            MAX(CONCAT(h.last_name, " ", h.first_name)) AS manager_name,
            MAX(h.employee_code) AS manager_code
     FROM departments d
    LEFT JOIN employees e ON e.department_id = d.id AND e.company_id = d.company_id
         AND e.employment_status <> :resigned
    LEFT JOIN employees h ON h.id = d.manager_id AND h.company_id = d.company_id
     WHERE d.company_id = :company_id
     GROUP BY d.id
     ORDER BY d.name'
);
$departmentQuery->execute(['company_id' => $companyId, 'resigned' => 'resigned']);
$departments = $departmentQuery->fetchAll();
$success = flash('success');
require dirname(__DIR__, 2) . '/views/hr/departments.php';
