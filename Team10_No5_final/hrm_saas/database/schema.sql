SET NAMES utf8mb4;
CREATE TABLE admins (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  avatar VARCHAR(64),
  status TINYINT NOT NULL DEFAULT 1 CHECK(status IN (1,2))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE companies (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(32) NOT NULL UNIQUE,
  name VARCHAR(180) NOT NULL,
  address VARCHAR(255), phone VARCHAR(25),
  work_start TIME NOT NULL DEFAULT '08:00:00',
  work_end TIME NOT NULL DEFAULT '17:00:00',
  break_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 60,
  annual_leave_days DECIMAL(5,1) NOT NULL DEFAULT 12,
  working_days VARCHAR(13) NOT NULL DEFAULT '1,2,3,4,5',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CHECK (work_end > work_start AND annual_leave_days >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL UNIQUE,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  avatar VARCHAR(64), phone VARCHAR(25),
  status TINYINT NOT NULL DEFAULT 0 CHECK(status IN (0,1,2)),
  reset_requested BOOLEAN NOT NULL DEFAULT FALSE,
  activation_token_hash CHAR(64) UNIQUE,
  activation_expires_at DATETIME,
  password_reset_token_hash CHAR(64) UNIQUE,
  password_reset_expires_at DATETIME,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (status,created_at),
  FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE departments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  parent_id BIGINT UNSIGNED NULL,
  name VARCHAR(120) NOT NULL,
  code VARCHAR(30) NOT NULL,
  description VARCHAR(2000),
  UNIQUE(company_id,name), UNIQUE(company_id,code), UNIQUE(company_id,id),
  FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE,
  FOREIGN KEY(company_id,parent_id) REFERENCES departments(company_id,id)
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
  phone VARCHAR(40), address VARCHAR(255), birth_date DATE, gender VARCHAR(20),
  avatar VARCHAR(64), position_code VARCHAR(32), grade_code VARCHAR(32),
  contract_type VARCHAR(32), hired_at DATE, contract_end DATE,
  password_hash VARCHAR(255),
  password_token_hash CHAR(64) UNIQUE, password_expires_at DATETIME,
  status TINYINT NOT NULL DEFAULT 0 CHECK(status IN (0,1,2)),
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE(company_id,id), UNIQUE(company_id,employee_code), UNIQUE(company_id,work_email),
  UNIQUE(company_id,code), UNIQUE(company_id,email),
  FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE RESTRICT,
  FOREIGN KEY(company_id,department_id) REFERENCES departments(company_id,id),
  FOREIGN KEY(company_id,manager_id) REFERENCES employees(company_id,id),
  INDEX(company_id,employment_status),
  INDEX(company_id,last_name,first_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE employee_status_history (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  employee_id BIGINT UNSIGNED NOT NULL,
  previous_status VARCHAR(32),
  new_status VARCHAR(32) NOT NULL,
  effective_date DATE NOT NULL,
  note VARCHAR(500),
  changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX(company_id,employee_id,effective_date),
  FOREIGN KEY(company_id,employee_id) REFERENCES employees(company_id,id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE skills (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE employee_skills (
  employee_id BIGINT UNSIGNED NOT NULL,
  skill_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY(employee_id,skill_id),
  FOREIGN KEY(employee_id) REFERENCES employees(id) ON DELETE CASCADE,
  FOREIGN KEY(skill_id) REFERENCES skills(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE attendances (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  employee_id BIGINT UNSIGNED NOT NULL,
  work_date DATE NOT NULL,
  check_in DATETIME NOT NULL, check_out DATETIME, note VARCHAR(500),
  UNIQUE(company_id,employee_id,work_date), INDEX(company_id,work_date),
  FOREIGN KEY(company_id,employee_id) REFERENCES employees(company_id,id),
  CHECK(check_out IS NULL OR check_out >= check_in)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE leaves (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  employee_id BIGINT UNSIGNED NOT NULL,
  leave_type VARCHAR(32) NOT NULL,
  start_date DATE NOT NULL, end_date DATE NOT NULL,
  days DECIMAL(5,1) NOT NULL,
  reason VARCHAR(1000) NOT NULL,
  status ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  review_note VARCHAR(500), reviewed_at DATETIME,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX(company_id,status,start_date),
  FOREIGN KEY(company_id,employee_id) REFERENCES employees(company_id,id),
  CHECK(end_date >= start_date AND days > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
