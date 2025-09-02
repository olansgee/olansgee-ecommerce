<?php
require_once '../includes/session.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

$database = new Database();
$conn = $database->getConnection();
$functions = new Functions($conn);

$transaction_id = $_GET['id'] ?? 0;

// Get transaction details
$transaction_query = "SELECT o.*, u.name as customer_name, u.email as customer_email, 
                     u.phone as customer_phone, c.name as cashier_name 
                     FROM orders o 
                     LEFT JOIN users u ON o.user_id = u.id 
                     LEFT JOIN users c ON o.cashier_id = c.id 
                     WHERE o.id = :id";
$transaction_stmt = $conn->prepare($transaction_query);
$transaction_stmt->bindParam(':id', $transaction_id);
$transaction_stmt->execute();
$transaction = $transaction_stmt->fetch(PDO::FETCH_ASSOC);

if(!$transaction) {
    header('Location: transactions.php');
    exit;
}

// Get order items
$items_query = "SELECT oi.*, p.name as product_name, p.image as product_image 
               FROM order_items oi 
               JOIN products p ON oi.product_id = p.id 
               WHERE oi.order_id = :order_id";
$items_stmt = $conn->prepare($items_query);
$items_stmt->bindParam(':order_id', $transaction_id);
$items_stmt->execute();
$order_items = $items_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<?php include 'admin_header.php'; ?>

<div class="container">
    <div class="page-header">
        <a href="transactions.php" class="btn-back">← Back to Transactions</a>
        <h1>Transaction Details #<?php echo $transaction['id']; ?></h1>
    </div>

    <div class="details-grid">
        <!-- Transaction Summary -->
        <div class="detail-card">
            <h2>📋 Transaction Summary</h2>
            <div class="detail-item">
                <strong>Order ID:</strong> #<?php echo $transaction['id']; ?>
            </div>
            <div class="detail-item">
                <strong>Date & Time:</strong> <?php echo date('M j, Y H:i', strtotime($transaction['created_at'])); ?>
            </div>
            <div class="detail-item">
                <strong>Status:</strong> 
                <span class="status-<?php echo $transaction['status']; ?>">
                    <?php echo ucfirst($transaction['status']); ?>
                </span>
            </div>
            <div class="detail-item">
                <strong>Payment Method:</strong> 
                <span class="payment-method payment-<?php echo $transaction['payment_method']; ?>">
                    <?php echo ucfirst($transaction['payment_method']); ?>
                </span>
            </div>
            <div class="detail-item">
                <strong>Total Amount:</strong> 
                <span class="amount"><?php echo $functions->formatCurrency($transaction['total_amount']); ?></span>
            </div>
        </div>

        <!-- Customer Information -->
        <div class="detail-card">
            <h2>👤 Customer Information</h2>
            <div class="detail-item">
                <strong>Name:</strong> <?php echo $transaction['customer_name'] ? htmlspecialchars($transaction['customer_name']) : 'Walk-in Customer'; ?>
            </div>
            <?php if($transaction['customer_email']): ?>
            <div class="detail-item">
                <strong>Email:</strong> <?php echo htmlspecialchars($transaction['customer_email']); ?>
            </div>
            <?php endif; ?>
            <?php if($transaction['customer_phone']): ?>
            <div class="detail-item">
                <strong>Phone:</strong> <?php echo htmlspecialchars($transaction['customer_phone']); ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Cashier Information -->
        <div class="detail-card">
            <h2>💼 Processed By</h2>
            <div class="detail-item">
                <strong>Cashier:</strong> <?php echo htmlspecialchars($transaction['cashier_name']); ?>
            </div>
        </div>
    </div>

    <!-- Order Items -->
    <div class="items-section">
        <h2>🛒 Order Items (<?php echo count($order_items); ?> items)</h2>
        <div class="items-table">
            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($order_items as $item): ?>
                    <tr>
                        <td>
                            <div class="product-info">
                                <img src="../uploads/products/<?php echo $item['product_image']; ?>" 
                                     alt="<?php echo htmlspecialchars($item['product_name']); ?>"
                                     onerror="this.src='../assets/images/default-product.jpg'">
                                <span><?php echo htmlspecialchars($item['product_name']); ?></span>
                            </div>
                        </td>
                        <td><?php echo $functions->formatCurrency($item['price']); ?></td>
                        <td><?php echo $item['quantity']; ?></td>
                        <td><?php echo $functions->formatCurrency($item['total']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3"><strong>Grand Total:</strong></td>
                        <td><strong><?php echo $functions->formatCurrency($transaction['total_amount']); ?></strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- Action Buttons -->
    <div class="action-buttons">
        <a href="../cashier/receipt.php?order_id=<?php echo $transaction['id']; ?>" 
           class="btn-primary" target="_blank">
            📄 View Receipt
        </a>
        
        <?php if($transaction['status'] == 'pending'): ?>
        <a href="update_transaction.php?id=<?php echo $transaction['id']; ?>&status=completed" 
           class="btn-success">
            ✅ Complete Order
        </a>
        <a href="update_transaction.php?id=<?php echo $transaction['id']; ?>&status=cancelled" 
           class="btn-danger">
            ❌ Cancel Order
        </a>
        <?php endif; ?>
        
        <button onclick="window.print()" class="btn-secondary">
            🖨️ Print Details
        </button>
    </div>
</div>

<style>
.page-header {
    display: flex;
    align-items: center;
    gap: 1rem;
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

.details-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.detail-card {
    background: white;
    padding: 1.5rem;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.detail-card h2 {
    margin: 0 0 1rem 0;
    color: #2c3e50;
    border-bottom: 2px solid #3498db;
    padding-bottom: 0.5rem;
}

.detail-item {
    padding: 0.75rem 0;
    border-bottom: 1px solid #f1f3f4;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.detail-item:last-child {
    border-bottom: none;
}

.amount {
    font-weight: bold;
    color: #e74c3c;
    font-size: 1.1rem;
}

.items-section {
    background: white;
    padding: 1.5rem;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    margin-bottom: 2rem;
}

.items-section h2 {
    margin: 0 0 1rem 0;
    color: #2c3e50;
}

.items-table {
    overflow-x: auto;
}

.items-table table {
    width: 100%;
    border-collapse: collapse;
}

.items-table th,
.items-table td {
    padding: 1rem;
    text-align: left;
    border-bottom: 1px solid #e9ecef;
}

.items-table th {
    background: #f8f9fa;
    font-weight: bold;
}

.items-table tfoot {
    background: #f8f9fa;
    font-weight: bold;
}

.product-info {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.product-info img {
    width: 50px;
    height: 50px;
    object-fit: cover;
    border-radius: 4px;
}

.action-buttons {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
    justify-content: center;
}

.btn-success {
    background: #28a745;
    color: white;
    padding: 0.75rem 1.5rem;
    text-decoration: none;
    border-radius: 4px;
    font-weight: 500;
}

.btn-success:hover {
    background: #218838;
}

.btn-danger {
    background: #dc3545;
    color: white;
    padding: 0.75rem 1.5rem;
    text-decoration: none;
    border-radius: 4px;
    font-weight: 500;
}

.btn-danger:hover {
    background: #c82333;
}

@media (max-width: 768px) {
    .details-grid {
        grid-template-columns: 1fr;
    }
    
    .action-buttons {
        flex-direction: column;
    }
    
    .product-info {
        flex-direction: column;
        text-align: center;
        gap: 0.5rem;
    }
    
    .detail-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.25rem;
    }
}
</style>

<?php include 'admin_footer.php'; ?>