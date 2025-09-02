<?php
require_once '../includes/session.php';

// Get current page for active state
$current_page = basename($_SERVER['PHP_SELF']);

// Get cashier stats for header
$database = new Database();
$conn = $database->getConnection();
$cashier_id = $_SESSION['user_id'];

$today_sales = $conn->query("SELECT COUNT(*) FROM orders WHERE cashier_id = $cashier_id AND DATE(created_at) = CURDATE()")->fetchColumn();
$today_revenue = $conn->query("SELECT SUM(total_amount) FROM orders WHERE cashier_id = $cashier_id AND DATE(created_at) = CURDATE() AND status = 'completed'")->fetchColumn();
$today_revenue = $today_revenue ? $today_revenue : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cashier Panel - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
    :root {
        --primary-color: #4CAF50;
        --secondary-color: #45a049;
        --accent-color: #8BC34A;
        --dark-color: #2E7D32;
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
        background: linear-gradient(135deg, #f1f8e9 0%, #dcedc8 100%);
        min-height: 100vh;
        color: #333;
    }

    .cashier-container {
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
        background: linear-gradient(45deg, #fff, #C5E1A5);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .cashier-info {
        padding: 1.5rem;
        text-align: center;
        border-bottom: 1px solid rgba(255,255,255,0.1);
    }

    .cashier-avatar {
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

    .cashier-name {
        font-size: 1.1rem;
        font-weight: 600;
        margin-bottom: 0.25rem;
    }

    .cashier-role {
        font-size: 0.9rem;
        opacity: 0.8;
        background: rgba(255,255,255,0.1);
        padding: 0.25rem 0.75rem;
        border-radius: 15px;
        display: inline-block;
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

    .cashier-stats {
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
        
        .cashier-stats {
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
    <div class="cashier-container">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-brand">
                    <i class="fas fa-cash-register"></i>
                    <h1><?php echo SITE_NAME; ?></h1>
                </div>
            </div>

            <div class="cashier-info">
                <div class="cashier-avatar">
                    <i class="fas fa-user-tie"></i>
                </div>
                <div class="cashier-name"><?php echo $_SESSION['user_name']; ?></div>
                <div class="cashier-role">Cashier</div>
            </div>

            <nav class="sidebar-menu">
                <a href="dashboard.php" class="menu-item <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                    <i class="fas fa-tachometer-alt"></i>
                    <span class="menu-text">Dashboard</span>
                </a>
                
                <a href="pos.php" class="menu-item <?php echo $current_page == 'pos.php' ? 'active' : ''; ?>">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="menu-text">POS System</span>
                    <span class="menu-badge">New</span>
                </a>
                
                <a href="transactions.php" class="menu-item <?php echo $current_page == 'transactions.php' ? 'active' : ''; ?>">
                    <i class="fas fa-receipt"></i>
                    <span class="menu-text">My Transactions</span>
                </a>
                
                <a href="../logout.php" class="menu-item logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    <span class="menu-text">Logout</span>
                </a>
            </nav>

            <div class="sidebar-footer">
                <div class="quick-stats">
                    <div class="stat-item">
                        <i class="fas fa-shopping-bag"></i>
                        <span>Today's Sales: <?php echo $today_sales; ?></span>
                    </div>
                    <div class="stat-item">
                        <i class="fas fa-money-bill-wave"></i>
                        <span>Revenue: ₦<?php echo number_format($today_revenue, 2); ?></span>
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
                            'dashboard.php' => '📊 Cashier Dashboard',
                            'pos.php' => '🛒 Point of Sale',
                            'transactions.php' => '💳 My Transactions',
                            'receipt.php' => '🧾 Receipt'
                        ];
                        echo $page_titles[$current_page] ?? 'Cashier Panel';
                        ?>
                    </h1>
                    <div class="breadcrumb">
                        <a href="dashboard.php">Home</a>
                        <i class="fas fa-chevron-right"></i>
                        <span><?php echo $page_titles[$current_page] ?? 'Cashier'; ?></span>
                    </div>
                </div>
                
                <div class="cashier-stats">
                    <div class="stat-badge">
                        <i class="fas fa-shopping-bag"></i>
                        <span><?php echo $today_sales; ?> Sales</span>
                    </div>
                    <div class="stat-badge">
                        <i class="fas fa-money-bill-wave"></i>
                        <span>₦<?php echo number_format($today_revenue, 2); ?></span>
                    </div>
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