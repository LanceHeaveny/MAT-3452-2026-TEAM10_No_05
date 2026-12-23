SET NAMES utf8mb4;

USE hrm_saas;
START TRANSACTION;

INSERT INTO companies (code, name, work_start, work_end, annual_leave_days, working_days)
VALUES ('DEMO', 'DEMO', '08:30:00', '17:30:00', 12, '1,2,3,4,5')
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    work_start = VALUES(work_start),
    work_end = VALUES(work_end),
    annual_leave_days = VALUES(annual_leave_days),
    working_days = VALUES(working_days);

SET @company_id = (SELECT id FROM companies WHERE code = 'DEMO' LIMIT 1);
SET @employee_password_hash = '$2y$10$a5rE.Z1Ri/BcBC/H3U6qheYMGfTGZAqFPHYLiBZxKjqGiNRzymo3y';

-- Ngày nhận việc không có trong HTML nên dùng ngày chạy script.
-- Mật khẩu mặc định của các nhân viên là 1234567891011.
INSERT INTO employees (
    company_id, employee_code, code, first_name, last_name, name,
    work_email, email, job_title, hire_date, hired_at, password_hash, status, employment_status
)
VALUES
    (@company_id, 'NV0093', 'NV0093', 'Phạm Thị', 'Minh', 'Phạm Thị Minh', 'NV0093@DEMO.com', 'NV0093@DEMO.com', 'Nhân viên', CURDATE(), CURDATE(), @employee_password_hash, 1, 'active'),
    (@company_id, 'NV0092', 'NV0092', 'Hoàng Thị', 'Hải', 'Hoàng Thị Hải', 'NV0092@DEMO.com', 'NV0092@DEMO.com', 'Nhân viên', CURDATE(), CURDATE(), @employee_password_hash, 1, 'active'),
    (@company_id, 'NV0091', 'NV0091', 'Vũ Thị', 'Cường', 'Vũ Thị Cường', 'NV0091@DEMO.com', 'NV0091@DEMO.com', 'Nhân viên', CURDATE(), CURDATE(), @employee_password_hash, 1, 'active'),
    (@company_id, 'NV0090', 'NV0090', 'Đặng Minh', 'Lan', 'Đặng Minh Lan', 'NV0090@DEMO.com', 'NV0090@DEMO.com', 'Nhân viên', CURDATE(), CURDATE(), @employee_password_hash, 1, 'active'),
    (@company_id, 'NV0089', 'NV0089', 'Bùi Minh', 'Giang', 'Bùi Minh Giang', 'NV0089@DEMO.com', 'NV0089@DEMO.com', 'Nhân viên', CURDATE(), CURDATE(), @employee_password_hash, 1, 'active'),
    (@company_id, 'NV0088', 'NV0088', 'Đỗ Minh', 'Bình', 'Đỗ Minh Bình', 'NV0088@DEMO.com', 'NV0088@DEMO.com', 'Nhân viên', CURDATE(), CURDATE(), @employee_password_hash, 1, 'active'),
    (@company_id, 'NV0087', 'NV0087', 'Ngô Thu', 'Khoa', 'Ngô Thu Khoa', 'NV0087@DEMO.com', 'NV0087@DEMO.com', 'Nhân viên', CURDATE(), CURDATE(), @employee_password_hash, 1, 'active'),
    (@company_id, 'NV0086', 'NV0086', 'Nguyễn Thu', 'Em', 'Nguyễn Thu Em', 'NV0086@DEMO.com', 'NV0086@DEMO.com', 'Nhân viên', CURDATE(), CURDATE(), @employee_password_hash, 1, 'active'),
    (@company_id, 'NV0085', 'NV0085', 'Trần Thu', 'An', 'Trần Thu An', 'NV0085@DEMO.com', 'NV0085@DEMO.com', 'Nhân viên', CURDATE(), CURDATE(), @employee_password_hash, 1, 'active'),
    (@company_id, 'NV0084', 'NV0084', 'Lê Đức', 'Hoa', 'Lê Đức Hoa', 'NV0084@DEMO.com', 'NV0084@DEMO.com', 'Nhân viên', CURDATE(), CURDATE(), @employee_password_hash, 1, 'active'),
    (@company_id, 'NV0083', 'NV0083', 'Phạm Đức', 'Dung', 'Phạm Đức Dung', 'NV0083@DEMO.com', 'NV0083@DEMO.com', 'Nhân viên', CURDATE(), CURDATE(), @employee_password_hash, 1, 'active'),
    (@company_id, 'NV0082', 'NV0082', 'Hoàng Đức', 'Minh', 'Hoàng Đức Minh', 'NV0082@DEMO.com', 'NV0082@DEMO.com', 'Nhân viên', CURDATE(), CURDATE(), @employee_password_hash, 1, 'active'),
    (@company_id, 'NV0078', 'NV0078', 'Đỗ Thị', 'Giang', 'Đỗ Thị Giang', 'NV0078@DEMO.com', 'NV0078@DEMO.com', 'Nhân viên', CURDATE(), CURDATE(), @employee_password_hash, 1, 'active'),
    (@company_id, 'NV0072', 'NV0072', 'Hoàng Thu', 'Dung', 'Hoàng Thu Dung', 'NV0072@DEMO.com', 'NV0072@DEMO.com', 'Nhân viên', CURDATE(), CURDATE(), @employee_password_hash, 1, 'active'),
    (@company_id, 'NV0063', 'NV0063', 'Phạm Thị', 'An', 'Phạm Thị An', 'NV0063@DEMO.com', 'NV0063@DEMO.com', 'Nhân viên', CURDATE(), CURDATE(), @employee_password_hash, 1, 'active')
