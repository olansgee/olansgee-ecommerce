<?php
require_once 'includes/config.php';
require_once 'includes/phpmailer.php';

echo "<h2>Email Configuration Test</h2>";

try {
    $mailer = new EmailService();
    
    // Test SMTP connection
    echo "<p><strong>Testing SMTP Connection...</strong></p>";
    if ($mailer->testConnection()) {
        echo "<p style='color: green;'>✓ SMTP Connection Successful</p>";
    } else {
        echo "<p style='color: red;'>✗ SMTP Connection Failed</p>";
    }
    
    // Test email sending
    echo "<p><strong>Testing Email Sending...</strong></p>";
    $testEmail = 'test@example.com'; // Change to your test email
    $testName = 'Test User';
    $testCode = 'test123';
    
    if ($mailer->sendActivationEmail($testEmail, $testName, $testCode)) {
        echo "<p style='color: green;'>✓ Test Email Sent Successfully to {$testEmail}</p>";
    } else {
        echo "<p style='color: red;'>✗ Email Sending Failed</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}

echo "<h3>Current Configuration:</h3>";
echo "<pre>";
echo "SMTP Host: " . SMTP_HOST . "\n";
echo "SMTP Port: " . SMTP_PORT . "\n";
echo "SMTP User: " . SMTP_USER . "\n";
echo "From Email: " . FROM_EMAIL . "\n";
echo "From Name: " . FROM_NAME . "\n";
echo "Using PHPMailer: " . (USE_PHPMailer ? 'Yes' : 'No') . "\n";
echo "</pre>";
?>