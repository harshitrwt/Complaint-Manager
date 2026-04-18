-- Run this in your InfinityFree phpMyAdmin
-- Select your database first, then paste this into the SQL tab

CREATE TABLE IF NOT EXISTS organizations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    code VARCHAR(20) NOT NULL UNIQUE,
    admin_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('user','admin') DEFAULT 'user',
    org_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL
);

CREATE TABLE IF NOT EXISTS complaints (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    org_id INT NOT NULL DEFAULT 0,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    category_id INT NOT NULL,
    priority ENUM('low','medium','high') DEFAULT 'low',
    image VARCHAR(255),
    status ENUM('pending','in_progress','resolved') DEFAULT 'pending',
    remark TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT IGNORE INTO categories (name) VALUES
('Infrastructure & Facilities'),
('Health & Safety'),
('IT & Technical Support'),
('Billing & Payments'),
('Customer Service'),
('Human Resources'),
('Product Quality'),
('Delivery & Logistics'),
('Environmental Issues'),
('Security & Safety'),
('Food & Hygiene'),
('Academic & Educational'),
('Transportation'),
('Legal & Compliance'),
('Noise & Disturbance');
