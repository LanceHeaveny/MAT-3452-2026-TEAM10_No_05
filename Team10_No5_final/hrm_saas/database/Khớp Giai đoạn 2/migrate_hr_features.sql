SET NAMES utf8mb4;

ALTER TABLE companies
  ADD COLUMN lunch_start TIME NOT NULL DEFAULT '12:00:00',
  ADD COLUMN lunch_end TIME NOT NULL DEFAULT '13:00:00',
  ADD COLUMN late_grace_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 0;

UPDATE companies
SET lunch_start = CASE
      WHEN work_start < '12:00:00' AND work_end > '13:00:00' THEN '12:00:00'
      ELSE work_start
    END,
    lunch_end = CASE
      WHEN work_start < '12:00:00' AND work_end > '13:00:00' THEN '13:00:00'
      ELSE work_end
    END;

-- Thay thế CHECK bằng Trigger kiểm tra khi thêm mới (INSERT)
DELIMITER $$

CREATE TRIGGER trg_companies_before_insert
BEFORE INSERT ON companies
FOR EACH ROW
BEGIN
  IF NOT (NEW.lunch_start >= NEW.work_start AND NEW.lunch_end <= NEW.work_end AND NEW.lunch_end > NEW.lunch_start) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Loi: Thoi gian nghi trua phai nam trong gio lam viec va lunch_end > lunch_start';
  END IF;

  IF NEW.late_grace_minutes > 180 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Loi: So phut di muon toi da (late_grace_minutes) khong duoc vuot qua 180';
  END IF;
END$$

-- Thay thế CHECK bằng Trigger kiểm tra khi cập nhật (UPDATE)
CREATE TRIGGER trg_companies_before_update
BEFORE UPDATE ON companies
FOR EACH ROW
BEGIN
  IF NOT (NEW.lunch_start >= NEW.work_start AND NEW.lunch_end <= NEW.work_end AND NEW.lunch_end > NEW.lunch_start) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Loi: Thoi gian nghi trua phai nam trong gio lam viec va lunch_end > lunch_start';
  END IF;

  IF NEW.late_grace_minutes > 180 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Loi: So phut di muon toi da (late_grace_minutes) khong duoc vuot qua 180';
  END IF;
END$$

DELIMITER ;

ALTER TABLE departments
  ADD COLUMN manager_id BIGINT UNSIGNED NULL,
  ADD CONSTRAINT fk_departments_manager
    FOREIGN KEY (company_id, manager_id) REFERENCES employees(company_id, id);
