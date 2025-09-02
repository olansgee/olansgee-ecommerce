<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'olansgee_ecommerce');
define('DB_USER', 'root');
define('DB_PASS', '');

// Site Configuration
define('SITE_URL', 'http://localhost/olansgee-ecommerce');
define('SITE_NAME', 'Olansgee E-Commerce');
define('CURRENCY', '₦');
define('CURRENCY_SYMBOL', 'NGN');

// File Upload Paths
define('UPLOAD_PRODUCT', 'uploads/products/');
define('UPLOAD_SERVICE', 'uploads/services/');
define('UPLOAD_PROFILE', 'uploads/profile/');

// Thermal Printer Configuration
define('PRINTER_WIDTH', 42);
define('PRINTER_COMPANY', 'Olansgee Store');
define('PRINTER_ADDRESS', 'FMO House, Abiola Way, Abeokuta');
define('PRINTER_PHONE', '+234 803 635 7536');

// Email Configuration
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'sales.olansgee@gmail.com');
define('SMTP_PASS', 'pdygnvlnuazjohwf');
define('FROM_EMAIL', 'noreply@olansgee.com');
define('FROM_NAME', 'Olansgee Technology');

// Enable PHPMailer
define('USE_PHPMailer', true);

// Start session
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);


// Add this to your config.php file
define('ENVIRONMENT', 'development'); // Change to 'production' when live
?>