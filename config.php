<?php
$hosts = ['127.0.0.1', 'localhost'];
$ports = [3306, 3307];
$user = 'root';
$password = '';
$database = 'mydb';
$conn = null;

foreach ($hosts as $host) {
    foreach ($ports as $port) {
        $conn = @mysqli_connect($host, $user, $password, $database, $port);
        if ($conn) {
            break 2;
        }
    }
}

if (!$conn) {
    foreach ($hosts as $host) {
        foreach ($ports as $port) {
            $conn = @mysqli_connect($host, $user, $password, '', $port);
            if ($conn) {
                break 2;
            }
        }
    }
}

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error() . ". Please make sure MySQL is running and listening on port 3306 or 3307. " .
        "Open XAMPP and start the MySQL service, then refresh this page.");
}

if (!mysqli_select_db($conn, $database)) {
    $createDbSql = "CREATE DATABASE IF NOT EXISTS `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
    if (!mysqli_query($conn, $createDbSql)) {
        die("Database creation failed: " . mysqli_error($conn));
    }
    mysqli_select_db($conn, $database);
}

// Create users table if it does not exist
$tableSql = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(100) DEFAULT NULL,
    contact_number VARCHAR(20) DEFAULT NULL,
    address VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if (!mysqli_query($conn, $tableSql)) {
    die("Table creation failed: " . mysqli_error($conn));
}

// Create loyalty table if it does not exist
$loyaltyTableSql = "CREATE TABLE IF NOT EXISTS loyalty (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    stamps INT DEFAULT 0,
    discount_percent INT DEFAULT 0,
    last_spin TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if (!mysqli_query($conn, $loyaltyTableSql)) {
    die("Loyalty table creation failed: " . mysqli_error($conn));
}

// Create chat messages table if it does not exist
$chatTableSql = "CREATE TABLE IF NOT EXISTS chat_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    name VARCHAR(100) DEFAULT NULL,
    email VARCHAR(100) DEFAULT NULL,
    message TEXT NOT NULL,
    admin_reply TEXT DEFAULT NULL,
    status VARCHAR(20) DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if (!mysqli_query($conn, $chatTableSql)) {
    die("Chat messages table creation failed: " . mysqli_error($conn));
}

// Ensure profile fields exist for older installations
$alterSql = "ALTER TABLE users 
    ADD COLUMN IF NOT EXISTS name VARCHAR(100) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS contact_number VARCHAR(20) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS address VARCHAR(255) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS is_admin TINYINT(1) DEFAULT 0,
    ADD COLUMN IF NOT EXISTS cart_data TEXT DEFAULT NULL";

$alterLoyaltySql = "ALTER TABLE loyalty 
    ADD COLUMN IF NOT EXISTS discount_percent INT DEFAULT 0";
if (!mysqli_query($conn, $alterLoyaltySql)) {
    die("Loyalty table alter failed: " . mysqli_error($conn));
}

// Create orders table if it does not exist
$ordersTableSql = "CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    fullname VARCHAR(100) NOT NULL,
    contact_number VARCHAR(20) NOT NULL,
    address VARCHAR(255) NOT NULL,
    payment_method VARCHAR(50) NOT NULL,
    cart_items JSON NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    discount_amount DECIMAL(10, 2) DEFAULT 0,
    total DECIMAL(10, 2) NOT NULL,
    status VARCHAR(50) DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if (!mysqli_query($conn, $ordersTableSql)) {
    die("Orders table creation failed: " . mysqli_error($conn));
}

// Add GCash verification columns to orders table
$alterOrdersTableSql = "ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS gcash_receipt_path VARCHAR(255) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS payment_verified TINYINT(1) DEFAULT 0,
    ADD COLUMN IF NOT EXISTS verification_notes TEXT DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS verified_at TIMESTAMP NULL DEFAULT NULL";

if (!mysqli_query($conn, $alterOrdersTableSql)) {
    die("Orders table alter failed: " . mysqli_error($conn));
}

// Create GCash QR code settings table
$gcashTableSql = "CREATE TABLE IF NOT EXISTS gcash_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    gcash_number VARCHAR(20) NOT NULL,
    qr_code_path VARCHAR(255) NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if (!mysqli_query($conn, $gcashTableSql)) {
    die("GCash settings table creation failed: " . mysqli_error($conn));
}

if (!mysqli_query($conn, $alterSql)) {
    die("Table alter failed: " . mysqli_error($conn));
}
?>