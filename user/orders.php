<?php
require_once '../includes/session.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

$database = new Database();
$conn = $database->getConnection();
$functions = new Functions($conn);

$user_id = $_SESSION['user_id'];

// Get user orders
$orders_query = "SELECT o.*, c.name as cashier_name 
                FROM orders o 
                LEFT JOIN users c ON o.cashier_id = c.id 
                WHERE o.user_id = :user_id 
                ORDER BY o.created_at DESC";
$orders_stmt = $conn->prepare($orders_query);
$orders_stmt->bindParam(':user_id', $user_id);
$orders_stmt->execute();
$orders = $orders_stmt->fetchAll(PDO::FETCH_ASSOC);

// View order details
if(isset($_GET['view'])) {
    $order_id = intval($_GET['view']);
    
    $order_query = "SELECT o.*, c.name as cashier_name 
                   FROM orders o 
                   LEFT JOIN users c ON o.cashier_id = c.id 
                   WHERE o.id = :order_id AND o.user_id = :user_id";
    $order_stmt = $conn->prepare($order_query);
    $order_stmt->bindParam(':order_id', $order_id);
    $order_stmt->bindParam(':user_id', $user_id);
    $order_stmt->execute();
    $order = $order_stmt->fetch(PDO::FETCH_ASSOC);
    
    if($order) {
        $items_query = "SELECT oi.*, p.name as product_name, p.image as product_image 
                       FROM order_items oi 
                       JOIN products p ON oi.product_id = p.id 
                       WHERE oi.order_id = :order_id";
        $items_stmt = $conn->prepare($items_query);
        $items_stmt->bindParam(':order_id', $order_id);
        $items_stmt->execute();
        $order_items = $items_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/orders.css">
</head>
<body>
    <?php include 'user_header.php'; ?>

    <div class="container">
        <h1>My Orders</h1>
        
        <?php if(isset($_GET['view']) && $order): ?>
        <!-- Order Details View -->
        <div class="order-details-view">
            <div class="order-header">
                <h2>Order #<?php echo $order['id']; ?></h2>
                <a href="orders.php" class="btn-back">← Back to Orders</a>
            </div>
            
            <div class="order-info-grid">
                <div class="info-card">
                    <h3>Order Information</h3>
                    <div class="info-item">
                        <strong>Date:</strong> <?php echo date('M j, Y H:i', strtotime($order['created_at'])); ?>
                    </div>
                    <div class="info-item">
                        <strong>Status:</strong> 
                        <span class="status-<?php echo $order['status']; ?>">
                            <?php echo ucfirst($order['status']); ?>
                        </span>
                    </div>
                    <div class="info-item">
                        <strong>Cashier:</strong> <?php echo $order['cashier_name'] ?: 'System'; ?>
                    </div>
                    <div class="info-item">
                        <strong>Payment Method:</strong> <?php echo ucfirst($order['payment_method']); ?>
                    </div>
                </div>
                
                <div class="info-card">
                    <h3>Order Summary</h3>
                    <div class="info-item">
                        <strong>Total Amount:</strong> <?php echo $functions->formatCurrency($order['total_amount']); ?>
                    </div>
                    <div class="info-item">
                        <strong>Items Count:</strong> <?php echo count($order_items); ?> items
                    </div>
                </div>
            </div>

            <div class="order-items-section">
                <h3>Order Items</h3>
                <div class="items-grid">
                    <?php foreach($order_items as $item): ?>
                    <div class="order-item-card">
                        <img src="../uploads/products/<?php echo $item['product_image']; ?>" 
                             alt="<?php echo htmlspecialchars($item['product_name']); ?>"
                             onerror="this.src='../assets/images/default-product.jpg'">
                        <div class="item-details">
                            <h4><?php echo htmlspecialchars($item['product_name']); ?></h4>
                            <div class="item-meta">
                                <span>Quantity: <?php echo $item['quantity']; ?></span>
                                <span>Price: <?php echo $functions->formatCurrency($item['price']); ?></span>
                                <span>Total: <?php echo $functions->formatCurrency($item['total']); ?></span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <?php else: ?>
        <!-- Orders List View -->
        <div class="orders-list-view">
            <?php if($orders): ?>
            <div class="orders-grid">
                <?php foreach($orders as $order): ?>
                <div class="order-card">
                    <div class="order-card-header">
                        <h3>Order #<?php echo $order['id']; ?></h3>
                        <span class="status-<?php echo $order['status']; ?>">
                            <?php echo ucfirst($order['status']); ?>
                        </span>
                    </div>
                    
                    <div class="order-card-body">
                        <div class="order-info">
                            <div class="info-row">
                                <span>Date:</span>
                                <span><?php echo date('M j, Y', strtotime($order['created_at'])); ?></span>
                            </div>
                            <div class="info-row">
                                <span>Amount:</span>
                                <span class="price"><?php echo $functions->formatCurrency($order['total_amount']); ?></span>
                            </div>
                            <div class="info-row">
                                <span>Payment:</span>
                                <span><?php echo ucfirst($order['payment_method']); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="order-card-footer">
                        <a href="orders.php?view=<?php echo $order['id']; ?>" class="btn-view-details">
                            View Details
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="empty-orders">
                <div class="empty-icon">📦</div>
                <h3>No Orders Yet</h3>
                <p>You haven't placed any orders yet. Start shopping to see your orders here.</p>
                <a href="../products.php" class="btn-primary">Start Shopping</a>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <script>
    // JavaScript for orders page
    document.addEventListener('DOMContentLoaded', function() {
        // Add any interactive functionality here
        console.log('Orders page loaded');
        
        // Auto-hide alerts
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            setTimeout(() => {
                alert.style.opacity = '0';
                alert.style.transition = 'opacity 0.5s ease-in-out';
                setTimeout(() => alert.remove(), 500);
            }, 5000);
        });
    });

    // Print order details
    function printOrder() {
        window.print();
    }

    // Export order as PDF (placeholder)
    function exportOrderPDF() {
        alert('PDF export functionality would be implemented here');
    }
    </script>

    <style>
    .orders-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
        gap: 1.5rem;
        margin-top: 2rem;
    }

    .order-card {
        background: white;
        border-radius: 12px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        overflow: hidden;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .order-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 24px rgba(0,0,0,0.15);
    }

    .order-card-header {
        padding: 1.5rem;
        background: #f8f9fa;
        border-bottom: 1px solid #e9ecef;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .order-card-header h3 {
        margin: 0;
        color: #2c3e50;
        font-size: 1.1rem;
    }

    .order-card-body {
        padding: 1.5rem;
    }

    .order-info {
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
    }

    .info-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.5rem 0;
    }

    .info-row:not(:last-child) {
        border-bottom: 1px solid #f1f3f4;
    }

    .price {
        font-weight: bold;
        color: #e74c3c;
        font-size: 1.1rem;
    }

    .order-card-footer {
        padding: 1rem 1.5rem;
        background: #f8f9fa;
        border-top: 1px solid #e9ecef;
        text-align: center;
    }

    .btn-view-details {
        display: inline-block;
        padding: 0.75rem 1.5rem;
        background: #3498db;
        color: white;
        text-decoration: none;
        border-radius: 6px;
        font-weight: 500;
        transition: background 0.3s ease;
    }

    .btn-view-details:hover {
        background: #2980b9;
    }

    .empty-orders {
        text-align: center;
        padding: 4rem 2rem;
        color: #7f8c8d;
    }

    .empty-icon {
        font-size: 4rem;
        margin-bottom: 1rem;
    }

    .empty-orders h3 {
        margin: 0 0 1rem 0;
        color: #2c3e50;
    }

    .empty-orders p {
        margin: 0 0 2rem 0;
        font-size: 1.1rem;
    }

    /* Order Details View */
    .order-details-view {
        max-width: 1000px;
        margin: 0 auto;
    }

    .order-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
        padding-bottom: 1rem;
        border-bottom: 2px solid #e9ecef;
    }

    .btn-back {
        display: inline-flex;
        align-items: center;
        padding: 0.5rem 1rem;
        background: #6c757d;
        color: white;
        text-decoration: none;
        border-radius: 4px;
        font-weight: 500;
    }

    .btn-back:hover {
        background: #5a6268;
    }

    .order-info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .info-card {
        background: white;
        padding: 1.5rem;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }

    .info-card h3 {
        margin: 0 0 1rem 0;
        color: #2c3e50;
        border-bottom: 2px solid #3498db;
        padding-bottom: 0.5rem;
    }

    .info-item {
        padding: 0.75rem 0;
        border-bottom: 1px solid #f1f3f4;
    }

    .info-item:last-child {
        border-bottom: none;
    }

    .order-items-section {
        background: white;
        padding: 1.5rem;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }

    .items-grid {
        display: grid;
        gap: 1rem;
        margin-top: 1rem;
    }

    .order-item-card {
        display: flex;
        align-items: center;
        padding: 1rem;
        border: 1px solid #e9ecef;
        border-radius: 8px;
        background: #fafbfc;
    }

    .order-item-card img {
        width: 60px;
        height: 60px;
        object-fit: cover;
        border-radius: 6px;
        margin-right: 1rem;
    }

    .item-details {
        flex: 1;
    }

    .item-details h4 {
        margin: 0 0 0.5rem 0;
        color: #2c3e50;
    }

    .item-meta {
        display: flex;
        gap: 1rem;
        font-size: 0.9rem;
        color: #7f8c8d;
    }

    @media (max-width: 768px) {
        .orders-grid {
            grid-template-columns: 1fr;
        }
        
        .order-info-grid {
            grid-template-columns: 1fr;
        }
        
        .order-header {
            flex-direction: column;
            gap: 1rem;
            text-align: center;
        }
        
        .item-meta {
            flex-direction: column;
            gap: 0.25rem;
        }
        
        .order-item-card {
            flex-direction: column;
            text-align: center;
        }
        
        .order-item-card img {
            margin-right: 0;
            margin-bottom: 1rem;
        }
    }
    </style>
</body>
</html>