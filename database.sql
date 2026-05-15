-- =============================================
-- ShopNest E-Commerce Database Setup
-- Run this file once to set up the database
-- =============================================

CREATE DATABASE IF NOT EXISTS ecommerce_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ecommerce_db;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    city VARCHAR(100),
    country VARCHAR(100) DEFAULT 'Egypt',
    avatar VARCHAR(255),
    role ENUM('customer', 'admin') DEFAULT 'customer',
    email_verified TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Categories table
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    description TEXT,
    image VARCHAR(255),
    parent_id INT DEFAULT NULL,
    sort_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Products table
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    slug VARCHAR(200) UNIQUE NOT NULL,
    description TEXT,
    short_description VARCHAR(500),
    price DECIMAL(10,2) NOT NULL,
    sale_price DECIMAL(10,2) DEFAULT NULL,
    sku VARCHAR(100) UNIQUE,
    stock INT DEFAULT 0,
    category_id INT,
    image VARCHAR(255),
    images JSON,
    tags VARCHAR(500),
    weight DECIMAL(8,2),
    is_featured TINYINT(1) DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    views INT DEFAULT 0,
    rating DECIMAL(3,2) DEFAULT 0,
    review_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Orders table
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(50) UNIQUE NOT NULL,
    user_id INT,
    guest_email VARCHAR(150),
    status ENUM('pending','processing','shipped','delivered','cancelled','refunded') DEFAULT 'pending',
    payment_method VARCHAR(50),
    payment_status ENUM('pending','paid','failed','refunded') DEFAULT 'pending',
    subtotal DECIMAL(10,2) NOT NULL,
    tax DECIMAL(10,2) DEFAULT 0,
    shipping_cost DECIMAL(10,2) DEFAULT 0,
    discount DECIMAL(10,2) DEFAULT 0,
    total DECIMAL(10,2) NOT NULL,
    shipping_name VARCHAR(100),
    shipping_email VARCHAR(150),
    shipping_phone VARCHAR(20),
    shipping_address TEXT,
    shipping_city VARCHAR(100),
    shipping_country VARCHAR(100),
    notes TEXT,
    coupon_code VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Order Items table
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT,
    product_name VARCHAR(200) NOT NULL,
    product_sku VARCHAR(100),
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
);

-- Reviews table
CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    user_id INT,
    name VARCHAR(100),
    email VARCHAR(150),
    rating INT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    title VARCHAR(200),
    body TEXT,
    is_approved TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Wishlist table
CREATE TABLE IF NOT EXISTS wishlist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_wishlist (user_id, product_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Coupons table
CREATE TABLE IF NOT EXISTS coupons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) UNIQUE NOT NULL,
    type ENUM('percent','fixed') DEFAULT 'percent',
    value DECIMAL(10,2) NOT NULL,
    min_order DECIMAL(10,2) DEFAULT 0,
    max_uses INT DEFAULT NULL,
    used_count INT DEFAULT 0,
    expires_at DATE,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Newsletter subscribers
CREATE TABLE IF NOT EXISTS newsletter (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) UNIQUE NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    subscribed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =============================================
-- Sample Data
-- =============================================

-- Admin user (password: admin123)
INSERT INTO users (name, email, password, role, email_verified) VALUES
('Admin User', 'admin@shopnest.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1);

-- Categories
INSERT INTO categories (name, slug, description, sort_order) VALUES
('Electronics', 'electronics', 'Latest gadgets and tech', 1),
('Fashion', 'fashion', 'Trendy clothing and accessories', 2),
('Home & Garden', 'home-garden', 'Everything for your home', 3),
('Sports', 'sports', 'Sports gear and equipment', 4),
('Books', 'books', 'Books and educational material', 5),
('Beauty', 'beauty', 'Beauty and skincare products', 6);

-- Sample Products
INSERT INTO products (name, slug, description, short_description, price, sale_price, sku, stock, category_id, is_featured, rating, review_count) VALUES
('Wireless Noise-Cancelling Headphones', 'wireless-headphones', 'Premium wireless headphones with 40-hour battery life and active noise cancellation. Perfect for music lovers and remote workers.', 'Premium ANC headphones with 40hr battery', 199.99, 149.99, 'ELEC-001', 50, 1, 1, 4.5, 128),
('Smart Watch Pro', 'smart-watch-pro', 'Feature-packed smartwatch with health monitoring, GPS, and 7-day battery. Water resistant up to 50 meters.', 'Smart health & fitness tracker watch', 299.99, NULL, 'ELEC-002', 30, 1, 1, 4.7, 89),
('Bluetooth Speaker', 'bluetooth-speaker', 'Portable waterproof speaker with 360° sound. 24-hour playtime, built-in mic for calls.', '360° sound waterproof portable speaker', 79.99, 59.99, 'ELEC-003', 75, 1, 0, 4.3, 215),
('Running Shoes', 'running-shoes', 'Lightweight and breathable running shoes with advanced cushioning technology for maximum comfort.', 'Lightweight breathable running shoes', 120.00, NULL, 'SPRT-001', 100, 4, 1, 4.6, 342),
('Yoga Mat Premium', 'yoga-mat-premium', 'Non-slip, eco-friendly yoga mat with alignment lines. 6mm thick for joint support.', 'Eco-friendly non-slip 6mm yoga mat', 45.00, 35.00, 'SPRT-002', 200, 4, 0, 4.4, 87),
('Skincare Gift Set', 'skincare-gift-set', 'Luxurious skincare set with cleanser, toner, serum, and moisturizer. Suitable for all skin types.', 'Complete luxury skincare routine set', 89.99, 69.99, 'BEAU-001', 40, 6, 1, 4.8, 156),
('Coffee Table Book', 'coffee-table-book', 'Stunning photography book showcasing world architecture. Hardcover, 400 pages.', 'World architecture photography hardcover', 55.00, NULL, 'BOOK-001', 25, 5, 0, 4.9, 43),
('Minimalist Desk Lamp', 'desk-lamp', 'USB-C rechargeable LED desk lamp with touch dimmer and color temperature control.', 'Touch dimmer LED rechargeable lamp', 65.00, 49.00, 'HOME-001', 60, 3, 0, 4.5, 78),
('Linen Shirt', 'linen-shirt', 'Breathable 100% linen shirt, perfect for warm weather. Available in multiple colors.', '100% linen breathable summer shirt', 75.00, NULL, 'FASH-001', 80, 2, 0, 4.2, 64),
('Wireless Charging Pad', 'wireless-charging-pad', 'Fast 15W wireless charger compatible with all Qi-enabled devices. Sleek minimal design.', '15W fast Qi wireless charger', 35.00, 25.00, 'ELEC-004', 120, 1, 0, 4.4, 199);

-- Sample coupon
INSERT INTO coupons (code, type, value, min_order, max_uses, expires_at) VALUES
('WELCOME10', 'percent', 10, 50.00, 100, '2025-12-31'),
('SAVE20', 'fixed', 20, 100.00, 50, '2025-12-31');
