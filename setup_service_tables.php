<?php
require_once 'includes/config.php';
require_once 'includes/database.php';

// Only allow this script to run in development environment
if (ENVIRONMENT !== 'development') {
    die('This script can only run in development environment.');
}

$database = new Database();
$conn = $database->getConnection();

// SQL to create required tables
$sql = "
-- Table for services offered by service providers
CREATE TABLE IF NOT EXISTS services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    category VARCHAR(100),
    duration INT DEFAULT 1,
    image VARCHAR(255),
    status TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Table for service orders
CREATE TABLE IF NOT EXISTS service_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    service_id INT NOT NULL,
    scheduled_date DATE NOT NULL,
    message TEXT,
    status ENUM('pending', 'confirmed', 'in_progress', 'completed', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
);

-- Table for service payments
CREATE TABLE IF NOT EXISTS service_payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_order_id INT NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    payment_method ENUM('cash', 'card', 'bank_transfer') DEFAULT 'cash',
    transaction_id VARCHAR(255),
    payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'completed', 'failed') DEFAULT 'pending',
    FOREIGN KEY (service_order_id) REFERENCES service_orders(id) ON DELETE CASCADE
);

-- Add service provider role to users table if it doesn't exist
ALTER TABLE users 
ADD COLUMN IF NOT EXISTS email_notifications TINYINT(1) DEFAULT 1,
ADD COLUMN IF NOT EXISTS sms_notifications TINYINT(1) DEFAULT 0;
";

try {
    // Execute the SQL statements
    $conn->exec($sql);
    echo "Database tables created successfully!<br>";
    echo "You can now <a href='service/dashboard.php'>access the service provider dashboard</a>.";
} catch (PDOException $e) {
    echo "Error creating tables: " . $e->getMessage();
}