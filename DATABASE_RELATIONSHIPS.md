# Sơ đồ quan hệ cơ sở dữ liệu

Sơ đồ dưới đây phản ánh các khóa và ràng buộc trong [`database/schema.sql`](./database/schema.sql).

```mermaid
erDiagram
    ADMINS {
        BIGINT id PK
        VARCHAR name
        VARCHAR email UK
        VARCHAR password_hash
        TINYINT status
    }

    COMPANIES {
        BIGINT id PK
        VARCHAR code UK
        VARCHAR name
        TIME work_start
        TIME work_end
        TIME lunch_start
        TIME lunch_end
        DECIMAL annual_leave_days
        VARCHAR working_days
    }

    USERS {
        BIGINT id PK
        BIGINT company_id FK
        VARCHAR name
        VARCHAR email UK
        VARCHAR password_hash
        TINYINT status
        BOOLEAN reset_requested
    }

    DEPARTMENTS {
        BIGINT id PK
        BIGINT company_id FK
        BIGINT parent_id FK
        BIGINT manager_id FK
        VARCHAR name
        VARCHAR code
    }

    EMPLOYEES {
        BIGINT id PK
        BIGINT company_id FK
        BIGINT department_id FK
        BIGINT manager_id FK
        VARCHAR employee_code
        VARCHAR work_email
        VARCHAR employment_status
        DATE hire_date
        DATE resignation_date
        DECIMAL leave_days_per_year
    }

    EMPLOYEE_STATUS_HISTORY {
        BIGINT id PK
        BIGINT company_id FK
        BIGINT employee_id FK
        VARCHAR previous_status
        VARCHAR new_status
        DATE effective_date
    }

    SKILLS {
        BIGINT id PK
        VARCHAR name UK
    }

    EMPLOYEE_SKILLS {
        BIGINT employee_id PK_FK
        BIGINT skill_id PK_FK
    }

    ATTENDANCES {
        BIGINT id PK
        BIGINT company_id FK
        BIGINT employee_id FK
        DATE work_date
        DATETIME check_in
        DATETIME check_out
        INT late_minutes
        INT early_minutes
        INT work_minutes
    }

    LEAVES {
        BIGINT id PK
        BIGINT company_id FK
        BIGINT employee_id FK
        VARCHAR leave_type
        DATE start_date
        DATE end_date
        DECIMAL days
        ENUM status
        BIGINT approved_by
    }

    COMPANIES ||--o| USERS : "HR account"
    COMPANIES ||--o{ DEPARTMENTS : contains
    COMPANIES ||--o{ EMPLOYEES : employs
    DEPARTMENTS o|--o{ DEPARTMENTS : "parent / child"
    DEPARTMENTS o|--o{ EMPLOYEES : assigns
    EMPLOYEES o|--o{ EMPLOYEES : manages
    EMPLOYEES o|--o{ DEPARTMENTS : "department manager"
    EMPLOYEES ||--o{ EMPLOYEE_STATUS_HISTORY : tracks
    EMPLOYEES ||--o{ ATTENDANCES : records
    EMPLOYEES ||--o{ LEAVES : requests
    EMPLOYEES ||--o{ EMPLOYEE_SKILLS : has
    SKILLS ||--o{ EMPLOYEE_SKILLS : labels
```

## Ghi chú quan hệ và ràng buộc

- Có **10 bảng**. `ADMINS` là bảng độc lập, không có khóa ngoại trong schema hiện tại.
- `USERS.company_id` vừa là khóa ngoại tới `COMPANIES.id`, vừa `UNIQUE`: mỗi công ty có tối đa một tài khoản HR.
- Các khóa ngoại ghép `(company_id, employee_id)` trên lịch sử trạng thái, chấm công và nghỉ phép tham chiếu tới `(company_id, id)` của nhân viên. Điều này ràng buộc dữ liệu con thuộc đúng công ty của nhân viên.
- `EMPLOYEES.department_id` và `manager_id` có thể để trống. Quan hệ phòng ban cha là tự tham chiếu; trưởng phòng được lưu ở `DEPARTMENTS.manager_id`, còn quản lý trực tiếp của nhân viên ở `EMPLOYEES.manager_id`.
- `EMPLOYEE_SKILLS` là bảng nối nhiều-nhiều giữa nhân viên và kỹ năng, với khóa chính ghép `(employee_id, skill_id)`.
- `ATTENDANCES` có ràng buộc duy nhất `(company_id, employee_id, work_date)`, nên mỗi nhân viên tối đa một bản ghi công trong một ngày.
- `LEAVES.approved_by` và `ATTENDANCES.edited_by` là các cột ID nhưng không khai báo khóa ngoại trong schema; sơ đồ không biểu diễn chúng như quan hệ được DB cưỡng chế.
- Các quan hệ công ty–nhân viên và nhân viên–dữ liệu nghiệp vụ dùng thêm `company_id` để bảo đảm tenant isolation; các controller vẫn phải lọc theo công ty của phiên đăng nhập.
