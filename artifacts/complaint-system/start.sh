#!/bin/bash
set -e

MYSQL_DATADIR="/home/runner/mysql-data"
MYSQL_SOCKET="/tmp/mysql_complaint.sock"
MYSQL_PORT=3307
MYSQL_LOG="/tmp/mysql_complaint.log"
APP_DIR="$(cd "$(dirname "$0")" && pwd)"

# Start MySQL if not running
if ! mysqladmin --socket="$MYSQL_SOCKET" ping --silent 2>/dev/null; then
    echo "[start.sh] Starting MySQL..."
    mysqld \
        --datadir="$MYSQL_DATADIR" \
        --socket="$MYSQL_SOCKET" \
        --port="$MYSQL_PORT" \
        --bind-address=127.0.0.1 \
        --pid-file=/tmp/mysql_complaint.pid \
        --log-error="$MYSQL_LOG" \
        --skip-networking=OFF \
        --daemonize=ON

    for i in $(seq 1 20); do
        if mysqladmin --socket="$MYSQL_SOCKET" ping --silent 2>/dev/null; then
            echo "[start.sh] MySQL started."
            break
        fi
        sleep 0.5
    done
fi

echo "[start.sh] Initializing/migrating local database schema..."
mysql --socket="$MYSQL_SOCKET" -u root -e "
CREATE DATABASE IF NOT EXISTS complaint_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE complaint_db;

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
" 2>/dev/null || true

# Migrate: add org_id to users if missing
mysql --socket="$MYSQL_SOCKET" -u root complaint_db -e "ALTER TABLE users ADD COLUMN org_id INT NULL;" 2>/dev/null || true
# Migrate: add org_id to complaints if missing
mysql --socket="$MYSQL_SOCKET" -u root complaint_db -e "ALTER TABLE complaints ADD COLUMN org_id INT NOT NULL DEFAULT 0;" 2>/dev/null || true

# Replace categories with clean unique list
mysql --socket="$MYSQL_SOCKET" -u root complaint_db -e "
SET FOREIGN_KEY_CHECKS=0;
DELETE FROM complaints;
DELETE FROM categories;
INSERT INTO categories (name) VALUES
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
" 2>/dev/null || true

echo "[start.sh] Starting PHP server on port ${PORT:-3000}..."
cd "$APP_DIR"
exec php -S 0.0.0.0:${PORT:-3000} -t "$APP_DIR"
