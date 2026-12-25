-- Chạy một lần sau schema.sql đã cung cấp. Không chạy lại schema.sql trên DB có dữ liệu.
-- MySQL 8; chỉ bổ sung các trường phục vụ No11/12/14/15/16.
ALTER TABLE attendances
 ADD COLUMN check_in_ip VARCHAR(45) NULL,
 ADD COLUMN check_out_ip VARCHAR(45) NULL,
 ADD COLUMN late_minutes INT UNSIGNED NOT NULL DEFAULT 0,
 ADD COLUMN early_minutes INT UNSIGNED NOT NULL DEFAULT 0,
 ADD COLUMN work_minutes INT UNSIGNED NOT NULL DEFAULT 0,
 ADD COLUMN edited_by BIGINT UNSIGNED NULL,
 ADD COLUMN edited_reason VARCHAR(255) NULL,
 ADD COLUMN edited_at DATETIME NULL,
 ADD COLUMN updated_at DATETIME NULL,
 ADD COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE leaves
 ADD COLUMN half_day TINYINT UNSIGNED NOT NULL DEFAULT 0,
 ADD COLUMN approved_by BIGINT UNSIGNED NULL,
 ADD CONSTRAINT chk_tv3_half_day CHECK (half_day IN (0,1,2) AND (half_day=0 OR (start_date=end_date AND days=0.5)));
-- NULL = dùng quỹ phép mặc định từ companies; không thay đổi logic quản lý NV của TV2.
ALTER TABLE employees ADD COLUMN leave_days_per_year DECIMAL(5,1) NULL,
 ADD CONSTRAINT chk_tv3_quota CHECK (leave_days_per_year IS NULL OR leave_days_per_year>=0);
-- review_note = reject_reason; reviewed_at = approved_at (giữ tên schema hiện tại).
-- Tính lại các bản ghi từ giai đoạn 1 theo cấu hình công ty hiện tại.
UPDATE attendances a JOIN companies c ON c.id=a.company_id
SET a.late_minutes=CASE WHEN a.check_in > TIMESTAMP(a.work_date,c.work_start)+INTERVAL c.late_grace_minutes MINUTE
 THEN GREATEST(0,TIMESTAMPDIFF(MINUTE,TIMESTAMP(a.work_date,c.work_start),a.check_in)) ELSE 0 END,
 a.early_minutes=CASE WHEN a.check_out IS NULL THEN 0 ELSE GREATEST(0,TIMESTAMPDIFF(MINUTE,a.check_out,TIMESTAMP(a.work_date,c.work_end))) END,
 a.work_minutes=CASE WHEN a.check_out IS NULL THEN 0 ELSE GREATEST(0,FLOOR((TIMESTAMPDIFF(SECOND,a.check_in,a.check_out)-GREATEST(0,TIMESTAMPDIFF(SECOND,GREATEST(a.check_in,TIMESTAMP(a.work_date,c.lunch_start)),LEAST(a.check_out,TIMESTAMP(a.work_date,c.lunch_end)))))/60)) END;
