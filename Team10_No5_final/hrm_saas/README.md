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
3. Lệnh cài đặt in mật khẩu ngẫu nhiên cho các tài khoản khởi tạo ra terminal; lưu ở nơi an toàn. Không dùng mật khẩu mẫu cố định.
4. Cấu hình DocumentRoot trỏ đến thư mục `web/`. Khi cần SMTP, chạy `composer install` và cấu hình `MAIL_DRIVER=smtp` cùng thông tin SMTP trong `.env`.

`database/install.php` chỉ chạy trên database trống. Không dùng lệnh này để nâng cấp database đang có dữ liệu.
Nếu import thủ công, hãy chọn đúng database trống trước khi import `database/schema.sql`, sau đó import `database/seed.sql` với biến `@admin_hash` đã được thiết lập; nên dùng installer để tự tạo mật khẩu admin an toàn.

### Nâng cấp database hiện có

Sao lưu trước khi chạy migration. Không chạy tất cả các file `migrate_` theo thứ tự tên: mỗi file dành cho một trạng thái schema cụ thể, không tự phát hiện phiên bản và chỉ được chạy một lần:

- Database theo schema cũ: chỉ sau khi xác minh cấu trúc, chạy `database/dự phòng khi schema lỗi/migrate_legacy.sql`.
- Database đã dùng schema hiện tại nhưng thiếu các index nghỉ phép: chạy `database/dự phòng khi schema lỗi/migrate_query_indexes.sql`, rồi `database/dự phòng khi schema lỗi/migrate_annual_leave_index.sql`.
- Database đã dùng schema hiện tại trước các tính năng No6/No7: chạy `database/migrate_hr_features.sql` một lần để thêm giờ nghỉ trưa, phút đi muộn cho phép và trưởng phòng.
- Database đã có schema hiện tại và các cột No6/No7 nhưng chưa có các tính năng chấm công/nghỉ phép No11/12/14/15/16: chạy `database/migrations/02_tv3_attendance_leaves.sql` đúng một lần.
- Cài mới đã có các cột và ràng buộc trên trong `database/schema.sql`; không chạy lại migration tương ứng.

Với database đang có, sao lưu trước và nâng cấp theo đúng phiên bản schema: nếu còn thiếu No6/No7 thì chạy `migrate_hr_features.sql` trước; sau đó chạy migration No11/12/14/15/16. Không chạy lại migration đã áp dụng. Nếu migration bị áp dụng dở, kiểm tra `SHOW COLUMNS`/`SHOW CREATE TABLE` rồi tiếp tục thủ công theo trạng thái thực tế; DDL MySQL tự commit nên không thể rollback toàn bộ migration.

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
| Chấm công nhân viên/Home (No14) | Đã có | Trang chủ có khối chấm công nhanh dùng chung luồng check-in/check-out với trang Chấm công, đồng hồ theo giờ server và cấu hình ca làm; trang Chấm công có lịch sử tháng và tổng hợp. Check-in/check-out dùng giờ server, ghi IP, tính muộn/về sớm và phút làm thực sau khi trừ đúng phần giao nghỉ trưa. |
| Bảng công HR (No11) | Đã có | Bảng ngày theo tháng, lọc phòng ban/từ khóa, phân trang, ngày không có công, tổng hợp, xem IP, sửa/tạo bản ghi có lý do và lưu audit; tính phút và xuất CSV UTF-8 có chống công thức. |
| Tạo đơn nghỉ (No16) | Đã có | Nhập/xác nhận/gửi, tính ngày làm, chọn buổi nửa ngày, kiểm tra trùng/quỹ phép và kiểm tra lại trước khi lưu. Ngày nghỉ phải nằm trong thời gian làm việc; đơn không vắt qua năm và cho phép nghỉ bù tối đa 7 ngày. Chưa có lịch ngày lễ/ngày nghỉ riêng. |
| Đơn của tôi (No15) | Đã có | Lọc theo năm, hiển thị quỹ phép đã dùng/chờ/còn, người duyệt/lý do; hủy đơn chờ duyệt hoặc đơn đã duyệt trong tương lai. |
| Duyệt đơn HR (No12) | Đã có | Lọc trạng thái/loại/phòng ban/từ khóa/khoảng ngày, phân trang, xác nhận khi duyệt, bắt buộc lý do từ chối, kiểm tra lại quỹ phép, lưu người duyệt/thời gian và thông báo email. |

## Quy ước schema/nghiệp vụ đang dùng

Các quyết định này phản ánh schema tương thích hiện tại; không tự đổi tên cột hoặc thêm cột nghiệp vụ khi chưa thống nhất:

- Dùng `companies.working_days` (không phải `work_days`), giá trị ngày ISO 1–7.
- Dùng bảng `leaves`; loại nghỉ là chuỗi `annual`, `sick`, `unpaid`, `other`; trạng thái là `pending`, `approved`, `rejected`, `cancelled`.
- Dùng `companies.annual_leave_days` làm quỹ mặc định. Đơn phép năm đang chờ duyệt và đã duyệt đều tính vào phần giữ chỗ.
- Dùng `companies.lunch_start`, `lunch_end`, `late_grace_minutes` và `working_days`; phút làm việc được tính bằng cách trừ đúng thời gian giao giữa giờ làm và nghỉ trưa, không trừ `break_minutes` thêm lần nữa.
- Thông tin No11/No14 thêm vào `attendances`: IP, phút muộn/sớm/làm việc và audit sửa. Migration backfill phút theo cấu hình hiện tại; không có lịch sử cấu hình công ty để tái tạo lịch cũ.
- Dùng `reviewed_at`/`review_note`; `review_note` là lý do từ chối, `reviewed_at` là thời điểm xử lý; `approved_by` lưu HR xử lý. Nửa ngày dùng `half_day` (0=cả ngày, 1=sáng, 2=chiều); quỹ riêng nhân viên `leave_days_per_year` NULL thì kế thừa cấu hình công ty.
- Các thay đổi nghỉ phép và chấm công dùng transaction/khóa hàng nhân viên để tránh ghi đồng thời; thao tác gửi email thực hiện sau khi dữ liệu đã commit. Chưa có lịch ngày lễ hoặc lưu cấu hình làm việc theo lịch sử.
- Nhân viên và đơn nghỉ được truy vấn theo `company_id` lấy từ phiên đăng nhập; việc khóa HR làm phiên nhân viên mất hiệu lực ở yêu cầu tiếp theo qua kiểm tra tài khoản trong `currentAccount()`. Trình duyệt đang mở không thể bị ngắt giữa chừng nếu không gửi yêu cầu mới.


## Kiểm thử và vận hành

- Cài mới theo hướng dẫn ở trên; `--demo` tạo thêm tài khoản HR và nhân viên mẫu. Dùng mật khẩu được in ra bởi installer, không dùng thông tin đăng nhập hard-code trong tài liệu.
- Với chế độ email mặc định (`MAIL_DRIVER=log`), liên kết kích hoạt/đặt mật khẩu được ghi trong `storage/mail.log`. Không đưa file này lên hệ thống nộp bài vì có thể chứa token còn hiệu lực.
- Khi đăng ký HR hoặc tạo nhân viên, mở liên kết tương ứng trong `storage/mail.log` để hoàn tất kích hoạt/đặt mật khẩu.