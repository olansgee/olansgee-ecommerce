<?php
require_once '../includes/session.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

$database = new Database();
$conn = $database->getConnection();
$functions = new Functions($conn);

$cashier_id = $_SESSION['user_id'];

// Get filter parameters
$filter_status = $_GET['status'] ?? '';
$filter_date = $_GET['date'] ?? '';

// Build query with filters
$query = "SELECT o.*, u.name as customer_name 
          FROM orders o 
          LEFT JOIN users u ON o.user_id = u.id 
          WHERE o.cashier_id = :cashier_id";

$params = [':cashier_id' => $cashier_id];

if($filter_status) {
    $query .= " AND o.status = :status";
    $params[':status'] = $filter_status;
}

if($filter_date) {
    $query .= " AND DATE(o.created_at) = :date";
    $params[':date'] = $filter_date;
}

$query .= " ORDER BY o.created_at DESC";

$stmt = $conn->prepare($query);
foreach($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get cashier statistics
$total_sales = $conn->query("SELECT COUNT(*) FROM orders WHERE cashier_id = $cashier_id")->fetchColumn();
$total_revenue = $conn->query("SELECT SUM(total_amount) FROM orders WHERE cashier_id = $cashier_id AND status = 'completed'")->fetchColumn();
$total_revenue = $total_revenue ? $total_revenue : 0;
?>
<?php include 'cashier_header.php'; ?>

<h1>My Transactions</h1>

<!-- Filters -->
<div class="filters">
    <form method="GET">
        <div class="filter-group">
            <label>Status:</label>
            <select name="status">
                <option value="">All Status</option>
                <option value="pending" <?php echo $filter_status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                <option value="completed" <?php echo $filter_status == 'completed' ? 'selected' : ''; ?>>Completed</option>
                <option value="cancelled" <?php echo $filter_status == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
            </select>
        </div>
        <div class="filter-group">
            <label>Date:</label>
            <input type="date" name="date" value="<?php echo $filter_date; ?>">
        </div>
        <button type="submit" class="btn-primary">Filter</button>
        <a href="transactions.php" class="btn-secondary">Clear</a>
    </form>
</div>

<!-- Statistics -->
<div class="stats-grid">
    <div class="stat-card">
        <h3>Total Sales</h3>
        <p><?php echo $total_sales; ?></p>
    </div>
    <div class="stat-card">
        <h3>Total Revenue</h3>
        <p><?php echo $functions->formatCurrency($total_revenue); ?></p>
    </div>
</div>

<!-- Transactions Table -->
<div class="list-section">
    <table>
        <thead>
            <tr>
                <th>Order ID</th>
                <th>Customer</th>
                <th>Amount</th>
                <th>Payment Method</th>
                <th>Status</th>
                <th>Date</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($transactions as $transaction): ?>
            <tr>
                <td>#<?php echo $transaction['id']; ?></td>
                <td><?php echo $transaction['customer_name'] ?: 'Walk-in Customer'; ?></td>
                <td><?php echo $functions->formatCurrency($transaction['total_amount']); ?></td>
                <td><?php echo ucfirst($transaction['payment_method']); ?></td>
                <td><span class="status-<?php echo $transaction['status']; ?>"><?php echo ucfirst($transaction['status']); ?></span></td>
                <td><?php echo date('M j, Y H:i', strtotime($transaction['created_at'])); ?></td>
                <td>
                    <a href="receipt.php?order_id=<?php echo $transaction['id']; ?>" class="btn-small" target="_blank">View Receipt</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include 'cashier_footer.php'; ?>