ON DUPLICATE KEY UPDATE
    first_name = VALUES(first_name),
    last_name = VALUES(last_name),
    name = VALUES(name),
    work_email = VALUES(work_email),
    email = VALUES(email),
    job_title = VALUES(job_title),
    password_hash = VALUES(password_hash),
    status = VALUES(status),
    password_token_hash = NULL,
    password_expires_at = NULL,
    employment_status = VALUES(employment_status);

-- Đơn nghỉ theo bảng HR và hồ sơ cá nhân NV0078; đơn 04/12 chỉ nhập một lần.
INSERT INTO leaves (
    company_id, employee_id, leave_type, start_date, end_date, days,
    reason, status, review_note, created_at, reviewed_at
)
SELECT
    @company_id, e.id, src.leave_type, src.start_date, src.end_date, src.days,
    src.reason, src.status, src.review_note, src.created_at, src.reviewed_at
FROM (
    SELECT 'NV0090' AS employee_code, 'annual' AS leave_type, '2026-12-02' AS start_date, '2026-12-03' AS end_date, 2.0 AS days, 'Về quê có việc gia đình' AS reason, 'pending' AS status, NULL AS review_note, '2026-11-24 00:00:00' AS created_at, NULL AS reviewed_at
    UNION ALL SELECT 'NV0085', 'sick', '2026-11-25', '2026-11-25', 1.0, 'Sốt, có giấy khám bệnh', 'pending', NULL, '2026-11-25 00:00:00', NULL
    UNION ALL SELECT 'NV0078', 'annual', '2026-12-04', '2026-12-04', 0.5, 'Đưa con đi tiêm', 'pending', NULL, '2026-11-26 00:00:00', NULL
    UNION ALL SELECT 'NV0072', 'other', '2026-12-10', '2026-12-12', 3.0, 'Đám cưới em gái', 'pending', NULL, '2026-11-26 00:00:00', NULL
    UNION ALL SELECT 'NV0063', 'unpaid', '2026-12-15', '2026-12-19', 5.0, 'Du lịch dài ngày', 'pending', NULL, '2026-11-27 00:00:00', NULL
    UNION ALL SELECT 'NV0088', 'annual', '2026-11-23', '2026-11-23', 1.0, 'Việc cá nhân', 'approved', NULL, '2026-11-20 00:00:00', NULL
    UNION ALL SELECT 'NV0084', 'annual', '2026-11-30', '2026-12-04', 5.0, 'Du lịch', 'rejected', 'Dự án đang release', '2026-11-18 00:00:00', NULL
    UNION ALL SELECT 'NV0078', 'annual', '2026-11-24', '2026-11-24', 1.0, 'Việc cá nhân', 'approved', NULL, '2026-11-20 00:00:00', '2026-11-20 00:00:00'
    UNION ALL SELECT 'NV0078', 'sick', '2026-10-02', '2026-10-02', 1.0, 'Sốt', 'approved', NULL, '2026-10-02 00:00:00', '2026-10-02 00:00:00'
    UNION ALL SELECT 'NV0078', 'annual', '2026-09-21', '2026-09-22', 2.0, 'Về quê', 'rejected', 'Dự án đang release', '2026-09-10 00:00:00', '2026-09-11 00:00:00'
    UNION ALL SELECT 'NV0078', 'annual', '2026-07-27', '2026-07-29', 3.0, 'Du lịch hè', 'approved', NULL, '2026-07-15 00:00:00', '2026-07-16 00:00:00'
) AS src
JOIN employees AS e
    ON e.company_id = @company_id AND e.employee_code = src.employee_code
WHERE NOT EXISTS (
    SELECT 1
    FROM leaves AS existing
    WHERE existing.company_id = @company_id
      AND existing.employee_id = e.id
      AND existing.leave_type = src.leave_type
      AND existing.start_date = src.start_date
      AND existing.end_date = src.end_date
      AND existing.reason = src.reason
);

-- Hồ sơ chấm công cá nhân trong HTML khớp với NV0078 qua đơn nghỉ 04/12.
INSERT INTO attendances (company_id, employee_id, work_date, check_in, check_out, note)
SELECT @company_id, e.id, src.work_date, src.check_in, src.check_out, src.note
FROM (
    SELECT '2026-11-19' AS work_date, '2026-11-19 08:30:00' AS check_in, '2026-11-19 17:30:00' AS check_out, 'HR đã sửa: quên check-in' AS note
    UNION ALL SELECT '2026-11-20', '2026-11-20 08:31:00', '2026-11-20 16:45:00', NULL
    UNION ALL SELECT '2026-11-23', '2026-11-23 08:29:00', NULL, 'Quên check-out'
    UNION ALL SELECT '2026-11-25', '2026-11-25 08:20:00', '2026-11-25 17:32:00', NULL
    UNION ALL SELECT '2026-11-26', '2026-11-26 08:41:00', '2026-11-26 17:35:00', NULL
    UNION ALL SELECT '2026-11-27', '2026-11-27 08:27:00', NULL, NULL
) AS src
JOIN employees AS e
    ON e.company_id = @company_id AND e.employee_code = 'NV0078'
ON DUPLICATE KEY UPDATE
    check_in = VALUES(check_in),
    check_out = VALUES(check_out),
    note = VALUES(note);

COMMIT;
