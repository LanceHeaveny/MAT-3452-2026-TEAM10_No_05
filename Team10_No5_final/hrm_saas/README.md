# HRM SaaS

Ứng dụng quản lý nhân sự đa công ty, xây dựng bằng PHP 8.2+, PDO và MySQL. Tài liệu này ghi nhận trạng thái code hiện có khi đối chiếu với phân công trong `core.txt`; các mục chưa triển khai được nêu rõ để nhóm đưa vào kế hoạch, không được hiểu là đã nghiệm thu.

## Cài đặt và chạy

### Yêu cầu

- PHP 8.2 trở lên, extension `pdo_mysql`, `fileinfo`, `gd`.
- MySQL 8.0.16 trở lên để các ràng buộc `CHECK` trong schema được thực thi.
- Composer chỉ cần thiết nếu gửi email bằng SMTP; chế độ mặc định ghi email vào `storage/mail.log`.

### Cài mới

1. Tạo database MySQL trống; sao chép `.env.example` thành `.env` và cập nhật thông tin kết nối. `APP_URL` phải khớp URL mà web server sử dụng.
2. Từ thư mục dự án, chạy `php database/install.php --demo` để cài schema và dữ liệu mẫu. Bỏ `--demo` nếu không cần tài khoản HR/nhân viên mẫu.
3. Lệnh cài đặt in mật khẩu khởi tạo ra terminal; lưu ở nơi an toàn. Không có mật khẩu mẫu cố định trong source.
4. Cấu hình DocumentRoot trỏ đến thư mục `web/`. Khi cần SMTP, chạy `composer install` và cấu hình `MAIL_DRIVER=smtp` cùng thông tin SMTP trong `.env`.

`database/install.php` chỉ chạy trên database trống. Không dùng lệnh này để nâng cấp database đang có dữ liệu.

### Nâng cấp database hiện có

Sao lưu trước khi chạy migration. Không chạy tất cả các file `migrate_` theo thứ tự tên: mỗi file dành cho một trạng thái schema cụ thể, không tự phát hiện phiên bản và chỉ được chạy một lần:

- Database theo schema cũ: chỉ sau khi xác minh cấu trúc, chạy `database/dự phòng khi schema lỗi/migrate_legacy.sql`.
- Database đã dùng schema hiện tại nhưng thiếu các index nghỉ phép: chạy `database/dự phòng khi schema lỗi/migrate_query_indexes.sql`, rồi `database/dự phòng khi schema lỗi/migrate_annual_leave_index.sql`.
- Database đã dùng schema hiện tại trước các tính năng No6/No7: chạy `database/migrate_hr_features.sql` một lần để thêm giờ nghỉ trưa, phút đi muộn cho phép và trưởng phòng.
- Cài mới đã có các index trên trong `database/schema.sql`; không chạy lại migration index.

Vì vậy, chỉ chạy `migrate_hr_features.sql` nếu database đã có schema hiện tại nhưng chưa có các cột No6/No7. Database cài mới bằng `database/schema.sql` không cần migration này; database schema cũ cần nâng cấp theo đúng migration tương ứng trước.

Schema hiện tại có **10 bảng**: `admins`, `companies`, `users`, `departments`, `employees`, `employee_status_history`, `skills`, `employee_skills`, `attendances`, `leaves`. Con số này khác ghi chú “9 bảng” trong `core.txt`; cần cập nhật tài liệu phân công/schema chuẩn của nhóm để tránh hiểu nhầm.

## Các luồng và route chính

- Đăng nhập/đăng ký/kích hoạt/đặt mật khẩu: `index.php?action=login`, `register`, `activate`, `set_password`.
- Admin: `index.php?action=admin/users`.
- HR: `hr/company`, `hr/departments`, `hr/employees`, `hr/attendances`, `hr/leaves`, `hr/profile`.
- Nhân viên: `employee/home`, `employee/attendance`, `employee/leaves`, `employee/profile`.
- Router vẫn hỗ trợ các URL cũ dạng `?page=hr/employees&action=profile`.

Các POST qua router có kiểm tra CSRF; truy vấn dùng PDO; session nạp lại tài khoản và trạng thái từ database mỗi request. Các thao tác HR/nhân viên phải giới hạn dữ liệu theo `company_id` lấy từ tài khoản đăng nhập, không tin ID công ty do trình duyệt gửi lên.

