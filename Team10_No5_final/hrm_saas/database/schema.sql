SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS hrm_saas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hrm_saas;

CREATE TABLE admins (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  avatar VARCHAR(64),
  status TINYINT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE companies (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(32) NOT NULL UNIQUE,
  name VARCHAR(180) NOT NULL,
  address VARCHAR(255),
  phone VARCHAR(25),
  work_start TIME NOT NULL DEFAULT '08:00:00',
  work_end TIME NOT NULL DEFAULT '17:00:00',
  lunch_start TIME NOT NULL DEFAULT '12:00:00',
  lunch_end TIME NOT NULL DEFAULT '13:00:00',
  late_grace_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  break_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 60,
  annual_leave_days DECIMAL(5,1) NOT NULL DEFAULT 12,
  working_days VARCHAR(13) NOT NULL DEFAULT '1,2,3,4,5',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_companies_lunch_schedule
    CHECK (lunch_start >= work_start AND lunch_end <= work_end AND lunch_end > lunch_start),
  CONSTRAINT chk_companies_late_grace CHECK (late_grace_minutes <= 180)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL UNIQUE,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  avatar VARCHAR(64),
  phone VARCHAR(25),
  status TINYINT NOT NULL DEFAULT 0,
  reset_requested BOOLEAN NOT NULL DEFAULT FALSE,
  activation_token_hash CHAR(64) UNIQUE,
  activation_expires_at DATETIME,
  password_reset_token_hash CHAR(64) UNIQUE,
  password_reset_expires_at DATETIME,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (status, created_at),
  FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE departments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  parent_id BIGINT UNSIGNED NULL,
  manager_id BIGINT UNSIGNED NULL,
  name VARCHAR(120) NOT NULL,
  code VARCHAR(30) NOT NULL,
  description VARCHAR(2000),
  UNIQUE (company_id, name),
  UNIQUE (company_id, code),
  UNIQUE (company_id, id),
  FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
  FOREIGN KEY (company_id, parent_id) REFERENCES departments(company_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE employees (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  department_id BIGINT UNSIGNED,
  manager_id BIGINT UNSIGNED NULL,
  employee_code VARCHAR(30) NOT NULL,
  first_name VARCHAR(80) NOT NULL,
  last_name VARCHAR(80) NOT NULL,
  work_email VARCHAR(190) NOT NULL,
  personal_email VARCHAR(190),
  job_title VARCHAR(120) NOT NULL,
  employment_type VARCHAR(32) NOT NULL DEFAULT 'full_time',
  employment_status VARCHAR(32) NOT NULL DEFAULT 'probation',
  hire_date DATE NOT NULL,
  resignation_date DATE,
  notes VARCHAR(5000),
  code VARCHAR(32) NULL,
  name VARCHAR(120) NULL,
  email VARCHAR(190) NULL,
  phone VARCHAR(40),
  address VARCHAR(255),
  birth_date DATE,
  gender VARCHAR(20),
  avatar VARCHAR(64),
  position_code VARCHAR(32),
  grade_code VARCHAR(32),
  contract_type VARCHAR(32),
  hired_at DATE,
  contract_end DATE,
  leave_days_per_year DECIMAL(5,1) NULL,
  password_hash VARCHAR(255),
  password_token_hash CHAR(64) UNIQUE,
  password_expires_at DATETIME,
  status TINYINT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (company_id, id),
  UNIQUE (company_id, employee_code),
  UNIQUE (company_id, work_email),
  UNIQUE (company_id, code),
  UNIQUE (company_id, email),
  CONSTRAINT chk_employees_leave_quota CHECK (leave_days_per_year IS NULL OR leave_days_per_year >= 0),
  FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE RESTRICT,
  FOREIGN KEY (company_id, department_id) REFERENCES departments(company_id, id),
  FOREIGN KEY (company_id, manager_id) REFERENCES employees(company_id, id),
  INDEX (company_id, employment_status),
  INDEX (company_id, last_name, first_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE departments
  ADD CONSTRAINT fk_departments_manager
  FOREIGN KEY (company_id, manager_id) REFERENCES employees(company_id, id);

CREATE TABLE employee_status_history (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  employee_id BIGINT UNSIGNED NOT NULL,
  previous_status VARCHAR(32),
  new_status VARCHAR(32) NOT NULL,
  effective_date DATE NOT NULL,
  note VARCHAR(500),
  changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (company_id, employee_id, effective_date),
  FOREIGN KEY (company_id, employee_id) REFERENCES employees(company_id, id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE skills (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE employee_skills (
  employee_id BIGINT UNSIGNED NOT NULL,
  skill_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (employee_id, skill_id),
  FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
  FOREIGN KEY (skill_id) REFERENCES skills(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE attendances (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  employee_id BIGINT UNSIGNED NOT NULL,
  work_date DATE NOT NULL,
  check_in DATETIME NOT NULL,
  check_out DATETIME,
  check_in_ip VARCHAR(45) NULL,
  check_out_ip VARCHAR(45) NULL,
  late_minutes INT UNSIGNED NOT NULL DEFAULT 0,
  early_minutes INT UNSIGNED NOT NULL DEFAULT 0,
  work_minutes INT UNSIGNED NOT NULL DEFAULT 0,
  edited_by BIGINT UNSIGNED NULL,
  edited_reason VARCHAR(255) NULL,
  edited_at DATETIME NULL,
  updated_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  note VARCHAR(500),
  UNIQUE (company_id, employee_id, work_date),
  INDEX (company_id, work_date),
  FOREIGN KEY (company_id, employee_id) REFERENCES employees(company_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE leaves (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  employee_id BIGINT UNSIGNED NOT NULL,
  leave_type VARCHAR(32) NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  half_day TINYINT UNSIGNED NOT NULL DEFAULT 0,
  days DECIMAL(5,1) NOT NULL,
  reason VARCHAR(1000) NOT NULL,
  status ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  review_note VARCHAR(500),
  reviewed_at DATETIME,
  approved_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (company_id, status, start_date),
  INDEX idx_leaves_employee_history (company_id, employee_id, created_at, id),
  INDEX idx_leaves_employee_annual (company_id, employee_id, leave_type, status, start_date, days),
  INDEX idx_leaves_employee_period_status (company_id, employee_id, status, start_date, end_date, leave_type),
  CONSTRAINT chk_leaves_half_day CHECK (half_day IN (0,1,2) AND (half_day=0 OR (start_date=end_date AND days=0.5))),
  FOREIGN KEY (company_id, employee_id) REFERENCES employees(company_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DELIMITER //

CREATE TRIGGER trg_admins_bi BEFORE INSERT ON admins
FOR EACH ROW
BEGIN
  IF NEW.status NOT IN (1, 2) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'admins.status must be 1 or 2';
  END IF;
END //

CREATE TRIGGER trg_admins_bu BEFORE UPDATE ON admins
FOR EACH ROW
BEGIN
  IF NEW.status NOT IN (1, 2) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'admins.status must be 1 or 2';
  END IF;
END //

CREATE TRIGGER trg_companies_bi BEFORE INSERT ON companies
FOR EACH ROW
BEGIN
  IF NEW.work_end <= NEW.work_start OR NEW.annual_leave_days < 0
     OR NEW.lunch_start < NEW.work_start OR NEW.lunch_end > NEW.work_end
     OR NEW.lunch_end <= NEW.lunch_start OR NEW.late_grace_minutes > 180 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid companies work, lunch, or grace settings';
  END IF;
END //

CREATE TRIGGER trg_companies_bu BEFORE UPDATE ON companies
FOR EACH ROW
BEGIN
  IF NEW.work_end <= NEW.work_start OR NEW.annual_leave_days < 0
     OR NEW.lunch_start < NEW.work_start OR NEW.lunch_end > NEW.work_end
     OR NEW.lunch_end <= NEW.lunch_start OR NEW.late_grace_minutes > 180 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid companies work, lunch, or grace settings';
  END IF;
END //

CREATE TRIGGER trg_users_bi BEFORE INSERT ON users
FOR EACH ROW
BEGIN
  IF NEW.status NOT IN (0, 1, 2) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'users.status must be 0, 1, or 2';
  END IF;
END //

CREATE TRIGGER trg_users_bu BEFORE UPDATE ON users
FOR EACH ROW
BEGIN
  IF NEW.status NOT IN (0, 1, 2) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'users.status must be 0, 1, or 2';
  END IF;
END //

CREATE TRIGGER trg_employees_bi BEFORE INSERT ON employees
FOR EACH ROW
BEGIN
  IF NEW.status NOT IN (0, 1, 2) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'employees.status must be 0, 1, or 2';
  END IF;
END //

CREATE TRIGGER trg_employees_bu BEFORE UPDATE ON employees
FOR EACH ROW
BEGIN
  IF NEW.status NOT IN (0, 1, 2) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'employees.status must be 0, 1, or 2';
  END IF;
END //

CREATE TRIGGER trg_attendances_bi BEFORE INSERT ON attendances
FOR EACH ROW
BEGIN
  IF NEW.check_out IS NOT NULL AND NEW.check_out < NEW.check_in THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'attendances.check_out must be >= check_in';
  END IF;
END //

CREATE TRIGGER trg_attendances_bu BEFORE UPDATE ON attendances
FOR EACH ROW
BEGIN
  IF NEW.check_out IS NOT NULL AND NEW.check_out < NEW.check_in THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'attendances.check_out must be >= check_in';
  END IF;
END //

CREATE TRIGGER trg_leaves_bi BEFORE INSERT ON leaves
FOR EACH ROW
BEGIN
  IF NEW.end_date < NEW.start_date OR NEW.days <= 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid leaves date range or days';
  END IF;
END //

CREATE TRIGGER trg_leaves_bu BEFORE UPDATE ON leaves
FOR EACH ROW
BEGIN
  IF NEW.end_date < NEW.start_date OR NEW.days <= 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid leaves date range or days';
  END IF;
END //

DELIMITER ;