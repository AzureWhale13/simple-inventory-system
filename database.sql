-- Simple Inventory System Database
-- Run this SQL to set up your database

CREATE DATABASE IF NOT EXISTS inventory_db;
USE inventory_db;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Items / Products table
CREATE TABLE IF NOT EXISTS items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    category VARCHAR(50) NOT NULL,
    quantity INT NOT NULL DEFAULT 0,
    price DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    description TEXT,
    status ENUM('in_stock', 'low_stock', 'out_of_stock') DEFAULT 'in_stock',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Sample admin user (password: admin123)
INSERT INTO users (username, email, password) VALUES 
('admin', 'admin@inventory.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Sample inventory items
INSERT INTO items (user_id, name, category, quantity, price, description, status) VALUES
(1, 'Laptop Dell XPS 15', 'Electronics', 12, 1299.99, 'High-performance laptop with 16GB RAM', 'in_stock'),
(1, 'Wireless Mouse', 'Accessories', 45, 29.99, 'Ergonomic wireless mouse', 'in_stock'),
(1, 'USB-C Hub', 'Accessories', 3, 49.99, '7-in-1 USB-C hub adapter', 'low_stock'),
(1, 'Monitor 27 inch', 'Electronics', 0, 399.99, '4K IPS display monitor', 'out_of_stock'),
(1, 'Mechanical Keyboard', 'Accessories', 8, 89.99, 'Tenkeyless mechanical keyboard', 'in_stock');
