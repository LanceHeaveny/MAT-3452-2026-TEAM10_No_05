# HRM SaaS

## Cài đặt

1. Tạo database MySQL và import `database/schema.sql`, sau đó import `database/seed.sql`.
2. Sao chép `.env.example` thành `.env` và cập nhật cấu hình database, SMTP, `BASE_URL`.
3. Cấu hình web server để DocumentRoot trỏ đến thư mục `web/`.

## Cronjob

Chạy `batch/cleanup_unverified.php` mỗi giờ bằng PHP CLI để dọn tài khoản chưa xác minh quá 24 giờ.

## Quy tắc Git

- Tạo nhánh riêng cho từng tính năng; không commit trực tiếp lên nhánh chính.
- Commit các thay đổi nhỏ, có nội dung rõ ràng và không đưa thông tin bí mật vào Git.
- Tạo Pull Request và nhờ thành viên khác review trước khi merge.
