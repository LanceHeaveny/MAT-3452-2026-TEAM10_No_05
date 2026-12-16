# HRM SaaS

## Cài đặt

1. Tạo database MySQL **trống**, sao chép `.env.example` thành `.env` và cập nhật cấu hình.
2. Chạy `composer install` để bật gửi SMTP (tùy chọn; mặc định email được ghi vào `storage/mail.log`).
3. Chạy `php database/install.php --demo` từ thư mục dự án để cài schema và dữ liệu mẫu. Bỏ `--demo` nếu không cần tài khoản mẫu.
4. Cấu hình web server có DocumentRoot trỏ đến `web/`.
5. Đăng nhập bằng thông tin seed được in ra bởi lệnh cài đặt. Với chế độ demo, tài khoản mẫu gồm HR `hr@example.com` và nhân viên `nv@example.com` (mã công ty `DEMO`); mật khẩu được in trên terminal.

Không chạy `database/install.php` trên database đã có dữ liệu. Trước khi nâng cấp database tạo từ schema cũ, sao lưu đầy đủ rồi chạy **một lần** `database/migrate_legacy.sql`. Migration giữ các cột cũ đồng thời bổ sung trường cây tổ chức, hồ sơ nhân viên, lịch sử trạng thái và token đặt lại mật khẩu.

## Đăng ký và tài khoản

- Đăng ký công ty tại `index.php?action=register`; HR phải xác minh email trong 24 giờ trước khi đăng nhập.
- Nhân viên đăng nhập bằng mã công ty, email công việc và mật khẩu. HR tạo hồ sơ sẽ gửi lời mời thiết lập mật khẩu (hiệu lực 7 ngày).
- Quản trị viên quản lý HR tại `index.php?action=admin/users`; yêu cầu quên mật khẩu được xử lý từ trang này.
- Đặt `MAIL_DRIVER=log` để ghi email vào `storage/mail.log`, hoặc cấu hình `MAIL_DRIVER=smtp` và SMTP trong `.env`.

## Màn hình

- HR: `hr/company`, `hr/departments`, `hr/employees`, `hr/attendances`, `hr/leaves`, `hr/profile`.
- Nhân viên: `employee/attendance`, `employee/leaves`, `employee/profile`.
- Admin: `admin/users`.
- Các địa chỉ cũ dạng `?page=hr/employees&action=profile` vẫn được router hỗ trợ để giữ liên kết hiện có.

Mọi truy vấn HR/nhân viên đều giới hạn theo `company_id` lấy từ phiên đăng nhập. HR có thể quản lý cơ cấu phòng ban, quản lý trực tiếp, vòng đời nhân viên, chấm công và duyệt nghỉ phép; hồ sơ nghỉ việc được lưu trữ thay vì xóa.

## Cronjob

Chạy `php batch/cleanup_unverified.php` mỗi giờ bằng PHP CLI để xóa công ty đăng ký chưa xác minh quá 24 giờ (chỉ xóa công ty chưa có dữ liệu nhân sự).

## Quy tắc Git

- Tạo nhánh riêng cho từng tính năng; không commit trực tiếp lên nhánh chính.
- Commit các thay đổi nhỏ, có nội dung rõ ràng và không đưa thông tin bí mật vào Git.
- Tạo Pull Request và nhờ thành viên khác review trước khi merge.
