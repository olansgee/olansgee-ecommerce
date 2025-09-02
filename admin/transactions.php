<?php
require_once '../includes/session.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

$database = new Database();
$conn = $database->getConnection();
$functions = new Functions($conn);

// Get filter parameters
$filter_status = $_GET['status'] ?? '';
$filter_date = $_GET['date'] ?? '';
$filter_cashier = $_GET['cashier'] ?? '';
$filter_search = $_GET['search'] ?? '';

// Build query with filters
$query = "SELECT o.*, u.name as customer_name, c.name as cashier_name 
          FROM orders o 
          LEFT JOIN users u ON o.user_id = u.id 
          LEFT JOIN users c ON o.cashier_id = c.id 
          WHERE 1=1";

$params = [];

if($filter_status) {
    $query .= " AND o.status = :status";
    $params[':status'] = $filter_status;
}

if($filter_date) {
    $query .= " AND DATE(o.created_at) = :date";
    $params[':date'] = $filter_date;
}

if($filter_cashier) {
    $query .= " AND o.cashier_id = :cashier";
    $params[':cashier'] = $filter_cashier;
}

if($filter_search) {
    $query .= " AND (o.id LIKE :search OR u.name LIKE :search OR c.name LIKE :search)";
    $params[':search'] = '%' . $filter_search . '%';
}

$query .= " ORDER BY o.created_at DESC";

