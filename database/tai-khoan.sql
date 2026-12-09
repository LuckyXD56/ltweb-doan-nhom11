-- Tạo CSDL và tài khoản quyền tối thiểu cho ứng dụng Laravel LTW19 trên MySQL/MariaDB
-- Chạy bằng tài khoản root MySQL:
--   mysql -u root -p < database/tai-khoan.sql

CREATE DATABASE IF NOT EXISTS `ltw19_tro`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE USER IF NOT EXISTS 'nhom11_app'@'localhost' IDENTIFIED BY 'Nhom11@Ltw19Secure!';
CREATE USER IF NOT EXISTS 'nhom11_app'@'127.0.0.1' IDENTIFIED BY 'Nhom11@Ltw19Secure!';

GRANT SELECT, INSERT, UPDATE, DELETE ON `ltw19_tro`.* TO 'nhom11_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON `ltw19_tro`.* TO 'nhom11_app'@'127.0.0.1';

FLUSH PRIVILEGES;
