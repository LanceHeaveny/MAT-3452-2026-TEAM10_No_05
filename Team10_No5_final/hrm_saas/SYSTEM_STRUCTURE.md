# Sơ đồ cấu trúc hệ thống HRM SaaS

## Luồng kiến trúc

```mermaid
flowchart TB
    Browser["Trình duyệt<br/>Admin · HR · Nhân viên"]

    subgraph Web["Lớp web — web/"]
        Router["index.php<br/>Router · kiểm tra method · CSRF"]
        Static["assets/<br/>CSS · JavaScript · hình ảnh"]
    end

    subgraph App["Ứng dụng PHP — app/"]
        Auth["common/auth.php<br/>Session · tài khoản · phân quyền"]
        Common["common/<br/>db.php · helper.php · mail.php"]

        subgraph Controllers["controllers/"]
            AuthCtl["auth/<br/>Đăng nhập · đăng ký · kích hoạt · đặt mật khẩu"]
            AdminCtl["admin/<br/>Trang chủ · quản lý HR"]
            HRCtl["hr/<br/>Công ty · phòng ban · nhân viên<br/>Chấm công · duyệt phép"]
            EmployeeCtl["employee/<br/>Trang chủ · hồ sơ · chấm công · nghỉ phép"]
        end

        AttendanceLeaveService["services/attendance_leave.php<br/>Dịch vụ chấm công và nghỉ phép"]

        subgraph Views["views/"]
            Layouts["layouts/<br/>Header · footer · khung chung"]
            AuthViews["auth/"]
            AdminViews["admin/"]
            HRViews["hr/"]
            EmployeeViews["employee/"]
            AttendanceLeaveViews["attendance_leave/<br/>Giao diện chấm công và nghỉ phép"]
        end
    end

    DB[("MySQL<br/>hrm_saas")]
    Mail["Email<br/>SMTP hoặc storage/mail.log"]
    Batch["batch/cleanup_unverified.php<br/>Dọn đăng ký chưa kích hoạt"]
    Schema["database/<br/>schema · seed · migration"]

    Browser --> Router
    Browser --> Static
    Router --> Auth
    Router --> Controllers
    Controllers --> Common
    Controllers --> AttendanceLeaveService
    Controllers --> Views
    Auth --> DB
    Common --> DB
    AttendanceLeaveService --> Common
    Views --> Browser
    Common --> Mail
    Batch --> Common
    Schema --> DB
```

## Phân chia chức năng

| Thành phần | Trách nhiệm chính |
|---|---|
| `web/index.php` | Điểm vào ứng dụng; chọn route theo vai trò, giới hạn HTTP method và kiểm tra CSRF cho POST. |
| `app/common/` | Quản lý session và tài khoản, kết nối PDO, hàm dùng chung và gửi email. |
| `app/controllers/auth/` | Đăng nhập, đăng ký HR/công ty, kích hoạt và thiết lập mật khẩu. |
| `app/controllers/admin/` | Trang chủ Admin và quản trị tài khoản HR. |
| `app/controllers/hr/` | Quản lý công ty, phòng ban, hồ sơ nhân viên, bảng công và đơn nghỉ. |
| `app/controllers/employee/` | Trang chủ nhân viên, hồ sơ cá nhân, chấm công và nghỉ phép. |
| `app/services/attendance_leave.php` | Dịch vụ chấm công và nghỉ phép: tính công, số dư phép, xác thực dữ liệu và render. |
| `app/views/` | Giao diện theo vai trò, layout chung và giao diện chấm công/nghỉ phép. |
| `web/assets/` | CSS, JavaScript phía trình duyệt và ảnh tĩnh. |
| `database/` | Schema cài mới, seed dữ liệu và migration nâng cấp. |
| `batch/` | Tác vụ CLI định kỳ dọn tài khoản chưa kích hoạt. |

Các request HR và nhân viên lấy công ty từ tài khoản trong session; không dùng `company_id` do trình duyệt gửi lên làm ranh giới phân quyền.
