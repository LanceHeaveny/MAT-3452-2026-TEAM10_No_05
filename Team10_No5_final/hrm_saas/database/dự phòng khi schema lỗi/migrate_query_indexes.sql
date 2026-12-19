-- Apply once to an existing database using the current schema.
-- Fresh installs receive these indexes from schema.sql.
ALTER TABLE leaves
  ADD INDEX idx_leaves_employee_history(company_id,employee_id,created_at,id),
  ADD INDEX idx_leaves_employee_period_status(company_id,employee_id,status,start_date,end_date,leave_type);
