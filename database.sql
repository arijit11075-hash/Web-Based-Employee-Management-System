-- Employee Management System Database
-- Import this file in phpMyAdmin (http://localhost/phpmyadmin)
-- Course: CSC 3215 Web Technologies (Fall 2026-27)

CREATE DATABASE IF NOT EXISTS ems_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE ems_db;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('manager', 'supervisor', 'employee') NOT NULL DEFAULT 'employee',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS employees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    emp_code VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    department VARCHAR(50) NOT NULL,
    supervisor_id INT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (supervisor_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS leave_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    days INT NOT NULL,
    reason VARCHAR(200) NOT NULL,
    document_name VARCHAR(255) NULL,
    status ENUM('Pending', 'Approved', 'Rejected') NOT NULL DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    att_date DATE NOT NULL,
    check_in TIME NOT NULL,
    check_out TIME NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'Present',
    UNIQUE KEY uniq_emp_date (employee_id, att_date),
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
);

-- Demo accounts (all passwords stored using password_hash with PASSWORD_DEFAULT)
-- Manager:    manager@company.com / manager123
-- Supervisor: zaryifs@gmail.com   / zaryif123
-- Employees:  rahim@company.com   / emp12345
--             sadia@company.com   / emp12345
--             tanvir@company.com  / emp12345

INSERT INTO users (name, email, password, role) VALUES
('Admin Manager',  'manager@company.com', '$2y$12$eIwORendHygxoVxz8bNeb..lJGHMucvmtEFd90ZEBDb6Fz6sSPI.i', 'manager'),
('Md Zarif Azfar', 'zaryifs@gmail.com',   '$2y$12$BBeqU7BBtJWKTx6mUOm/7.atujrbyxm0cqDMAJ6z4Zxfw9XBgs802', 'supervisor'),
('Rahim Ahmed',    'rahim@company.com',   '$2y$12$s5PxlNZKr70.GSYTdSJUEepSej792g/oEczsHwEqbJvDlYMZLK1Ei', 'employee'),
('Sadia Islam',    'sadia@company.com',   '$2y$12$s5PxlNZKr70.GSYTdSJUEepSej792g/oEczsHwEqbJvDlYMZLK1Ei', 'employee'),
('Tanvir Hossain', 'tanvir@company.com',  '$2y$12$s5PxlNZKr70.GSYTdSJUEepSej792g/oEczsHwEqbJvDlYMZLK1Ei', 'employee');

INSERT INTO employees (user_id, emp_code, name, email, department, supervisor_id) VALUES
(3, '#EMP-101', 'Rahim Ahmed',    'rahim@company.com',  'Development',  2),
(4, '#EMP-102', 'Sadia Islam',    'sadia@company.com',  'UI/UX Design', 2),
(5, '#EMP-103', 'Tanvir Hossain', 'tanvir@company.com', 'Marketing',    2);

INSERT INTO leave_requests (employee_id, days, reason, status) VALUES
(1, 2, 'Sick Leave',    'Pending'),
(2, 1, 'Personal Work', 'Pending');

INSERT INTO attendance (employee_id, att_date, check_in, check_out, status) VALUES
(1, CURDATE(), '09:05:00', NULL,       'Present'),
(3, CURDATE(), '09:18:00', '17:02:00', 'Present');
