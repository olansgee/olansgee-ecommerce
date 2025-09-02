<?php
require_once '../includes/session.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

$database = new Database();
$conn = $database->getConnection();
$functions = new Functions($conn);

$cashier_id = $_SESSION['user_id'];

// Get cashier statistics
$today_orders = $conn->query("SELECT COUNT(*) FROM orders WHERE cashier_id = $cashier_id AND DATE(created_at) = CURDATE()")->fetchColumn();
$today_revenue = $conn->query("SELECT SUM(total_amount) FROM orders WHERE cashier_id = $cashier_id AND DATE(created_at) = CURDATE() AND status = 'completed'")->fetchColumn();
$today_revenue = $today_revenue ? $today_revenue : 0;

$weekly_orders = $conn->query("SELECT COUNT(*) FROM orders WHERE cashier_id = $cashier_id AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn();
$weekly_revenue = $conn->query("SELECT SUM(total_amount) FROM orders WHERE cashier_id = $cashier_id AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND status = 'completed'")->fetchColumn();
$weekly_revenue = $weekly_revenue ? $weekly_revenue : 0;

$monthly_orders = $conn->query("SELECT COUNT(*) FROM orders WHERE cashier_id = $cashier_id AND MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())")->fetchColumn();
$monthly_revenue = $conn->query("SELECT SUM(total_amount) FROM orders WHERE cashier_id = $cashier_id AND MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE()) AND status = 'completed'")->fetchColumn();
$monthly_revenue = $monthly_revenue ? $monthly_revenue : 0;

$total_orders = $conn->query("SELECT COUNT(*) FROM orders WHERE cashier_id = $cashier_id")->fetchColumn();
$total_revenue = $conn->query("SELECT SUM(total_amount) FROM orders WHERE cashier_id = $cashier_id AND status = 'completed'")->fetchColumn();
$total_revenue = $total_revenue ? $total_revenue : 0;

// Get recent transactions for this cashier
$recent_orders = $conn->query("SELECT o.*, u.name as customer_name 
                              FROM orders o 
                              LEFT JOIN users u ON o.user_id = u.id 
                              WHERE o.cashier_id = $cashier_id 
                              ORDER BY o.created_at DESC 
                              LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

// Get today's sales data for chart
$today_sales_data = $conn->query("SELECT HOUR(created_at) as hour, COUNT(*) as orders, SUM(total_amount) as revenue 
                                 FROM orders 
                                 WHERE cashier_id = $cashier_id 
                                 AND DATE(created_at) = CURDATE() 
                                 AND status = 'completed'
                                 GROUP BY HOUR(created_at) 
                                 ORDER BY hour")->fetchAll(PDO::FETCH_ASSOC);

// Get popular products
$popular_products = $conn->query("SELECT p.name, COUNT(oi.product_id) as sales, SUM(oi.quantity) as quantity
                                 FROM order_items oi
                                 JOIN products p ON oi.product_id = p.id
                                 JOIN orders o ON oi.order_id = o.id
                                 WHERE o.cashier_id = $cashier_id
                                 AND o.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                                 GROUP BY oi.product_id
                                 ORDER BY sales DESC
                                 LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
?>
<?php include 'cashier_header.php'; ?>

<div class="dashboard-container">
    <div class="dashboard-header">
        <h1>🎯 Cashier Dashboard</h1>
        <p class="welcome-message">Welcome back, <strong><?php echo $_SESSION['user_name']; ?></strong>! Ready to serve customers?</p>
    </div>

    <!-- Statistics Grid -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-shopping-bag"></i>
            </div>
            <div class="stat-content">
                <h3>Today's Sales</h3>
                <p class="stat-number"><?php echo $today_orders; ?></p>
                <p class="stat-label">Orders</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-money-bill-wave"></i>
            </div>
            <div class="stat-content">
                <h3>Today's Revenue</h3>
                <p class="stat-number"><?php echo $functions->formatCurrency($today_revenue); ?></p>
                <p class="stat-label">Total Earnings</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-calendar-week"></i>
            </div>
            <div class="stat-content">
                <h3>Weekly Performance</h3>
                <p class="stat-number"><?php echo $weekly_orders; ?></p>
                <p class="stat-label">Orders this week</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-trophy"></i>
            </div>
            <div class="stat-content">
                <h3>Total Achievements</h3>
                <p class="stat-number"><?php echo $total_orders; ?></p>
                <p class="stat-label">All-time orders</p>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="dashboard-section">
        <div class="section-header">
            <h2>⚡ Quick Actions</h2>
            <p>Fast access to essential functions</p>
        </div>
        <div class="quick-actions-grid">
            <a href="pos.php" class="quick-action">
                <div class="action-icon">
                    <i class="fas fa-cash-register"></i>
                </div>
                <div class="action-content">
                    <h3>New Sale</h3>
                    <p>Start a new transaction</p>
                </div>
            </a>

            <a href="transactions.php" class="quick-action">
                <div class="action-icon">
                    <i class="fas fa-receipt"></i>
                </div>
                <div class="action-content">
                    <h3>View Transactions</h3>
                    <p>See all your sales</p>
                </div>
            </a>

            <a href="../products.php" class="quick-action">
                <div class="action-icon">
                    <i class="fas fa-box"></i>
                </div>
                <div class="action-content">
                    <h3>Products</h3>
                    <p>Browse inventory</p>
                </div>
            </a>

            <a href="#" onclick="window.print()" class="quick-action">
                <div class="action-icon">
                    <i class="fas fa-print"></i>
                </div>
                <div class="action-content">
                    <h3>Print Reports</h3>
                    <p>Generate daily summary</p>
                </div>
            </a>
        </div>
    </div>

    <!-- Recent Transactions -->
    <div class="dashboard-section">
        <div class="section-header">
            <h2>🔄 Recent Transactions</h2>
            <p>Your latest sales activities</p>
        </div>
        <div class="transactions-table-container">
            <?php if($recent_orders): ?>
            <table class="transactions-table">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($recent_orders as $order): ?>
                    <tr>
                        <td>
                            <div class="order-info">
                                <span class="order-icon">📋</span>
                                <span class="order-id">#<?php echo $order['id']; ?></span>
                            </div>
                        </td>
                        <td>
                            <span class="amount"><?php echo $functions->formatCurrency($order['total_amount']); ?></span>
                        </td>
                        <td>
                            <span class="status-badge status-<?php echo $order['status']; ?>">
                                <?php if($order['status'] == 'completed'): ?>✅
                                <?php elseif($order['status'] == 'pending'): ?>⏳
                                <?php else: ?>❌
                                <?php endif; ?>
                                <?php echo ucfirst($order['status']); ?>
                            </span>
                        </td>
                        <td>
                            <span class="transaction-time">
                                <?php echo date('H:i', strtotime($order['created_at'])); ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">🛒</div>
                <h3>No transactions yet</h3>
                <p>Start your first sale to see transactions here</p>
                <a href="pos.php" class="btn-primary">Start First Sale</a>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Performance Summary -->
    <div class="dashboard-section">
        <div class="section-header">
            <h2>⭐ Performance Summary</h2>
            <p>Your sales achievements</p>
        </div>
        <div class="performance-grid">
            <div class="performance-card">
                <div class="performance-icon">
                    <i class="fas fa-calendar-day"></i>
                </div>
                <div class="performance-content">
                    <h3>Daily Average</h3>
                    <p class="performance-value"><?php echo round($total_orders / max(1, date('d'))); ?> orders/day</p>
                </div>
            </div>

            <div class="performance-card">
                <div class="performance-icon">
                    <i class="fas fa-money-bill"></i>
                </div>
                <div class="performance-content">
                    <h3>Total Revenue</h3>
                    <p class="performance-value"><?php echo $functions->formatCurrency($total_revenue); ?></p>
                </div>
            </div>

            <div class="performance-card">
                <div class="performance-icon">
                    <i class="fas fa-bolt"></i>
                </div>
                <div class="performance-content">
                    <h3>Efficiency</h3>
                    <p class="performance-value"><?php echo $total_orders > 0 ? round($total_revenue / $total_orders, 2) : '0'; ?> avg/order</p>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.dashboard-container {
    max-width: 1200px;
    margin: 20px auto;
    padding: 15px;
}

.dashboard-header {
    background: linear-gradient(135deg, #4CAF50 0%, #45a049 100%);
    color: white;
    padding: 1.5rem;
    border-radius: 12px;
    margin-bottom: 1.5rem;
    text-align: center;
}

.dashboard-header h1 {
    margin: 0 0 0.5rem 0;
    font-size: 1.8rem;
    font-weight: 700;
}

.welcome-message {
    margin: 0;
    font-size: 1rem;
    opacity: 0.9;
}

/* Statistics Grid */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 1.5rem;
}

.stat-card {
    background: white;
    padding: 1.2rem;
    border-radius: 12px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.08);
    display: flex;
    align-items: center;
    gap: 1rem;
}

.stat-icon {
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, #4CAF50, #45a049);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.2rem;
}

.stat-content h3 {
    margin: 0 0 0.5rem 0;
    color: #6c757d;
    font-size: 0.9rem;
    font-weight: 600;
}

.stat-number {
    margin: 0;
    font-size: 1.5rem;
    font-weight: 700;
    color: #2c3e50;
}

.stat-label {
    margin: 0;
    color: #6c757d;
    font-size: 0.8rem;
}

/* Dashboard Sections */
.dashboard-content {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.dashboard-section {
    background: white;
    padding: 1.2rem;
    border-radius: 12px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.08);
}

.section-header {
    margin-bottom: 1.2rem;
    padding-bottom: 0.8rem;
    border-bottom: 2px solid #f1f3f4;
}

.section-header h2 {
    margin: 0 0 0.5rem 0;
    color: #2c3e50;
    font-size: 1.3rem;
}

.section-header p {
    margin: 0;
    color: #6c757d;
    font-size: 0.9rem;
}

/* Quick Actions */
.quick-actions-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
}

.quick-action {
    display: flex;
    align-items: center;
    padding: 1.2rem;
    background: #f8f9fa;
    border-radius: 10px;
    text-decoration: none;
    color: #2c3e50;
    transition: all 0.3s ease;
    gap: 1rem;
}

.quick-action:hover {
    background: #e9ecef;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.action-icon {
    width: 45px;
    height: 45px;
    background: linear-gradient(135deg, #4CAF50, #45a049);
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.1rem;
}

.action-content h3 {
    margin: 0 0 0.5rem 0;
    font-size: 1rem;
}

.action-content p {
    margin: 0;
    color: #6c757d;
    font-size: 0.8rem;
}

/* Transactions Table */
.transactions-table-container {
    overflow-x: auto;
}

.transactions-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.9rem;
}

.transactions-table th {
    background: #f8f9fa;
    padding: 0.8rem;
    text-align: left;
    font-weight: 600;
    color: #6c757d;
    border-bottom: 2px solid #dee2e6;
    white-space: nowrap;
}

.transactions-table td {
    padding: 0.8rem;
    border-bottom: 1px solid #e9ecef;
    white-space: nowrap;
}

.transactions-table tr:hover {
    background: #f8f9fa;
}

.order-info {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.order-icon {
    font-size: 1.1rem;
}

.order-id {
    font-weight: 600;
    color: #2c3e50;
}

.amount {
    font-weight: 700;
    color: #2c3e50;
}

.status-badge {
    padding: 0.3rem 0.6rem;
    border-radius: 8px;
    font-size: 0.8rem;
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
}

.status-completed {
    background: #d4edda;
    color: #155724;
}

.status-pending {
    background: #fff3cd;
    color: #856404;
}

.status-cancelled {
    background: #f8d7da;
    color: #721c24;
}

.transaction-time {
    color: #6c757d;
    font-size: 0.9rem;
}

/* Performance Grid */
.performance-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
}

.performance-card {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1.2rem;
    background: #f8f9fa;
    border-radius: 10px;
}

.performance-icon {
    width: 45px;
    height: 45px;
    background: linear-gradient(135deg, #4CAF50, #45a049);
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.1rem;
}

.performance-content h3 {
    margin: 0 0 0.5rem 0;
    color: #6c757d;
    font-size: 0.9rem;
    font-weight: 600;
}

.performance-value {
    margin: 0;
    font-size: 1.1rem;
    font-weight: 700;
    color: #2c3e50;
}

/* Empty States */
.empty-state {
    text-align: center;
    padding: 2rem;
    color: #6c757d;
}

.empty-icon {
    font-size: 3rem;
    margin-bottom: 1rem;
    opacity: 0.5;
}

.empty-state h3 {
    margin: 0 0 1rem 0;
    color: #6c757d;
    font-size: 1.2rem;
}

.empty-state p {
    margin: 0 0 1.5rem 0;
    font-size: 0.9rem;
}

.btn-primary {
    padding: 0.7rem 1.5rem;
    background: #4CAF50;
    color: white;
    border: none;
    border-radius: 6px;
    text-decoration: none;
    font-weight: 500;
    display: inline-block;
    transition: background 0.3s;
}

.btn-primary:hover {
    background: #45a049;
}

/* Responsive Design */
@media (max-width: 1024px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .quick-actions-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .performance-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 768px) {
    .dashboard-container {
        padding: 10px;
        margin-top: 50px;
    }
    
    .dashboard-header {
        padding: 1rem;
    }
    
    .dashboard-header h1 {
        font-size: 1.5rem;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .quick-actions-grid {
        grid-template-columns: 1fr;
    }
    
    .performance-grid {
        grid-template-columns: 1fr;
    }
    
    .stat-card {
        padding: 1rem;
    }
    
    .dashboard-section {
        padding: 1rem;
    }
    
    .transactions-table {
        font-size: 0.8rem;
    }
    
    .transactions-table th,
    .transactions-table td {
        padding: 0.6rem;
    }
    
    .section-header h2 {
        font-size: 1.2rem;
    }
}

@media (max-width: 480px) {
    .dashboard-header h1 {
        font-size: 1.3rem;
    }
    
    .welcome-message {
        font-size: 0.9rem;
    }
    
    .stat-icon {
        width: 40px;
        height: 40px;
        font-size: 1rem;
    }
    
    .stat-number {
        font-size: 1.3rem;
    }
    
    .action-icon {
        width: 40px;
        height: 40px;
        font-size: 1rem;
    }
    
    .performance-icon {
        width: 40px;
        height: 40px;
        font-size: 1rem;
    }
    
    .performance-value {
        font-size: 1rem;
    }
    
    .transactions-table {
        font-size: 0.7rem;
    }
    
    .transactions-table th,
    .transactions-table td {
        padding: 0.5rem;
    }
    
    /* Simplify table for very small screens */
    @media (max-width: 360px) {
        .transactions-table th:nth-child(2),
        .transactions-table td:nth-child(2) {
            display: none;
        }
    }
}
</style>

<script>
// Auto-refresh dashboard every 2 minutes
setTimeout(() => {
    window.location.reload();
}, 120000);

// Initialize animations
document.addEventListener('DOMContentLoaded', function() {
    // Add hover effects to quick actions
    const quickActions = document.querySelectorAll('.quick-action');
    quickActions.forEach(action => {
        action.addEventListener('mouseenter', function() {
            this.querySelector('.action-icon').style.transform = 'scale(1.1)';
        });
        action.addEventListener('mouseleave', function() {
            this.querySelector('.action-icon').style.transform = 'scale(1)';
        });
    });
});
</script>

<?php include 'cashier_footer.php'; ?>