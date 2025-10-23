-- Tạo database
CREATE DATABASE IF NOT EXISTS petrolim_qrpack CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE petrolim_qrpack;

-- ========================
-- Bảng roles (phân quyền)
-- ========================
DROP TABLE IF EXISTS roles;
CREATE TABLE roles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL UNIQUE,
  description VARCHAR(255) NULL
);

INSERT INTO roles (name, description) VALUES
  ('admin', 'Quản trị hệ thống'),
  ('staff', 'Nhân viên'),
  ('viewer', 'Chỉ xem');

-- ========================
-- Bảng users (tài khoản)
-- ========================
DROP TABLE IF EXISTS users;
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role_id INT NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (role_id) REFERENCES roles(id)
);

-- Tạo admin mặc định (mật khẩu: admin123)
INSERT INTO users (email, password_hash, role_id, is_active, created_at, updated_at)
VALUES ('admin@example.com',
'$2y$10$FLo5wnnN8Y7RrzsTQWJWqObF6QAMaqAVqZJxYwZXozz1XlOjOiS5u',
1, 1, NOW(), NOW());

-- ========================
-- Bảng orders (đơn hàng)
-- ========================
DROP TABLE IF EXISTS orders;
CREATE TABLE orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_code VARCHAR(50) NOT NULL UNIQUE,
  customer_name VARCHAR(150) NOT NULL,
  customer_phone VARCHAR(50) NOT NULL,
  customer_address VARCHAR(255) NOT NULL,
  product_name VARCHAR(255) NOT NULL,
  quantity INT NOT NULL DEFAULT 1,
  total_price DECIMAL(12,2) NOT NULL,
  payment_method VARCHAR(100) NOT NULL DEFAULT 'COD',
  payment_status ENUM('unpaid','paid') NOT NULL DEFAULT 'unpaid',
  status ENUM('new','confirmed','shipping','completed') NOT NULL DEFAULT 'new',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Dữ liệu mẫu
INSERT INTO orders (order_code, customer_name, customer_phone, customer_address, product_name, quantity, total_price, payment_method, payment_status, status, created_at)
VALUES
('ORDER0011', 'Minh Hoàng', '0909090909', '341 Cao Đạt, Quận 5, TP.HCM', 'Chuối', 1, 15000, 'COD', 'unpaid', 'new', '2025-01-10 11:53:36'),
('ORDER0010', 'Test', '0397771983', 'Quận 2, TP.HCM', 'Giày nữ cao gót', 1, 280000, 'COD', 'unpaid', 'confirmed', '2025-01-05 09:57:15');