## Đánh giá theo phân công

Trạng thái dưới đây dựa trên code hiện có, không dựa riêng vào tên màn hình.

### 1. Tô Thanh Hải — Core, Admin, đăng ký HR

| Hạng mục | Trạng thái | Đối chiếu code |
|---|---|---|
| Core và đăng nhập đa vai trò (No1) | Đã có | Không nhập mã công ty thì thử HR rồi Admin; có mã công ty thì đăng nhập nhân viên. Có trang chủ riêng theo vai trò, cờ `reset_requested` cho HR quên mật khẩu. |
| Middleware SaaS | Đã có | Vai trò nằm trong session; mỗi request đọc lại trạng thái tài khoản; truy vấn nhân viên gắn với công ty của tài khoản. |
| Admin quản lý HR (No2) | Một phần | Có tìm kiếm, khóa/mở khóa và gửi link đặt lại mật khẩu một giờ. Khóa HR làm nhân viên công ty không đăng nhập được. Chưa có lọc riêng theo trạng thái/yêu cầu reset và chưa có xóa công ty/tài khoản khi công ty chưa có nhân viên. |
| Đăng ký HR (No3) | Một phần | Có 3 bước nhập/xác nhận/hoàn tất, tạo công ty và HR trong transaction, gửi link kích hoạt. Tài khoản chờ quá 24 giờ được batch dọn theo lịch; đăng ký mới chưa tự thay thế bản ghi cũ trước khi batch chạy. |
| Kích hoạt email (No4) | Đã có | Token một lần, hết hạn sau 24 giờ. |
| Dọn tài khoản chưa kích hoạt | Đã có | Batch chạy bằng PHP CLI, chỉ xóa công ty chưa có nhân viên, phòng ban, đơn nghỉ hoặc chấm công. |

**Khác đặc tả:** No2 yêu cầu mật khẩu ngẫu nhiên gửi qua email; code hiện gửi link đặt lại có hạn một giờ. Cách dùng link an toàn hơn việc gửi mật khẩu rõ, nên giữ làm lựa chọn hiện tại trừ khi nhóm chốt lại yêu cầu. Chưa triển khai thao tác xóa ở Admin.

### 2. Vũ Thành Long — Tổ chức và hồ sơ nhân sự

| Hạng mục | Trạng thái | Đối chiếu code |
|---|---|---|
| Hồ sơ HR (No5) | Đã có | Sửa tên, số điện thoại, ảnh đại diện và đổi mật khẩu bằng cách xác minh mật khẩu hiện tại. |
| Cấu hình công ty (No6) | Đã có | Cấu hình giờ làm, giờ nghỉ trưa, `late_grace_minutes` (0–180), nghỉ giữa ca, quỹ phép năm và ngày làm việc. Mã công ty được giữ cố định làm định danh. |
| Phòng ban (No7) | Đã có | CRUD có kiểm tra cùng công ty, hỗ trợ cây phòng ban, trưởng phòng riêng và chặn xóa phòng ban đang được dùng. `employees.manager_id` vẫn là quản lý trực tiếp của từng nhân viên. |
| Tìm kiếm nhân viên (No8) | Đã có | Tìm theo tên/mã/email/chức danh, lọc phòng ban/trạng thái/kỹ năng và hiển thị avatar cùng danh sách kỹ năng. |
| Tạo nhân viên (No9) | Đã có | Nhập, xác nhận và hoàn tất; kỹ năng được lưu cùng hồ sơ trong transaction. Link thiết lập mật khẩu có hạn 7 ngày. |
| Sửa hồ sơ/vòng đời nhân viên (No10) | Đã có | Sửa thông tin, quản lý trạng thái, ghi lịch sử, ghi nhận nghỉ việc/tiếp nhận lại và gửi lại link thiết lập mật khẩu cho nhân viên chưa nghỉ việc. |
| Đặt mật khẩu nhân viên (No13) | Đã có | Link một lần có hạn 7 ngày dùng cho thiết lập ban đầu và HR cấp lại link khi cần. |
| Hồ sơ nhân viên (No17) | Đã có | Nhân viên sửa thông tin cá nhân/ảnh/mật khẩu và xem đầy đủ thông tin công việc ở chế độ chỉ đọc. |

