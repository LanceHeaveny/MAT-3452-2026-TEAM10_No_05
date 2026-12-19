-- Apply once to an existing database after migrate_query_indexes.sql, if needed.
-- Fresh installs receive this index from schema.sql.
ALTER TABLE leaves
  ADD INDEX idx_leaves_employee_annual(company_id,employee_id,leave_type,status,start_date,days);
