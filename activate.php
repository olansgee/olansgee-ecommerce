<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

$auth = new Auth();

if(isset($_GET['code']) && isset($_GET['email'])) {
    $code = $_GET['code'];
    $email = $_GET['email'];
    
    if($auth->activateAccount($email, $code)) {
        $message = "Your account has been activated successfully! You can now login.";
        $success = true;
    } else {
        $message = "Invalid activation link or account already activated.";
        $success = false;
    }
} else {
    $message = "Invalid activation link.";
    $success = false;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Activation - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-form">
            <h1>Account Activation</h1>
            
            <?php if($success): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
            <div class="auth-links">
                <p><a href="login.php">Click here to login</a></p>
            </div>
            <?php else: ?>
            <div class="alert alert-error"><?php echo $message; ?></div>
            <div class="auth-links">
                <p><a href="register.php">Register again</a> or <a href="contact.php">contact support</a></p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>