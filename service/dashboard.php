<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Initialize database connection
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Check if tables exist, if not redirect to setup
$tables = ['users', 'service_providers', 'services', 'orders'];
foreach ($tables as $table) {
    $result = $pdo->query("SHOW TABLES LIKE '$table'");
    if ($result->rowCount() == 0) {
        header('Location: ../config/setup_database.php');
        exit();
    }
}

require_once '../models/User.php';
require_once '../models/ServiceProvider.php';

$user = new User($pdo);
$user_data = $user->getUserById($user_id);

$provider = new ServiceProvider($pdo);
$provider_data = $provider->getProviderByUserId($user_id);

// Check if user wants to switch roles
if (isset($_GET['switch_role'])) {
    if ($_GET['switch_role'] === 'provider' && $provider_data) {
        $_SESSION['role'] = 'provider';
    } elseif ($_GET['switch_role'] === 'user') {
        $_SESSION['role'] = 'user';
    }
    header('Location: dashboard.php');
    exit();
}

// Set default role if not set
if (!isset($_SESSION['role'])) {
    $_SESSION['role'] = $provider_data ? 'provider' : 'user';
}

// Get dashboard data based on role
if ($_SESSION['role'] === 'provider' && $provider_data) {
    $services_count = $provider->getServicesCount($provider_data['id']);
    $orders_count = $provider->getPendingOrdersCount($provider_data['id']);
    $revenue = $provider->getTotalRevenue($provider_data['id']);
} else {
    // User dashboard data would be fetched here
    $services_count = 0;
    $orders_count = 0;
    $revenue = 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Provider Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav id="sidebar" class="col-md-3 col-lg-2 d-md-block bg-dark sidebar">
                <div class="position-sticky">
                    <div class="text-center p-4">
                        <h5 class="text-white"><?php echo htmlspecialchars($user_data['name'] ); ?></h5>
                        <p class="text-muted"><?php echo ucfirst($_SESSION['role']); ?> Mode</p>
                    </div>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active text-white" href="dashboard.php">
                                Dashboard
                            </a>
                        </li>
                        <?php if ($_SESSION['role'] === 'provider'): ?>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="services.php">
                                My Services
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="orders.php">
                                Orders
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="earnings.php">
                                Earnings
                            </a>
                        </li>
                        <?php endif; ?>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="profile.php">
                                Profile
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="../auth/logout.php">
                                Logout
                            </a>
                        </li>
                    </ul>
                    
                    <!-- Role Switch -->
                    <div class="mt-4 p-3">
                        <?php if ($provider_data): ?>
                        <div class="d-grid gap-2">
                            <?php if ($_SESSION['role'] === 'provider'): ?>
                                <a href="?switch_role=user" class="btn btn-outline-light btn-sm">
                                    Switch to User Mode
                                </a>
                            <?php else: ?>
                                <a href="?switch_role=provider" class="btn btn-outline-primary btn-sm">
                                    Switch to Provider Mode
                                </a>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Dashboard</h1>
                </div>

                <!-- Dashboard Cards -->
                <?php if ($_SESSION['role'] === 'provider'): ?>
                <div class="row">
                    <div class="col-md-4">
                        <div class="card text-white bg-primary mb-3">
                            <div class="card-body">
                                <h5 class="card-title">Services</h5>
                                <p class="card-text display-4"><?php echo $services_count; ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-white bg-warning mb-3">
                            <div class="card-body">
                                <h5 class="card-title">Pending Orders</h5>
                                <p class="card-text display-4"><?php echo $orders_count; ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-white bg-success mb-3">
                            <div class="card-body">
                                <h5 class="card-title">Total Revenue</h5>
                                <p class="card-text display-4">$<?php echo number_format($revenue, 2); ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Activities -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5>Recent Activities</h5>
                            </div>
                            <div class="card-body">
                                <p>No recent activities</p>
                            </div>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <div class="alert alert-info">
                    <h4>User Dashboard</h4>
                    <p>You are currently in user mode. Switch to provider mode to manage your services.</p>
                    <?php if (!$provider_data): ?>
                    <hr>
                    <p>You are not registered as a service provider yet. <a href="profile.php">Complete your provider profile</a> to start offering services.</p>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>