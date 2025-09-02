<?php
require_once 'auth.php';

$auth = new Auth();

// Check if user is trying to access protected pages without login
$protected_pages = ['admin', 'cashier', 'user'];
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));

if(in_array($current_dir, $protected_pages) && !$auth->isLoggedIn()) {
    header('Location: ../login.php');
    exit;
}

// Check role-based access
if($auth->isLoggedIn()) {
    $allowed = false;
    
    switch($current_dir) {
        case 'admin':
            $allowed = $auth->checkRole(1);
            break;
        case 'cashier':
            $allowed = $auth->checkRole(2);
            break;
        case 'user':
            $allowed = in_array($_SESSION['user_role'], [3, 4]);
            break;
        default:
            $allowed = true;
    }
    
    if(!$allowed) {
        header('Location: ../index.php');
        exit;
    }
}
?>