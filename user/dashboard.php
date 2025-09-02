<?php
require_once '../includes/session.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

$database = new Database();
$conn = $database->getConnection();
$functions = new Functions($conn);

$user_id = $_SESSION['user_id'];

// Get user statistics
$total_orders = $conn->query("SELECT COUNT(*) FROM orders WHERE user_id = $user_id")->fetchColumn();
$pending_orders = $conn->query("SELECT COUNT(*) FROM orders WHERE user_id = $user_id AND status = 'pending'")->fetchColumn();
$completed_orders = $conn->query("SELECT COUNT(*) FROM orders WHERE user_id = $user_id AND status = 'completed'")->fetchColumn();

// Get recent orders
$recent_orders = $conn->query("SELECT * FROM orders WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

// Check if user is service provider
$is_provider = $_SESSION['user_role'] == 4;
if($is_provider) {
    $service_stats = $conn->query("SELECT COUNT(*) FROM service_requests WHERE provider_id = $user_id")->fetchColumn();
    $pending_services = $conn->query("SELECT COUNT(*) FROM service_requests WHERE provider_id = $user_id AND status = 'pending'")->fetchColumn();
    $completed_services = $conn->query("SELECT COUNT(*) FROM service_requests WHERE provider_id = $user_id AND status = 'completed'")->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3f37c9;
            --success: #4cc9f0;
            --info: #4895ef;
            --warning: #f72585;
            --danger: #e63946;
            --light: #f8f9fa;
            --dark: #212529;
            --gray: #6c757d;
            --light-gray: #e9ecef;
        }
        
        .dashboard-container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 15px;
        }
        
        .dashboard-header {
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--light-gray);
        }
        
        .welcome-text h1 {
            font-size: 24px;
            color: var(--dark);
            margin-bottom: 5px;
        }
        
        .welcome-text p {
            color: var(--gray);
            font-size: 14px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 12px;
            margin-bottom: 20px;
        }
        
        .stat-card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            padding: 15px;
            transition: transform 0.3s ease;
            display: flex;
            flex-direction: column;
            text-align: center;
        }
        
        .stat-card-header {
            margin-bottom: 10px;
        }
        
        .stat-icon {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            margin: 0 auto;
        }
        
        .orders-icon { background-color: rgba(67, 97, 238, 0.1); color: var(--primary); }
        .pending-icon { background-color: rgba(247, 37, 133, 0.1); color: var(--warning); }
        .completed-icon { background-color: rgba(76, 201, 240, 0.1); color: var(--success); }
        .services-icon { background-color: rgba(73, 149, 239, 0.1); color: var(--info); }
        
        .stat-value {
            font-size: 22px;
            font-weight: bold;
            color: var(--dark);
            margin: 5px 0;
        }
        
        .stat-title {
            color: var(--gray);
            font-size: 12px;
            margin-top: 5px;
        }
        
        .recent-section, .service-section {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            padding: 15px;
            margin-bottom: 15px;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--light-gray);
        }
        
        .section-title {
            font-size: 18px;
            color: var(--dark);
            display: flex;
            align-items: center;
        }
        
        .section-title i {
            margin-right: 8px;
            color: var(--primary);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 14px;
        }
        
        table th, table td {
            padding: 10px 8px;
            text-align: left;
            border-bottom: 1px solid var(--light-gray);
        }
        
        table th {
            background-color: var(--light);
            color: var(--dark);
            font-weight: 600;
            font-size: 12px;
        }
        
        table tr:hover {
            background-color: rgba(67, 97, 238, 0.05);
        }
        
        .status {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 500;
            display: inline-block;
        }
        
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .status-completed {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-processing {
            background-color: #cce5ff;
            color: #004085;
        }
        
        .btn-small {
            padding: 5px 10px;
            background-color: var(--primary);
            color: white;
            border-radius: 4px;
            text-decoration: none;
            font-size: 12px;
            transition: background-color 0.3s;
            display: inline-block;
        }
        
        .btn-small:hover {
            background-color: var(--secondary);
        }
        
        .btn-primary {
            padding: 8px 16px;
            background-color: var(--primary);
            color: white;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 500;
            display: inline-block;
            transition: background-color 0.3s;
            font-size: 14px;
        }
        
        .btn-primary:hover {
            background-color: var(--secondary);
        }
        
        .service-section {
            text-align: center;
            padding: 20px;
        }
        
        .service-section h2 {
            margin-bottom: 8px;
            color: var(--dark);
            font-size: 18px;
        }
        
        .service-section p {
            margin-bottom: 15px;
            color: var(--gray);
            font-size: 14px;
        }
        
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 12px;
            margin-bottom: 20px;
        }
        
        .action-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: white;
            padding: 15px 10px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            text-decoration: none;
            color: var(--dark);
            transition: all 0.3s ease;
            text-align: center;
        }
        
        .action-btn:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
        }
        
        .action-btn i {
            font-size: 20px;
            margin-bottom: 8px;
            color: var(--primary);
        }
        
        .action-btn:hover i {
            color: white;
        }
        
        .action-btn span {
            font-size: 12px;
        }
        
        /* Mobile Navigation */
        .mobile-nav-toggle {
            display: none;
            position: fixed;
            top: 15px;
            right: 15px;
            z-index: 9999;
            background: var(--primary);
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .dashboard-container {
                padding: 10px;
                margin-top: 50px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .quick-actions {
                grid-template-columns: repeat(2, 1fr);
            }
            
            table {
                display: block;
                overflow-x: auto;
                white-space: nowrap;
            }
            
            .section-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            
            .welcome-text h1 {
                font-size: 20px;
            }
            
            .stat-value {
                font-size: 18px;
            }
            
            .mobile-nav-toggle {
                display: flex;
            }
        }
        
        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .quick-actions {
                grid-template-columns: 1fr;
            }
            
            .stat-card {
                flex-direction: row;
                align-items: center;
                text-align: left;
                gap: 10px;
            }
            
            .stat-icon {
                margin: 0;
            }
            
            .stat-value {
                font-size: 16px;
            }
            
            .stat-title {
                font-size: 11px;
            }
            
            table th, table td {
                padding: 8px 5px;
                font-size: 12px;
            }
        }
    </style>
