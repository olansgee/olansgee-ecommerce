<?php
require_once '../includes/session.php';

// Get current page for active state
$current_page = basename($_SERVER['PHP_SELF']);

// Get user stats for header
$database = new Database();
$conn = $database->getConnection();
$user_id = $_SESSION['user_id'];

$order_count = $conn->query("SELECT COUNT(*) FROM orders WHERE user_id = $user_id")->fetchColumn();
$pending_orders = $conn->query("SELECT COUNT(*) FROM orders WHERE user_id = $user_id AND status = 'pending'")->fetchColumn();
$total_spent = $conn->query("SELECT SUM(total_amount) FROM orders WHERE user_id = $user_id AND status = 'completed'")->fetchColumn();
$total_spent = $total_spent ? $total_spent : 0;

// Check if user is service provider
$is_provider = $_SESSION['user_role'] == 4;
$service_requests = 0;
if ($is_provider) {
    $service_requests = $conn->query("SELECT COUNT(*) FROM service_requests WHERE provider_id = $user_id")->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Panel - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
    :root {
        --primary-color: #2196F3;
        --secondary-color: #1976D2;
        --accent-color: #03A9F4;
        --dark-color: #1565C0;
        --light-color: #f8f9fa;
        --success-color: #28a745;
        --warning-color: #ffc107;
        --danger-color: #dc3545;
        --sidebar-width: 280px;
        --header-height: 70px;
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
        min-height: 100vh;
        color: #333;
    }

    .user-container {
        display: flex;
        min-height: 100vh;
    }

    /* Sidebar Styles */
    .sidebar {
        width: var(--sidebar-width);
        background: linear-gradient(135deg, var(--primary-color) 0%, var(--dark-color) 100%);
        color: white;
        position: fixed;
        height: 100vh;
        overflow-y: auto;
        transition: all 0.3s ease;
        z-index: 1000;
        box-shadow: 4px 0 15px rgba(0,0,0,0.1);
    }

    .sidebar-header {
        padding: 1.5rem;
        text-align: center;
        border-bottom: 1px solid rgba(255,255,255,0.1);
    }

    .sidebar-brand {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.75rem;
    }

    .sidebar-brand i {
        font-size: 2rem;
        color: var(--accent-color);
    }

    .sidebar-brand h1 {
        font-size: 1.5rem;
        font-weight: 700;
        margin: 0;
        background: linear-gradient(45deg, #fff, #90CAF9);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .user-info {
        padding: 1.5rem;
        text-align: center;
        border-bottom: 1px solid rgba(255,255,255,0.1);
    }

    .user-avatar {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        background: linear-gradient(45deg, var(--accent-color), var(--primary-color));
        margin: 0 auto 1rem;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2rem;
        color: white;
        border: 3px solid rgba(255,255,255,0.2);
    }

    .user-name {
        font-size: 1.1rem;
        font-weight: 600;
        margin-bottom: 0.25rem;
    }

    .user-role {
        font-size: 0.9rem;
        opacity: 0.8;
        background: rgba(255,255,255,0.1);
        padding: 0.25rem 0.75rem;
        border-radius: 15px;
        display: inline-block;
    }

    .user-stats {
        padding: 1rem;
        background: rgba(255,255,255,0.1);
        border-radius: 10px;
        margin: 1rem 0;
    }

    .stat-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.5rem 0;
        font-size: 0.9rem;
    }

    .stat-value {
        font-weight: 600;
        color: var(--accent-color);
    }

    .sidebar-menu {
        padding: 1.5rem 0;
    }

    .menu-item {
        display: flex;
        align-items: center;
        padding: 1rem 1.5rem;
        color: rgba(255,255,255,0.8);
        text-decoration: none;
        transition: all 0.3s ease;
        border-left: 4px solid transparent;
    }

    .menu-item:hover {
        background: rgba(255,255,255,0.1);
        color: white;
        border-left-color: var(--accent-color);
    }

    .menu-item.active {
        background: rgba(255,255,255,0.15);
        color: white;
        border-left-color: var(--accent-color);
    }

    .menu-item i {
        width: 20px;
        margin-right: 1rem;
        font-size: 1.1rem;
    }

    .menu-text {
        flex: 1;
        font-weight: 500;
    }

    .menu-badge {
        background: var(--accent-color);
        color: white;
        padding: 0.25rem 0.5rem;
        border-radius: 10px;
        font-size: 0.8rem;
        font-weight: 600;
    }

    .sidebar-footer {
        padding: 1.5rem;
        border-top: 1px solid rgba(255,255,255,0.1);
        text-align: center;
    }

    .logout-btn {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        padding: 0.75rem 1.5rem;
        background: rgba(220, 53, 69, 0.2);
        color: white;
        text-decoration: none;
        border-radius: 8px;
        transition: all 0.3s ease;
    }

    .logout-btn:hover {
        background: rgba(220, 53, 69, 0.3);
        transform: translateY(-1px);
    }

    /* Main Content */
    .main-content {
        flex: 1;
        margin-left: var(--sidebar-width);
        padding: 2rem;
        transition: all 0.3s ease;
    }

    .content-header {
        background: white;
        padding: 1.5rem 2rem;
        border-radius: 15px;
        margin-bottom: 2rem;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .page-title {
        font-size: 2rem;
        font-weight: 700;
        color: var(--dark-color);
        margin: 0;
    }

    .user-stats-header {
        display: flex;
        gap: 1.5rem;
    }

    .stat-badge {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.75rem 1rem;
        background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
        color: white;
        border-radius: 8px;
        font-weight: 600;
    }

    .stat-badge i {
        font-size: 1.2rem;
    }

    .breadcrumb {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        color: #6c757d;
        margin-top: 0.5rem;
    }

    .breadcrumb a {
        color: var(--primary-color);
        text-decoration: none;
    }

    .breadcrumb i {
        font-size: 0.8rem;
    }

    /* Mobile Toggle */
    .menu-toggle {
        display: none;
        background: var(--primary-color);
        color: white;
        border: none;
        padding: 0.75rem;
        border-radius: 8px;
        cursor: pointer;
        font-size: 1.2rem;
    }

    /* Responsive */
    @media (max-width: 1024px) {
        .sidebar {
            transform: translateX(-100%);
        }
        
        .sidebar.open {
            transform: translateX(0);
        }
        
        .main-content {
            margin-left: 0;
        }
        
        .menu-toggle {
            display: block;
        }
        
        .user-stats-header {
            display: none;
        }
    }

    @media (max-width: 768px) {
        .main-content {
            padding: 1rem;
        }
        
        .content-header {
            flex-direction: column;
            gap: 1rem;
            text-align: center;
        }
        
        .sidebar {
            width: 100%;
        }
    }

    /* Custom Scrollbar */
    .sidebar::-webkit-scrollbar {
        width: 6px;
    }

    .sidebar::-webkit-scrollbar-track {
        background: rgba(255,255,255,0.1);
    }

    .sidebar::-webkit-scrollbar-thumb {
        background: rgba(255,255,255,0.3);
        border-radius: 3px;
    }

    .sidebar::-webkit-scrollbar-thumb:hover {
        background: rgba(255,255,255,0.5);
    }
    </style>
</head>
<body>
    <div class="user-container">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-brand">
                    <i class="fas fa-user"></i>
                    <h1><?php echo SITE_NAME; ?></h1>
                </div>
            </div>

            <div class="user-info">
                <div class="user-avatar">
                    <i class="fas fa-user-circle"></i>
                </div>
                <div class="user-name"><?php echo $_SESSION['user_name']; ?></div>
                <div class="user-role"><?php echo $is_provider ? 'Service Provider' : 'Customer'; ?></div>
                
                <div class="user-stats">
                    <div class="stat-item">
                        <span>Orders:</span>
                        <span class="stat-value"><?php echo $order_count; ?></span>
                    </div>
                    <div class="stat-item">
                        <span>Total Spent:</span>
                        <span class="stat-value">₦<?php echo number_format($total_spent, 2); ?></span>
                    </div>
                    <?php if ($is_provider): ?>
                    <div class="stat-item">
                        <span>Service Requests:</span>
                        <span class="stat-value"><?php echo $service_requests; ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <nav class="sidebar-menu">
                <a href="dashboard.php" class="menu-item <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                    <i class="fas fa-tachometer-alt"></i>
                    <span class="menu-text">Dashboard</span>
                </a>
                
                <a href="profile.php" class="menu-item <?php echo $current_page == 'profile.php' ? 'active' : ''; ?>">
                    <i class="fas fa-user-edit"></i>
                    <span class="menu-text">My Profile</span>
                </a>
                
                <a href="orders.php" class="menu-item <?php echo $current_page == 'orders.php' ? 'active' : ''; ?>">
                    <i class="fas fa-shopping-bag"></i>
                    <span class="menu-text">My Orders</span>
                    <?php if ($pending_orders > 0): ?>
                    <span class="menu-badge"><?php echo $pending_orders; ?></span>
                    <?php endif; ?>
                </a>
                
                <a href="service_requests.php" class="menu-item <?php echo $current_page == 'service_requests.php' ? 'active' : ''; ?>">
                    <i class="fas fa-clipboard-list"></i>
                    <span class="menu-text">Service Requests</span>
                </a>
                
                <?php if (!$is_provider): ?>
                <a href="become_provider.php" class="menu-item <?php echo $current_page == 'become_provider.php' ? 'active' : ''; ?>">
                    <i class="fas fa-briefcase"></i>
                    <span class="menu-text">Become Provider</span>
                    <span class="menu-badge">New</span>
                </a>
                <?php else: ?>
                <a href="provider_requests.php" class="menu-item <?php echo $current_page == 'provider_requests.php' ? 'active' : ''; ?>">
                    <i class="fas fa-tasks"></i>
                    <span class="menu-text">My Services</span>
                    <?php if ($service_requests > 0): ?>
                    <span class="menu-badge"><?php echo $service_requests; ?></span>
                    <?php endif; ?>
                </a>
                <?php endif; ?>
                
                <a href="../products.php" class="menu-item">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="menu-text">Shop Products</span>
                </a>
                
                <a href="../services.php" class="menu-item">
                    <i class="fas fa-concierge-bell"></i>
                    <span class="menu-text">Browse Services</span>
                </a>
                
                <a href="../logout.php" class="menu-item logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    <span class="menu-text">Logout</span>
                </a>
            </nav>

            <div class="sidebar-footer">
                <div class="quick-stats">
                    <div class="stat-item">
                        <i class="fas fa-star"></i>
                        <span>Member since: <?php echo date('M Y', strtotime($_SESSION['user_created_at'] ?? 'now')); ?></span>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="content-header">
                <div>
                    <h1 class="page-title">
                        <?php 
                        $page_titles = [
                            'dashboard.php' => '📊 User Dashboard',
                            'profile.php' => '👤 My Profile',
                            'orders.php' => '🛒 My Orders',
                            'service_requests.php' => '📋 Service Requests',
                            'become_provider.php' => '💼 Become Provider',
                            'provider_requests.php' => '🔧 My Services'
                        ];
                        echo $page_titles[$current_page] ?? 'User Panel';
                        ?>
                    </h1>
                    <div class="breadcrumb">
                        <a href="dashboard.php">Home</a>
                        <i class="fas fa-chevron-right"></i>
                        <span><?php echo $page_titles[$current_page] ?? 'User'; ?></span>
                    </div>
                </div>
                
                <div class="user-stats-header">
                    <div class="stat-badge">
                        <i class="fas fa-shopping-bag"></i>
                        <span><?php echo $order_count; ?> Orders</span>
                    </div>
                    <div class="stat-badge">
                        <i class="fas fa-money-bill-wave"></i>
                        <span>₦<?php echo number_format($total_spent, 2); ?></span>
                    </div>
                    <?php if ($is_provider): ?>
                    <div class="stat-badge">
                        <i class="fas fa-tasks"></i>
                        <span><?php echo $service_requests; ?> Requests</span>
                    </div>
                    <?php endif; ?>
                </div>
                
                <button class="menu-toggle" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
            </div>

            <div class="container">
                <?php if(isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
                </div>
                <?php endif; ?>
                
                <?php if(isset($_SESSION['error_message'])): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
                </div>
                <?php endif; ?>