$stmt = $conn->prepare($query);
foreach($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get cashiers for filter
$cashiers = $conn->query("SELECT id, name FROM users WHERE role = 2")->fetchAll(PDO::FETCH_ASSOC);

// Get total revenue
$total_revenue = $conn->query("SELECT SUM(total_amount) FROM orders WHERE status = 'completed'")->fetchColumn();
$total_revenue = $total_revenue ? $total_revenue : 0;

// Get today's revenue
$today_revenue = $conn->query("SELECT SUM(total_amount) FROM orders WHERE status = 'completed' AND DATE(created_at) = CURDATE()")->fetchColumn();
$today_revenue = $today_revenue ? $today_revenue : 0;

// Get total transactions count
$total_transactions = count($transactions);
?>
<?php include 'admin_header.php'; ?>

<h1>Transaction History</h1>

<!-- Statistics -->
<div class="stats-grid">
    <div class="stat-card">
        <h3>Total Revenue</h3>
        <p><?php echo $functions->formatCurrency($total_revenue); ?></p>
    </div>
    <div class="stat-card">
        <h3>Today's Revenue</h3>
        <p><?php echo $functions->formatCurrency($today_revenue); ?></p>
    </div>
    <div class="stat-card">
        <h3>Total Transactions</h3>
        <p><?php echo $total_transactions; ?></p>
    </div>
    <div class="stat-card">
        <h3>Average Order Value</h3>
        <p><?php echo $total_transactions > 0 ? $functions->formatCurrency($total_revenue / $total_transactions) : '₦0.00'; ?></p>
    </div>
</div>

<!-- Filters -->
<div class="filters-section">
    <h2>Filters</h2>
    <form method="GET" class="filters-form">
        <div class="filter-row">
            <div class="filter-group">
                <label>Search:</label>
                <input type="text" name="search" placeholder="Search by order ID, customer or cashier..." value="<?php echo htmlspecialchars($filter_search); ?>">
            </div>
            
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
                <input type="date" name="date" value="<?php echo htmlspecialchars($filter_date); ?>">
            </div>
            
            <div class="filter-group">
                <label>Cashier:</label>
                <select name="cashier">
                    <option value="">All Cashiers</option>
                    <?php foreach($cashiers as $cashier): ?>
                    <option value="<?php echo $cashier['id']; ?>" <?php echo $filter_cashier == $cashier['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cashier['name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <div class="filter-actions">
            <button type="submit" class="btn-primary">Apply Filters</button>
            <a href="transactions.php" class="btn-secondary">Clear Filters</a>
            
            <?php if($filter_search || $filter_status || $filter_date || $filter_cashier): ?>
            <span class="filter-results">
                Showing <?php echo count($transactions); ?> filtered results
            </span>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Transactions Table -->
<div class="list-section">
    <div class="table-header">
        <h2>Transactions List</h2>
        <div class="table-actions">
            <button onclick="exportToCSV()" class="btn-secondary">Export CSV</button>
            <button onclick="printTable()" class="btn-secondary">Print</button>
        </div>
    </div>

    <?php if($transactions): ?>
    <div class="table-responsive">
        <table id="transactions-table">
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Cashier</th>
                    <th>Amount</th>
                    <th>Payment Method</th>
                    <th>Status</th>
                    <th>Date & Time</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($transactions as $transaction): ?>
                <tr>
                    <td>#<?php echo $transaction['id']; ?></td>
                    <td><?php echo $transaction['customer_name'] ? htmlspecialchars($transaction['customer_name']) : 'Walk-in Customer'; ?></td>
                    <td><?php echo htmlspecialchars($transaction['cashier_name']); ?></td>
                    <td><?php echo $functions->formatCurrency($transaction['total_amount']); ?></td>
                    <td>
                        <span class="payment-method payment-<?php echo $transaction['payment_method']; ?>">
                            <?php echo ucfirst($transaction['payment_method']); ?>
                        </span>
                    </td>
                    <td>
                        <span class="status-<?php echo $transaction['status']; ?>">
                            <?php echo ucfirst($transaction['status']); ?>
                        </span>
                    </td>
                    <td><?php echo date('M j, Y H:i', strtotime($transaction['created_at'])); ?></td>
                    <td>
                        <div class="action-buttons">
                            <a href="../cashier/receipt.php?order_id=<?php echo $transaction['id']; ?>" 
                               class="btn-view-receipt" 
                               title="View Receipt"
                               target="_blank">
                                📄 View Receipt
                            </a>
                            
                            <a href="transaction_details.php?id=<?php echo $transaction['id']; ?>" 
                               class="btn-view-details"
                               title="View Details">
                                👁️ Details
                            </a>
                            
                            <?php if($transaction['status'] == 'pending'): ?>
                            <a href="update_transaction.php?id=<?php echo $transaction['id']; ?>&status=completed" 
                               class="btn-complete"
                               title="Complete Order">
                                ✅ Complete
                            </a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3"><strong>Total</strong></td>
                    <td><strong><?php echo $functions->formatCurrency(array_sum(array_column($transactions, 'total_amount'))); ?></strong></td>
                    <td colspan="4"></td>
                </tr>
            </tfoot>
        </table>
    </div>
    
    <div class="table-summary">
        <p>Showing <?php echo count($transactions); ?> transaction(s)</p>
    </div>
    
    <?php else: ?>
    <div class="no-transactions">
        <div class="empty-icon">💳</div>
        <h3>No Transactions Found</h3>
        <p>No transactions match your current filters. Try adjusting your search criteria.</p>
        <?php if($filter_search || $filter_status || $filter_date || $filter_cashier): ?>
        <a href="transactions.php" class="btn-primary">Clear Filters</a>
        <?php else: ?>
        <p>Transactions will appear here once sales are processed through the POS system.</p>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<script>
function exportToCSV() {
    const table = document.getElementById('transactions-table');
    let csv = [];
    const rows = table.querySelectorAll('tr');
    
    for (let i = 0; i < rows.length; i++) {
        let row = [], cols = rows[i].querySelectorAll('td, th');
        
        for (let j = 0; j < cols.length; j++) {
            // Skip actions column
            if (j === cols.length - 1 && i > 0) continue;
            
            let data = cols[j].innerText.replace(/(\r\n|\n|\r)/gm, '')
                                       .replace(/(\s\s)/gm, ' ')
                                       .replace(/"/g, '""');
            row.push('"' + data + '"');
        }
        csv.push(row.join(','));
    }
    
    // Download CSV file
    const csvString = csv.join('\n');
    const blob = new Blob([csvString], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    
    if (link.download !== undefined) {
        const url = URL.createObjectURL(blob);
        link.setAttribute('href', url);
        link.setAttribute('download', 'transactions_export_' + new Date().toISOString().split('T')[0] + '.csv');
        link.style.visibility = 'hidden';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
}

function printTable() {
    const originalContents = document.body.innerHTML;
    const printContent = document.getElementById('transactions-table').outerHTML;
    
    document.body.innerHTML = `
        <!DOCTYPE html>
        <html>
        <head>
            <title>Transactions Report - <?php echo SITE_NAME; ?></title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                table { width: 100%; border-collapse: collapse; margin: 20px 0; }
                th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
                th { background-color: #f8f9fa; font-weight: bold; }
                .status-completed { color: #28a745; }
                .status-pending { color: #ffc107; }
                .status-cancelled { color: #dc3545; }
                .payment-method { padding: 4px 8px; border-radius: 4px; font-size: 12px; }
                .payment-cash { background: #d4edda; color: #155724; }
                .payment-card { background: #d1ecf1; color: #0c5460; }
                .payment-transfer { background: #fff3cd; color: #856404; }
                @media print {
                    .action-buttons { display: none; }
                }
            </style>
        </head>
        <body>
            <h1>Transactions Report - <?php echo SITE_NAME; ?></h1>
            <p>Generated on: <?php echo date('Y-m-d H:i:s'); ?></p>
            ${printContent}
            <script>
                window.onafterprint = function() {
                    window.location.reload();
                };
                window.print();
            <\/script>
        </body>
        </html>
    `;
}

// Add sorting functionality
document.addEventListener('DOMContentLoaded', function() {
    const table = document.getElementById('transactions-table');
    const headers = table.querySelectorAll('th');
    
    headers.forEach((header, index) => {
        if (index !== headers.length - 1) { // Skip actions column
            header.style.cursor = 'pointer';
            header.addEventListener('click', function() {
                sortTable(index);
            });
        }
    });
    
    function sortTable(column) {
        const tbody = table.querySelector('tbody');
        const rows = Array.from(tbody.querySelectorAll('tr'));
        const isNumeric = column === 0 || column === 3; // Order ID and Amount columns
        const isDate = column === 6; // Date column
        
        rows.sort((a, b) => {
            let aValue = a.cells[column].textContent;
            let bValue = b.cells[column].textContent;
            
            if (isNumeric) {
                aValue = parseFloat(aValue.replace(/[^\d.]/g, ''));
                bValue = parseFloat(bValue.replace(/[^\d.]/g, ''));
                return aValue - bValue;
            } else if (isDate) {
                aValue = new Date(aValue);
                bValue = new Date(bValue);
                return aValue - bValue;
            } else {
                return aValue.localeCompare(bValue);
            }
        });
        
        // Remove existing rows
        while (tbody.firstChild) {
            tbody.removeChild(tbody.firstChild);
        }
        
        // Add sorted rows
        rows.forEach(row => tbody.appendChild(row));
    }
});

// Auto-refresh page every 5 minutes if on transactions page
setTimeout(() => {
    if (window.location.pathname.includes('transactions.php') && !window.location.search.includes('search')) {
        window.location.reload();
    }
}, 300000); // 5 minutes
</script>

<style>
.filters-section {
    background: white;
    padding: 1.5rem;
    border-radius: 8px;
    margin: 2rem 0;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.filters-form {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.filter-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1rem;
}

.filter-group {
    display: flex;
    flex-direction: column;
}

.filter-group label {
    font-weight: bold;
    margin-bottom: 0.5rem;
    color: #2c3e50;
}

.filter-group input,
.filter-group select {
    padding: 0.75rem;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 1rem;
}

.filter-actions {
    display: flex;
    align-items: center;
    gap: 1rem;
    flex-wrap: wrap;
}

.filter-results {
    color: #6c757d;
    font-style: italic;
}

.table-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
    flex-wrap: wrap;
    gap: 1rem;
}

.table-actions {
    display: flex;
    gap: 0.5rem;
}

.table-responsive {
    overflow-x: auto;
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

#transactions-table {
    width: 100%;
    border-collapse: collapse;
}

#transactions-table th {
    background: #f8f9fa;
    padding: 1rem;
    text-align: left;
    font-weight: bold;
    color: #2c3e50;
    border-bottom: 2px solid #dee2e6;
    cursor: pointer;
}

#transactions-table th:hover {
    background: #e9ecef;
}

#transactions-table td {
    padding: 1rem;
    border-bottom: 1px solid #dee2e6;
}

#transactions-table tbody tr:hover {
    background: #f8f9fa;
}

#transactions-table tfoot {
    background: #f8f9fa;
    font-weight: bold;
}