### 3. Nguyễn Khánh Toàn — Chấm công và nghỉ phép

| Hạng mục | Trạng thái | Đối chiếu code |
|---|---|---|
| Chấm công nhân viên/Home (No14) | Một phần | Check-in/check-out dùng thời gian server và có lịch sử cá nhân. Chỉ hiển thị gross minutes; chưa ghi IP, chưa tính muộn/về sớm/phút làm việc thực và chưa có khối chấm công nhanh trên Home. |
| Bảng công HR (No11) | Một phần | Có lọc tháng, xem/sửa giờ vào-ra và ghi `note`. Chưa có đủ dòng ngày không chấm công, chưa bắt buộc lý do sửa, chưa lưu `edited_by`/`edited_reason` và chưa tính lại phút làm việc thực. |
| Tạo đơn nghỉ (No16) | Đã có theo giới hạn schema hiện tại | Kiểm tra ngày làm theo ISO 1–7, trùng với đơn chờ/đã duyệt, quỹ phép công ty và hỗ trợ 0,5 ngày. Đơn phép năm phải trong cùng năm; nửa ngày chưa phân biệt sáng/chiều nên kiểm tra trùng chặn cả ngày. Chưa có lịch ngày lễ/ngày nghỉ riêng. |
| Đơn của tôi (No15) | Đã có theo giới hạn schema hiện tại | Hiển thị quỹ phép công ty và đơn; chỉ hủy được đơn đang chờ duyệt. |
| Duyệt đơn HR (No12) | Một phần | Có duyệt/từ chối đơn đang chờ và lưu `reviewed_at`/`review_note`; chưa có bộ lọc đầy đủ theo nhân viên/phòng ban/loại/ngày, lý do từ chối chưa bắt buộc và chưa lưu `approved_by`. |

## Quy ước schema/nghiệp vụ đang dùng

Các quyết định này phản ánh schema tương thích hiện tại; không tự đổi tên cột hoặc thêm cột nghiệp vụ khi chưa thống nhất:

- Dùng `companies.working_days` (không phải `work_days`), giá trị ngày ISO 1–7.
- Dùng bảng `leaves`; loại nghỉ là chuỗi `annual`, `sick`, `unpaid`, `other`; trạng thái là `pending`, `approved`, `rejected`, `cancelled`.
- Dùng `companies.annual_leave_days` làm quỹ mặc định. Đơn phép năm đang chờ duyệt và đã duyệt đều tính vào phần giữ chỗ.
- Dùng `companies.lunch_start`, `lunch_end` và `late_grace_minutes` cho cấu hình No6; bảng công No11/No14 hiện chưa tính phút nghỉ trưa hoặc đi muộn từ các cấu hình này.
- Chấm công chỉ tính gross minutes từ giờ vào/ra. `break_minutes` không đủ để tính chính xác phần giao với nghỉ trưa.
- Dùng `reviewed_at`/`review_note`; chưa có `approved_by`, `approved_at`, `reject_reason` riêng. Hủy đơn chỉ áp dụng cho trạng thái pending.
- Chưa có IP chấm công, phút muộn/sớm/làm việc, audit sửa công, `half_day` sáng/chiều hoặc quỹ phép riêng từng nhân viên.


## Kiểm thử và vận hành



chạy SQL (file Schema.sql) sau đó chạy localhost: 
http://localhost/Team10_No5_final/hrm_saas/web



Login:

admin : 

admin@example.com
7eadae506dba767407f3013426d1e3022ce27b58

HR (example) :

hr@example.com
123456654321


nhân viên (example) :

ARV2600
prodirect@arv.com
123456654321



tạo tài khoản:
bước 1: nhập thông tin theo yêu cầu
bước 2: sau khi nhấn tạo thì vào file hrm_saas/storage/mail.log 
bước 3: tìm yêu cầu mới được tạo trước đó (đối chiếu thông tin là thấy)
bước 4: trên dòng đó, copy từ chữ localhost tới hết (bỏ lại "] ) rồi dán lên trình duyệt là được