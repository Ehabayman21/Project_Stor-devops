-- تأكد أنك تستخدم قاعدة البيانات store_db
USE store_db;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') NOT NULL
);

INSERT INTO users (username, password, role) VALUES ('admin', '1234', 'admin')
ON DUPLICATE KEY UPDATE password='1234', role='admin';

DROP TABLE IF EXISTS products;

CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    model VARCHAR(50) NOT NULL, 
    price DECIMAL(10, 2) NOT NULL,
    stock INT NOT NULL DEFAULT 0, 
    image_url VARCHAR(255),
    description TEXT
);

CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    client_name VARCHAR(100) NOT NULL,
    phone_number VARCHAR(20) NOT NULL,
    address TEXT NOT NULL,
    region VARCHAR(100) NOT NULL,
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('جديد', 'قيد التنفيذ', 'تم الشحن', 'ملغي') DEFAULT 'جديد',
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

INSERT INTO products (name, model, price, stock, image_url, description) VALUES
('سماعات AirPods Pro (الجيل الثاني)', 'AirPods Pro 2', 1299.00, 50, 'img/airpods_pro.jpg', 'أفضل تقنية عزل ضوضاء مع صوت مكاني مخصص وعلبة شحن MagSafe.'),
('سماعات AirPods (الجيل الثالث)', 'AirPods 3', 899.00, 75, 'img/airpods_3.jpg', 'صوت مكاني وشحن لاسلكي وعلبة مقاومة للعرق والماء.'),
('سماعات AirPods Max', 'AirPods Max', 2499.00, 20, 'img/airpods_max.jpg', 'صوت عالي الدقة وتقنية عزل ضوضاء ديناميكية وراحة فائقة.');