</head>
<body>
    <!-- Mobile Navigation Toggle -->
    <button class="mobile-nav-toggle" id="mobileNavToggle">
        <i class="fas fa-bars"></i>
    </button>

    <?php include 'user_header.php'; ?>

    <div class="dashboard-container">
        <!-- Dashboard Header -->
        <div class="dashboard-header">
            <div class="welcome-text">
                <h1>Welcome back, <?php echo $_SESSION['user_name']; ?>!</h1>
                <p>Here's what's happening with your account today.</p>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <h2 style="margin-bottom: 12px; color: var(--dark); font-size: 18px;">
            <i class="fas fa-bolt" style="color: var(--warning); margin-right: 8px;"></i>Quick Actions
        </h2>
        <div class="quick-actions">
            <a href="products.php" class="action-btn">
                <i class="fas fa-shopping-cart"></i>
                <span>Shop Products</span>
            </a>
            <a href="services.php" class="action-btn">
                <i class="fas fa-concierge-bell"></i>
                <span>Request Service</span>
            </a>
            <a href="orders.php" class="action-btn">
                <i class="fas fa-history"></i>
                <span>Order History</span>
            </a>
            <a href="profile.php" class="action-btn">
                <i class="fas fa-user-cog"></i>
                <span>Update Profile</span>
            </a>
        </div>
        
        <!-- Stats Overview -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon orders-icon">
                    <i class="fas fa-shopping-bag"></i>
                </div>
                <div>
                    <div class="stat-value"><?php echo $total_orders; ?></div>
                    <div class="stat-title">Total Orders</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon pending-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div>
                    <div class="stat-value"><?php echo $pending_orders; ?></div>
                    <div class="stat-title">Pending Orders</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon completed-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div>
                    <div class="stat-value"><?php echo $completed_orders; ?></div>
                    <div class="stat-title">Completed Orders</div>
                </div>
            </div>
            
            <?php if($is_provider): ?>
            <div class="stat-card">
                <div class="stat-icon services-icon">
                    <i class="fas fa-tools"></i>
                </div>
                <div>
                    <div class="stat-value"><?php echo $service_stats; ?></div>
                    <div class="stat-title">Service Requests</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon pending-icon">
                    <i class="fas fa-hourglass-half"></i>
                </div>
                <div>
                    <div class="stat-value"><?php echo $pending_services; ?></div>
                    <div class="stat-title">Pending Services</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon completed-icon">
                    <i class="fas fa-check-double"></i>
                </div>
                <div>
                    <div class="stat-value"><?php echo $completed_services; ?></div>
                    <div class="stat-title">Completed Services</div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Recent Orders -->
        <div class="recent-section">
            <div class="section-header">
                <h2 class="section-title"><i class="fas fa-history"></i> Recent Orders</h2>
                <a href="orders.php" class="btn-small">View All</a>
            </div>
            
            <?php if($recent_orders): ?>
            <table>
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($recent_orders as $order): ?>
                    <tr>
                        <td>#<?php echo $order['id']; ?></td>
                        <td><?php echo $functions->formatCurrency($order['total_amount']); ?></td>
                        <td><span class="status status-<?php echo $order['status']; ?>"><?php echo ucfirst($order['status']); ?></span></td>
                        <td><?php echo date('M j, Y H:i', strtotime($order['created_at'])); ?></td>
                        <td><a href="orders.php?view=<?php echo $order['id']; ?>" class="btn-small">View</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <p>No orders found.</p>
            <?php endif; ?>
        </div>

        <?php if(!$is_provider): ?>
        <div class="service-section">
            <h2><i class="fas fa-tools"></i> Become a Service Provider</h2>
            <p>Offer your services to our customers and earn money!</p>
            <a href="become_provider.php" class="btn-primary">Apply Now</a>
        </div>
        <?php endif; ?>
    </div>

    <script src="../assets/js/main.js"></script>
    <script>
    // Mobile navigation toggle
    document.addEventListener('DOMContentLoaded', function() {
        const mobileNavToggle = document.getElementById('mobileNavToggle');
        const header = document.querySelector('header');
        
        if (mobileNavToggle && header) {
            mobileNavToggle.addEventListener('click', function() {
                header.classList.toggle('nav-open');
                document.body.classList.toggle('no-scroll');
            });
        }
        
        // Close menu when clicking outside
        document.addEventListener('click', function(event) {
            if (header && header.classList.contains('nav-open') && 
                !header.contains(event.target) && 
                event.target !== mobileNavToggle &&
                !mobileNavToggle.contains(event.target)) {
                header.classList.remove('nav-open');
                document.body.classList.remove('no-scroll');
            }
        });
    });
    </script>
</body>
</html>