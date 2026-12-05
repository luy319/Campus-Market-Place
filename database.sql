
-- ==========================================
-- CAMPUS MARKETPLACE DATABASE
-- Person 3: Database and Backend Development
-- ==========================================

CREATE DATABASE IF NOT EXISTS campus_marketplace;

USE campus_marketplace;

-- ==========================================
-- 1. USERS TABLE
-- Stores students, vendors and administrators
-- ==========================================

CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('student', 'vendor', 'admin') NOT NULL DEFAULT 'student',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ==========================================
-- 2. CATEGORIES TABLE
-- Stores marketplace product categories
-- ==========================================

CREATE TABLE IF NOT EXISTS categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL UNIQUE
);

-- ==========================================
-- 3. PRODUCTS TABLE
-- Stores products listed by vendors
-- ==========================================

CREATE TABLE IF NOT EXISTS products (
    product_id INT AUTO_INCREMENT PRIMARY KEY,
    vendor_id INT NOT NULL,
    category_id INT,
    product_name VARCHAR(150) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    stock_quantity INT NOT NULL DEFAULT 0,
    image VARCHAR(255),
    status ENUM('available', 'unavailable') DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (vendor_id)
        REFERENCES users(user_id)
        ON DELETE CASCADE,

    FOREIGN KEY (category_id)
        REFERENCES categories(category_id)
        ON DELETE SET NULL
);

-- ==========================================
-- 4. INSERT DEFAULT PRODUCT CATEGORIES
-- ==========================================

INSERT IGNORE INTO categories (category_name) VALUES
('Electronics'),
('Clothing'),
('Books'),
('Food'),
('Accessories'),
('Beauty'),
('Other');

-- ==========================================
-- DATABASE SETUP COMPLETE
-- ==========================================
