<?php
require_once '../includes/session.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

$database = new Database();
$conn = $database->getConnection();
$functions = new Functions($conn);

// Add new cashier
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_cashier'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    
    $auth = new Auth();
    $result = $auth->register($name, $email, $password, $phone, $address, 2);
    
    if($result['success']) {
        $success_message = "Cashier added successfully!";
    } else {
        $error_message = $result['message'];
    }
}

// Get all cashiers
$cashiers = $conn->query("SELECT * FROM users WHERE role = 2 ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Cashiers - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
    <?php include 'admin_header.php'; ?>

    <div class="container">
        <h1>Manage Cashiers</h1>
        
        <!-- Add Cashier Form -->
        <div class="form-section">
            <h2>Add New Cashier</h2>
            <form method="POST">
                <div class="form-group">
                    <input type="text" name="name" placeholder="Full Name" required>
                </div>
                <div class="form-group">
                    <input type="email" name="email" placeholder="Email Address" required>
                </div>
                <div class="form-group">
                    <input type="password" name="password" placeholder="Password" required>
                </div>
                <div class="form-group">
                    <input type="text" name="phone" placeholder="Phone Number" required>
                </div>
                <div class="form-group">
                    <textarea name="address" placeholder="Address" required></textarea>
                </div>
                <button type="submit" name="add_cashier" class="btn-primary">Add Cashier</button>
            </form>
        </div>

        <!-- Cashiers List -->
        <div class="list-section">
            <h2>Cashiers List</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Created At</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($cashiers as $cashier): ?>
                    <tr>
                        <td><?php echo $cashier['id']; ?></td>
                        <td><?php echo $cashier['name']; ?></td>
                        <td><?php echo $cashier['email']; ?></td>
                        <td><?php echo $cashier['phone']; ?></td>
                        <td><?php echo date('M j, Y', strtotime($cashier['created_at'])); ?></td>
                        <td><span class="status-<?php echo $cashier['status'] ? 'active' : 'inactive'; ?>">
                            <?php echo $cashier['status'] ? 'Active' : 'Inactive'; ?>
                        </span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script src="../assets/js/main.js"></script>
</body>
</html>