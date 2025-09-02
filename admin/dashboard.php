<?php
require_once '../includes/session.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

$database = new Database();
$conn = $database->getConnection();
$functions = new Functions($conn);

// Get statistics
$users_count = $conn->query("SELECT COUNT(*) FROM users WHERE role IN (3,4)")->fetchColumn();
$cashiers_count = $conn->query("SELECT COUNT(*) FROM users WHERE role = 2")->fetchColumn();
$products_count = $conn->query("SELECT COUNT(*) FROM products")->fetchColumn();
$services_count = $conn->query("SELECT COUNT(*) FROM services")->fetchColumn();
$orders_count = $conn->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$pending_orders = $conn->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();

$total_revenue = $conn->query("SELECT SUM(total_amount) FROM orders WHERE status = 'completed'")->fetchColumn();
$total_revenue = $total_revenue ? $total_revenue : 0;

$today_revenue = $conn->query("SELECT SUM(total_amount) FROM orders WHERE status = 'completed' AND DATE(created_at) = CURDATE()")->fetchColumn();
$today_revenue = $today_revenue ? $today_revenue : 0;

// Get recent transactions with icons
$recent_orders = $conn->query("SELECT o.*, u.name as customer_name 
                              FROM orders o 
                              LEFT JOIN users u ON o.user_id = u.id 
                              ORDER BY o.created_at DESC 
                              LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);

// Get sales data for chart (last 7 days)
$sales_data = $conn->query("SELECT DATE(created_at) as date, SUM(total_amount) as revenue 
                           FROM orders 
                           WHERE status = 'completed' 
                           AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                           GROUP BY DATE(created_at) 
                           ORDER BY date DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<?php include 'admin_header.php'; ?>

<div class="dashboard-container">
    <div class="dashboard-header">
        <h1>📊 Admin Dashboard</h1>
        <p>Welcome back, <strong><?php echo $_SESSION['user_name']; ?></strong>! System overview and quick actions.</p>
    </div>
    
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">👥</div>
            <div class="stat-content">
                <h3>Total Users</h3>
                <p><?php echo $users_count; ?></p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">💼</div>
            <div class="stat-content">
                <h3>Cashiers</h3>
                <p><?php echo $cashiers_count; ?></p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">📦</div>
            <div class="stat-content">
                <h3>Products</h3>
                <p><?php echo $products_count; ?></p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">🔧</div>
            <div class="stat-content">
                <h3>Services</h3>
                <p><?php echo $services_count; ?></p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">💰</div>
            <div class="stat-content">
                <h3>Total Revenue</h3>
                <p><?php echo $functions->formatCurrency($total_revenue); ?></p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">📈</div>
            <div class="stat-content">
                <h3>Today's Revenue</h3>
                <p><?php echo $functions->formatCurrency($today_revenue); ?></p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">🛒</div>
            <div class="stat-content">
                <h3>Total Orders</h3>
                <p><?php echo $orders_count; ?></p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">⏳</div>
            <div class="stat-content">
                <h3>Pending Orders</h3>
                <p><?php echo $pending_orders; ?></p>
            </div>
        </div>
    </div>

    <div class="dashboard-grid">
        <!-- Recent Transactions -->
        <div class="dashboard-card">
            <h2>🔄 Recent Transactions</h2>
            <div class="transactions-list">
                <?php if($recent_orders): ?>
                <table class="transactions-table">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($recent_orders as $order): ?>
                        <tr>
                            <td>
                                <span class="order-icon">📋</span>
                                #<?php echo $order['id']; ?>
                            </td>
                            <td><?php echo $order['customer_name'] ?: 'Walk-in'; ?></td>
                            <td><?php echo $functions->formatCurrency($order['total_amount']); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $order['status']; ?>">
                                    <?php if($order['status'] == 'completed'): ?>✅
                                    <?php elseif($order['status'] == 'pending'): ?>⏳
                                    <?php else: ?>❌
                                    <?php endif; ?>
                                    <?php echo ucfirst($order['status']); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p class="no-data">No recent transactions</p>
                <?php endif; ?>
            </div>
            <div class="card-footer">
                <a href="transactions.php" class="view-all-link">View All Transactions →</a>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="dashboard-card">
            <h2>⚡ Quick Actions</h2>
            <div class="quick-actions-grid">
                <a href="products.php" class="quick-action">
                    <span class="action-icon">📦</span>
                    <span class="action-text">Manage Products</span>
                </a>
                <a href="services.php" class="quick-action">
                    <span class="action-icon">🔧</span>
                    <span class="action-text">Manage Services</span>
                </a>
                <a href="cashiers.php" class="quick-action">
                    <span class="action-icon">💼</span>
                    <span class="action-text">Manage Cashiers</span>
                </a>
                <a href="users.php" class="quick-action">
                    <span class="action-icon">👥</span>
                    <span class="action-text">Manage Users</span>
                </a>
                <a href="../cashier/pos.php" class="quick-action">
                    <span class="action-icon">🖥️</span>
                    <span class="action-text">POS System</span>
                </a>
                <a href="service_requests.php" class="quick-action">
                    <span class="action-icon">📋</span>
                    <span class="action-text">Service Requests</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Revenue Chart -->
    <div class="dashboard-card">
        <h2>📈 Revenue Overview (Last 7 Days)</h2>
        <div class="revenue-chart">
            <?php if($sales_data): ?>
            <div class="chart-bars">
                <?php 
                $max_revenue = max(array_column($sales_data, 'revenue')) ?: 1;
                foreach($sales_data as $data): 
                    $height = ($data['revenue'] / $max_revenue) * 120;
                ?>
                <div class="chart-bar">
                    <div class="bar" style="height: <?php echo $height; ?>px"></div>
                    <div class="bar-label"><?php echo $functions->formatCurrency($data['revenue']); ?></div>
                    <div class="bar-date"><?php echo date('M j', strtotime($data['date'])); ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <p class="no-data">No revenue data available</p>
            <?php endif; ?>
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
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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

.dashboard-header p {
    margin: 0;
    opacity: 0.9;
    font-size: 1rem;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin: 1.5rem 0;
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
    font-size: 2rem;
    width: 50px;
    height: 50px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 10px;
    color: white;
}

.stat-content h3 {
    margin: 0 0 0.5rem 0;
    color: #6c757d;
    font-size: 0.9rem;
    font-weight: 600;
}

.stat-content p {
    margin: 0;
    font-size: 1.5rem;
    font-weight: bold;
    color: #2c3e50;
}

.dashboard-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 1.5rem;
    margin: 1.5rem 0;
}

