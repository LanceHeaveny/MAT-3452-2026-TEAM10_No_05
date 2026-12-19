SET NAMES utf8mb4;

ALTER TABLE users
  ADD COLUMN password_reset_token_hash CHAR(64) UNIQUE,
  ADD COLUMN password_reset_expires_at DATETIME;

ALTER TABLE departments
  ADD COLUMN parent_id BIGINT UNSIGNED NULL,
  ADD COLUMN code VARCHAR(30) NULL,
  ADD COLUMN description VARCHAR(2000);

UPDATE departments SET code=CONCAT('D',id) WHERE code IS NULL;
ALTER TABLE departments
  MODIFY COLUMN code VARCHAR(30) NOT NULL,
  ADD UNIQUE KEY uq_departments_company_code(company_id,code),
  ADD CONSTRAINT fk_departments_parent
    FOREIGN KEY(company_id,parent_id) REFERENCES departments(company_id,id);

ALTER TABLE employees
  ADD COLUMN manager_id BIGINT UNSIGNED NULL,
  ADD COLUMN employee_code VARCHAR(30) NULL,
  ADD COLUMN first_name VARCHAR(80) NULL,
  ADD COLUMN last_name VARCHAR(80) NULL,
  ADD COLUMN work_email VARCHAR(190) NULL,
  ADD COLUMN personal_email VARCHAR(190),
  ADD COLUMN date_of_birth DATE,
  ADD COLUMN job_title VARCHAR(120) NULL,
  ADD COLUMN employment_type VARCHAR(32) NOT NULL DEFAULT 'full_time',
  ADD COLUMN employment_status VARCHAR(32) NOT NULL DEFAULT 'probation',
  ADD COLUMN hire_date DATE NULL,
  ADD COLUMN resignation_date DATE,
  ADD COLUMN notes VARCHAR(5000);

UPDATE employees
SET employee_code=LEFT(COALESCE(NULLIF(code,''),CONCAT('E',id)),30),
    first_name=COALESCE(NULLIF(SUBSTRING_INDEX(name,' ',-1),''),LEFT(name,80)),
    last_name=LEFT(TRIM(SUBSTRING(name,1,LENGTH(name)-LENGTH(SUBSTRING_INDEX(name,' ',-1)))),80),
    work_email=email,
    date_of_birth=birth_date,
    job_title=COALESCE(NULLIF(position_code,''),'Nhân viên'),
    hire_date=COALESCE(hired_at,DATE(created_at)),
    employment_status=CASE WHEN status=1 THEN 'active' ELSE 'probation' END;

ALTER TABLE employees
  MODIFY COLUMN employee_code VARCHAR(30) NOT NULL,
  MODIFY COLUMN first_name VARCHAR(80) NOT NULL,
  MODIFY COLUMN last_name VARCHAR(80) NOT NULL,
  MODIFY COLUMN work_email VARCHAR(190) NOT NULL,
  MODIFY COLUMN phone VARCHAR(40),
  MODIFY COLUMN job_title VARCHAR(120) NOT NULL,
  MODIFY COLUMN hire_date DATE NOT NULL,
  ADD UNIQUE KEY uq_employees_company_employee_code(company_id,employee_code),
  ADD UNIQUE KEY uq_employees_company_work_email(company_id,work_email),
  ADD KEY idx_employees_company_status(company_id,employment_status),
  ADD KEY idx_employees_company_name(company_id,last_name,first_name),
  ADD CONSTRAINT fk_employees_manager
    FOREIGN KEY(company_id,manager_id) REFERENCES employees(company_id,id);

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

INSERT INTO employee_status_history(company_id,employee_id,previous_status,new_status,effective_date,note)
SELECT company_id,id,NULL,employment_status,hire_date,'Di trú hồ sơ từ schema cũ'
FROM employees;
