-- Sample admin accounts and skills.
-- install.php cung cấp giá trị băm qua biến MySQL @admin_hash.
INSERT INTO skills(name) VALUES ('PHP'),('MySQL'),('Excel'),('JavaScript'),('Tiếng Anh'),('Quản lý dự án');
INSERT INTO admins(name,email,password_hash) VALUES ('Quản trị viên','admin@example.com',@admin_hash);