.dashboard-card {
    background: white;
    padding: 1.2rem;
    border-radius: 12px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.08);
}

.dashboard-card h2 {
    margin: 0 0 1.2rem 0;
    color: #2c3e50;
    border-bottom: 2px solid #3498db;
    padding-bottom: 0.5rem;
    font-size: 1.3rem;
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
}

.transactions-table td {
    padding: 0.8rem;
    border-bottom: 1px solid #e9ecef;
}

.transactions-table tr:hover {
    background: #f8f9fa;
}

.order-icon {
    margin-right: 0.5rem;
}

.status-badge {
    padding: 0.3rem 0.6rem;
    border-radius: 12px;
    font-size: 0.8rem;
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
}

.quick-actions-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
    gap: 1rem;
}

.quick-action {
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 1.2rem 0.8rem;
    background: #f8f9fa;
    border-radius: 8px;
    text-decoration: none;
    color: #2c3e50;
    transition: all 0.3s ease;
    text-align: center;
}

.quick-action:hover {
    background: #e9ecef;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.action-icon {
    font-size: 1.8rem;
    margin-bottom: 0.5rem;
}

.action-text {
    font-weight: 500;
    font-size: 0.9rem;
}

.card-footer {
    margin-top: 1.2rem;
    padding-top: 1rem;
    border-top: 1px solid #e9ecef;
    text-align: center;
}

.view-all-link {
    color: #3498db;
    text-decoration: none;
    font-weight: 500;
    font-size: 0.9rem;
}

.view-all-link:hover {
    text-decoration: underline;
}

.revenue-chart {
    margin-top: 1rem;
}

.chart-bars {
    display: flex;
    align-items: end;
    gap: 1rem;
    height: 160px;
    padding: 1rem 0;
}

.chart-bar {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.5rem;
    flex: 1;
}

.bar {
    width: 35px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 4px 4px 0 0;
    transition: height 0.3s ease;
}

.bar:hover {
    background: linear-gradient(135deg, #5a67d8 0%, #6b46c1 100%);
}

.bar-label {
    font-size: 0.8rem;
    font-weight: 600;
    color: #2c3e50;
    text-align: center;
}

.bar-date {
    font-size: 0.8rem;
    color: #6c757d;
}

.no-data {
    text-align: center;
    color: #6c757d;
    font-style: italic;
    padding: 2rem;
    font-size: 0.9rem;
}

/* Responsive Design */
@media (max-width: 1024px) {
    .dashboard-grid {
        grid-template-columns: 1fr;
    }
    
    .stats-grid {
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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
        grid-template-columns: repeat(2, 1fr);
    }
    
    .quick-actions-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .transactions-table {
        font-size: 0.8rem;
    }
    
    .chart-bars {
        gap: 0.8rem;
    }
    
    .bar {
        width: 30px;
    }
}

@media (max-width: 480px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .quick-actions-grid {
        grid-template-columns: 1fr;
    }
    
    .dashboard-header h1 {
        font-size: 1.3rem;
    }
    
    .stat-card {
        padding: 1rem;
    }
    
    .stat-icon {
        font-size: 1.5rem;
        width: 40px;
        height: 40px;
    }
    
    .stat-content p {
        font-size: 1.3rem;
    }
    
    .transactions-table {
        font-size: 0.7rem;
    }
    
    .transactions-table th,
    .transactions-table td {
        padding: 0.6rem;
    }
    
    /* Simplify table for very small screens */
    @media (max-width: 360px) {
        .transactions-table th:nth-child(2),
        .transactions-table td:nth-child(2) {
            display: none;
        }
    }
    
    .chart-bars {
        gap: 0.5rem;
    }
    
    .bar {
        width: 25px;
    }
    
    .bar-label {
        font-size: 0.7rem;
    }
    
    .bar-date {
        font-size: 0.7rem;
    }
}
</style>

<script>
// Auto-refresh dashboard every 2 minutes
setTimeout(() => {
    window.location.reload();
}, 120000); // 2 minutes
</script>

<?php include 'admin_footer.php'; ?>