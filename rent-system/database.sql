-- Rent Management System Database
-- Run this SQL to set up the database

CREATE DATABASE IF NOT EXISTS rent_management;
USE rent_management;

-- Admin table
CREATE TABLE IF NOT EXISTS admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default admin (username: admin, password: admin123)
INSERT INTO admin (username, password) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
-- Default password is: admin123

-- Tenants table (4 fixed rooms)
CREATE TABLE IF NOT EXISTS tenants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_number INT NOT NULL UNIQUE,
    room_name VARCHAR(50) NOT NULL,
    rent DECIMAL(10,2) NOT NULL,
    tenant_name VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert 4 fixed rooms
INSERT INTO tenants (room_number, room_name, rent) VALUES
(1, 'Room 1', 3500.00),
(2, 'Room 2', 3500.00),
(3, 'Room 3', 3500.00),
(4, 'Room 4', 3000.00);

-- Bills table
CREATE TABLE IF NOT EXISTS bills (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    month VARCHAR(50) NOT NULL,
    internet_charge DECIMAL(10,2) DEFAULT 0,
    water_charge DECIMAL(10,2) DEFAULT 0,
    electricity_units DECIMAL(10,2) DEFAULT 0,
    electricity_bill DECIMAL(10,2) DEFAULT 0,
    total DECIMAL(10,2) DEFAULT 0,
    payment_status ENUM('Paid', 'Unpaid') DEFAULT 'Unpaid',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id),
    UNIQUE KEY unique_bill (tenant_id, month)
);