#transactions-table tfoot td {
    border-top: 2px solid #dee2e6;
}

.payment-method {
    padding: 0.25rem 0.5rem;
    border-radius: 12px;
    font-size: 0.8rem;
    font-weight: 500;
}

.payment-cash {
    background: #d4edda;
    color: #155724;
}

.payment-card {
    background: #d1ecf1;
    color: #0c5460;
}

.payment-transfer {
    background: #fff3cd;
    color: #856404;
}

.action-buttons {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.btn-view-receipt,
.btn-view-details,
.btn-complete {
    padding: 0.5rem 0.75rem;
    border-radius: 4px;
    text-decoration: none;
    font-size: 0.8rem;
    font-weight: 500;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
}

.btn-view-receipt {
    background: #17a2b8;
    color: white;
    border: 1px solid #17a2b8;
}

.btn-view-receipt:hover {
    background: #138496;
    border-color: #138496;
}

.btn-view-details {
    background: #6c757d;
    color: white;
    border: 1px solid #6c757d;
}

.btn-view-details:hover {
    background: #5a6268;
    border-color: #5a6268;
}

.btn-complete {
    background: #28a745;
    color: white;
    border: 1px solid #28a745;
}

.btn-complete:hover {
    background: #218838;
    border-color: #218838;
}

.table-summary {
    margin-top: 1rem;
    text-align: center;
    color: #6c757d;
}

.no-transactions {
    text-align: center;
    padding: 3rem;
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.empty-icon {
    font-size: 4rem;
    margin-bottom: 1rem;
}

.no-transactions h3 {
    color: #6c757d;
    margin-bottom: 1rem;
}

.no-transactions p {
    color: #6c757d;
    margin-bottom: 1.5rem;
}

@media (max-width: 768px) {
    .filter-row {
        grid-template-columns: 1fr;
    }
    
    .filter-actions {
        flex-direction: column;
        align-items: stretch;
    }
    
    .table-header {
        flex-direction: column;
        align-items: stretch;
    }
    
    .table-actions {
        justify-content: center;
    }
    
    .action-buttons {
        flex-direction: column;
    }
    
    #transactions-table {
        font-size: 0.8rem;
    }
    
    #transactions-table th,
    #transactions-table td {
        padding: 0.5rem;
    }
}
</style>

<?php include 'admin_footer.php'; ?>