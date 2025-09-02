<?php
require_once '../includes/session.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';
require_once '../includes/thermal_printer.php';

$database = new Database();
$conn = $database->getConnection();
$functions = new Functions($conn);

$order_id = $_GET['order_id'] ?? 0;

// Get order details
$order_query = "SELECT o.*, u.name as customer_name, c.name as cashier_name 
               FROM orders o 
               LEFT JOIN users u ON o.user_id = u.id 
               LEFT JOIN users c ON o.cashier_id = c.id 
               WHERE o.id = :order_id";
$order_stmt = $conn->prepare($order_query);
$order_stmt->bindParam(':order_id', $order_id);
$order_stmt->execute();
$order = $order_stmt->fetch(PDO::FETCH_ASSOC);

// Get order items
$items_query = "SELECT oi.*, p.name as product_name 
               FROM order_items oi 
               JOIN products p ON oi.product_id = p.id 
               WHERE oi.order_id = :order_id";
$items_stmt = $conn->prepare($items_query);
$items_stmt->bindParam(':order_id', $order_id);
$items_stmt->execute();
$items = $items_stmt->fetchAll(PDO::FETCH_ASSOC);

// Print receipt if requested
if(isset($_POST['print_receipt'])) {
    $printer = new ThermalPrinter();
    $printer->printReceipt($order, $items);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/receipt.css">
</head>
<body>
    <?php include 'cashier_header.php'; ?>

    <div class="container">
        <div class="receipt-container">
            <!-- Printable Receipt -->
            <div class="receipt" id="receipt">
                <div class="receipt-header">
                    <h2><?php echo PRINTER_COMPANY; ?></h2>
                    <p><?php echo PRINTER_ADDRESS; ?></p>
                    <p><?php echo PRINTER_PHONE; ?></p>
                </div>
                
                <div class="receipt-details">
                    <p><strong>Receipt #:</strong> <?php echo $order_id; ?></p>
                    <p><strong>Date:</strong> <?php echo date('M j, Y H:i', strtotime($order['created_at'])); ?></p>
                    <p><strong>Cashier:</strong> <?php echo $order['cashier_name']; ?></p>
                    <?php if($order['customer_name']): ?>
                    <p><strong>Customer:</strong> <?php echo $order['customer_name']; ?></p>
                    <?php endif; ?>
                </div>
                
                <div class="receipt-items">
                    <table>
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Qty</th>
                                <th>Price</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($items as $item): ?>
                            <tr>
                                <td><?php echo $item['product_name']; ?></td>
                                <td><?php echo $item['quantity']; ?></td>
                                <td><?php echo $functions->formatCurrency($item['price']); ?></td>
                                <td><?php echo $functions->formatCurrency($item['total']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="receipt-total">
                    <p><strong>Total: <?php echo $functions->formatCurrency($order['total_amount']); ?></strong></p>
                    <p><strong>Payment Method:</strong> <?php echo ucfirst($order['payment_method']); ?></p>
                </div>
                
                <div class="receipt-footer">
                    <p>Thank you for your purchase!</p>
                    <p><?php echo date('Y'); ?> © <?php echo SITE_NAME; ?></p>
                </div>
            </div>
            
            <!-- Action Buttons -->
            <div class="receipt-actions">
                <form method="POST">
                    <button type="submit" name="print_receipt" class="btn-primary">Print Receipt</button>
                </form>
                <a href="pos.php" class="btn-secondary">New Sale</a>
                <a href="dashboard.php" class="btn-secondary">Dashboard</a>
                <button onclick="window.print()" class="btn-secondary">Print Page</button>
            </div>
        </div>
    </div>

    <script src="../assets/js/thermal-print.js"></script>
</body>
</html>