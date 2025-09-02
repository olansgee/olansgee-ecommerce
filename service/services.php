<?php
session_start();
require_once '../config/database.php';
require_once '../models/User.php';
require_once '../models/ServiceProvider.php';
require_once '../models/Service.php';

// Check if user is logged in and is a provider
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'provider') {
    header('Location: ../auth/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user = new User($pdo);
$user_data = $user->getUserById($user_id);

$provider = new ServiceProvider($pdo);
$provider_data = $provider->getProviderByUserId($user_id);

if (!$provider_data) {
    header('Location: dashboard.php?switch_role=user');
    exit();
}

$service_model = new Service($pdo);
$services = $service_model->getServicesByProvider($provider_data['id']);

// Handle service actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_service'])) {
        $service_id = $_POST['service_id'];
        $service_model->deleteService($service_id, $provider_data['id']);
        header('Location: services.php');
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Services - Service Provider Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar (same as dashboard.php) -->
            <?php include 'partials/sidebar.php'; ?>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">My Services</h1>
                    <a href="add_service.php" class="btn btn-primary">Add New Service</a>
                </div>

                <!-- Services List -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body">
                                <?php if (count($services) > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>Title</th>
                                                <th>Price</th>
                                                <th>Category</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($services as $service): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($service['title']); ?></td>
                                                <td>$<?php echo number_format($service['price'], 2); ?></td>
                                                <td><?php echo htmlspecialchars($service['category']); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php echo $service['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                                        <?php echo ucfirst($service['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <a href="edit_service.php?id=<?php echo $service['id']; ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                                    <form method="POST" style="display:inline;">
                                                        <input type="hidden" name="service_id" value="<?php echo $service['id']; ?>">
                                                        <button type="submit" name="delete_service" class="btn btn-sm btn-outline-danger" 
                                                                onclick="return confirm('Are you sure you want to delete this service?')">
                                                            Delete
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <?php else: ?>
                                <div class="alert alert-info">
                                    <p>You haven't added any services yet. <a href="add_service.php">Add your first service</a></p>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>