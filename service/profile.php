<?php
session_start();
require_once '../config/database.php';
require_once '../models/User.php';
require_once '../models/ServiceProvider.php';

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

$user = new User($pdo);
$user_data = $user->getUserById($user_id);

$provider = new ServiceProvider($pdo);
$provider_data = $provider->getProviderByUserId($user_id);

// Handle form submissions
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        // Update user profile
        $data = [
            'first_name' => $_POST['first_name'],
            'last_name' => $_POST['last_name'],
            'email' => $_POST['email'],
            'phone' => $_POST['phone'],
            'address' => $_POST['address']
        ];
        
        if ($user->updateUserProfile($user_id, $data)) {
            $message = 'Profile updated successfully!';
            $user_data = $user->getUserById($user_id); // Refresh data
        } else {
            $message = 'Failed to update profile.';
        }
    } elseif (isset($_POST['register_provider'])) {
        // Register as service provider
        $data = [
            'company_name' => $_POST['company_name'],
            'description' => $_POST['description'],
            'contact_email' => $_POST['contact_email'],
            'phone_number' => $_POST['phone_number'],
            'address' => $_POST['provider_address']
        ];
        
        if ($provider->registerAsProvider($user_id, $data)) {
            $message = 'Provider registration successful!';
            $provider_data = $provider->getProviderByUserId($user_id); // Refresh data
            $_SESSION['role'] = 'provider'; // Switch to provider mode
        } else {
            $message = 'Failed to register as provider.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Service Provider Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include 'partials/sidebar.php'; ?>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Profile</h1>
                </div>

                <?php if ($message): ?>
                <div class="alert alert-info"><?php echo $message; ?></div>
                <?php endif; ?>

                <!-- User Profile -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5>User Information</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <div class="mb-3">
                                        <label for="first_name" class="form-label">First Name</label>
                                        <input type="text" class="form-control" id="first_name" name="first_name" 
                                               value="<?php echo htmlspecialchars($user_data['name']); ?>" required>
                                    </div>
                                   
                                    <div class="mb-3">
                                        <label for="email" class="form-label">Email</label>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               value="<?php echo htmlspecialchars($user_data['email']); ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="phone" class="form-label">Phone</label>
                                        <input type="text" class="form-control" id="phone" name="phone" 
                                               value="<?php echo htmlspecialchars($user_data['phone']); ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label for="address" class="form-label">Address</label>
                                        <textarea class="form-control" id="address" name="address" rows="3"><?php echo htmlspecialchars($user_data['address']); ?></textarea>
                                    </div>
                                    <button type="submit" name="update_profile" class="btn btn-primary">Update Profile</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Provider Registration -->
                    <div class="col-md-6">
                        <?php if (!$provider_data): ?>
                        <div class="card">
                            <div class="card-header">
                                <h5>Become a Service Provider</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <div class="mb-3">
                                        <label for="company_name" class="form-label">Company Name</label>
                                        <input type="text" class="form-control" id="company_name" name="company_name" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="description" class="form-label">Description</label>
                                        <textarea class="form-control" id="description" name="description" rows="3" required></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label for="contact_email" class="form-label">Contact Email</label>
                                        <input type="email" class="form-control" id="contact_email" name="contact_email" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="phone_number" class="form-label">Phone Number</label>
                                        <input type="text" class="form-control" id="phone_number" name="phone_number" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="provider_address" class="form-label">Business Address</label>
                                        <textarea class="form-control" id="provider_address" name="provider_address" rows="3" required></textarea>
                                    </div>
                                    <button type="submit" name="register_provider" class="btn btn-success">Register as Provider</button>
                                </form>
                            </div>
                        </div>
                        <?php else: ?>
                        <div class="card">
                            <div class="card-header">
                                <h5>Provider Information</h5>
                            </div>
                            <div class="card-body">
                                <p><strong>Company:</strong> <?php echo htmlspecialchars($provider_data['company_name']); ?></p>
                                <p><strong>Description:</strong> <?php echo htmlspecialchars($provider_data['description']); ?></p>
                                <p><strong>Contact Email:</strong> <?php echo htmlspecialchars($provider_data['contact_email']); ?></p>
                                <p><strong>Phone:</strong> <?php echo htmlspecialchars($provider_data['phone_number']); ?></p>
                                <p><strong>Address:</strong> <?php echo htmlspecialchars($provider_data['address']); ?></p>
                                <div class="alert alert-info">
                                    You are already registered as a service provider. Switch to provider mode to manage your services.
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>