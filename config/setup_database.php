<?php
// Database setup script
require_once 'database.php';

try {
    $pdo = new PDO("mysql:host=" . DB_HOST, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create database if it doesn't exist
    $pdo->exec("CREATE DATABASE IF NOT EXISTS " . DB_NAME);
    $pdo->exec("USE " . DB_NAME);
    
    // Create users table
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        first_name VARCHAR(50) NOT NULL,
        last_name VARCHAR(50) NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        phone VARCHAR(20),
        address TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
    
    // Create service_providers table
    $pdo->exec("CREATE TABLE IF NOT EXISTS service_providers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        company_name VARCHAR(100) NOT NULL,
        description TEXT,
        contact_email VARCHAR(100),
        phone_number VARCHAR(20),
        address TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");
    
    // Create services table
    $pdo->exec("CREATE TABLE IF NOT EXISTS services (
        id INT AUTO_INCREMENT PRIMARY KEY,
        provider_id INT NOT NULL,
        title VARCHAR(100) NOT NULL,
        description TEXT NOT NULL,
        price DECIMAL(10, 2) NOT NULL,
        category VARCHAR(50) NOT NULL,
        status ENUM('active', 'inactive') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (provider_id) REFERENCES service_providers(id) ON DELETE CASCADE
    )");
    
    // Create orders table
    $pdo->exec("CREATE TABLE IF NOT EXISTS orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        service_id INT NOT NULL,
        quantity INT DEFAULT 1,
        total_amount DECIMAL(10, 2) NOT NULL,
        status ENUM('pending', 'confirmed', 'completed', 'cancelled') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
    )");
    
    // Insert sample data
    // Sample user
    $password_hash = password_hash('password', PASSWORD_DEFAULT);
    $pdo->exec("INSERT IGNORE INTO users (id, name, email, password, phone, address) VALUES
        (1, 'John Doe', 'john.doe@example.com', '$password_hash', '123-456-7890', '123 Main St, City, State'),
        (2, 'Jane Smith', 'jane.smith@example.com', '$password_hash', '098-765-4321', '456 Oak St, City, State'),
        (3, 'Service Provider', 'provider@example.com', '$password_hash', '555-123-4567', '789 Provider Ave, City, State')");
    
    // Sample service provider
    $pdo->exec("INSERT IGNORE INTO service_providers (id, user_id, company_name, description, contact_email, phone_number, address) VALUES
        (1, 3, 'Tech Solutions Inc.', 'We provide excellent tech services', 'contact@techsolutions.com', '555-987-6543', '123 Business Blvd, City, State')");
    
    // Sample services
    $pdo->exec("INSERT IGNORE INTO services (id, user_id, name, description, price, category) VALUES
        (1, 1, 'Website Development', 'Professional website development service', 499.99, 'web_development'),
        (2, 1, 'Mobile App Development', 'iOS and Android app development', 899.99, 'web_development'),
        (3, 1, 'Logo Design', 'Professional logo design service', 199.99, 'graphic_design')");
    
    // Sample orders
    $pdo->exec("INSERT IGNORE INTO orders (id, user_id, cashier_id, total_amount, status) VALUES
        (1, 1, 1, 499.99, 'completed'),
        (2, 2, 3, 199.99, 'pending'),
        (3, 1, 2, 899.99, 'confirmed')");
    
    echo "Database setup completed successfully!<br>";
    echo "Sample data inserted.<br>";
    echo "You can now <a href='../auth/login.php'>login</a> with email: provider@example.com and password: password";
    
} catch (PDOException $e) {
    die("Database setup failed: " . $e->getMessage());
}
?>