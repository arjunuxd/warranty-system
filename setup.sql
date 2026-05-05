-- WarrantyVault v2 — Full Database Setup
-- Run this in phpMyAdmin or MySQL CLI

CREATE DATABASE IF NOT EXISTS warranty_system;
USE warranty_system;

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    icon VARCHAR(10) DEFAULT '📦',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO categories (name, icon) VALUES
    ('Electronics', '💻'),
    ('Home Appliances', '🏠'),
    ('Kitchen', '🍳'),
    ('Mobile & Tablets', '📱'),
    ('Furniture', '🪑'),
    ('Vehicles', '🚗'),
    ('Tools & Equipment', '🔧'),
    ('Other', '📦');

CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_name VARCHAR(255) NOT NULL,
    category_id INT DEFAULT NULL,
    purchase_date DATE NOT NULL,
    warranty_months INT NOT NULL,
    expiry_date DATE NOT NULL,
    bill_file VARCHAR(255) DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);