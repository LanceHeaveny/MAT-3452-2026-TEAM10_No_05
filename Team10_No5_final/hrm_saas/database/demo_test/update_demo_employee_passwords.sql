SET NAMES utf8mb4;

USE hrm_saas;
START TRANSACTION;

SET @employee_password_hash = '$2y$10$a5rE.Z1Ri/BcBC/H3U6qheYMGfTGZAqFPHYLiBZxKjqGiNRzymo3y';

UPDATE employees AS e
JOIN companies AS c ON c.id = e.company_id
SET e.password_hash = @employee_password_hash,
    e.status = 1,
    e.password_token_hash = NULL,
    e.password_expires_at = NULL
WHERE c.code = 'DEMO'
  AND e.employee_code IN (
      'NV0093', 'NV0092', 'NV0091', 'NV0090', 'NV0089',
      'NV0088', 'NV0087', 'NV0086', 'NV0085', 'NV0084',
      'NV0083', 'NV0082', 'NV0078', 'NV0072', 'NV0063'
  )
  AND e.work_email = CONCAT(e.employee_code, '@DEMO.com');

SELECT COUNT(*) AS employees_with_default_password
FROM employees AS e
JOIN companies AS c ON c.id = e.company_id
WHERE c.code = 'DEMO'
  AND e.employee_code IN (
      'NV0093', 'NV0092', 'NV0091', 'NV0090', 'NV0089',
      'NV0088', 'NV0087', 'NV0086', 'NV0085', 'NV0084',
      'NV0083', 'NV0082', 'NV0078', 'NV0072', 'NV0063'
  )
  AND e.work_email = CONCAT(e.employee_code, '@DEMO.com')
  AND e.status = 1
  AND e.password_hash = @employee_password_hash;

COMMIT;
