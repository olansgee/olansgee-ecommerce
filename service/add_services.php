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
$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $price = floatval($_POST['price']);
    $category = trim($_POST['category']);
    
    // Validation
    if (empty($title) || empty($description) || empty($price) || empty($category)) {
        $error = 'All fields are required';
    } elseif ($price <= 0) {
        $error = 'Price must be greater than 0';
    } else {
        $data = [
            'provider_id' => $provider_data['id'],
            'title' => $title,
            'description' => $description,
            'price' => $price,
            'category' => $category
        ];
        
        if ($service_model->createService($data)) {
            $success = 'Service added successfully!';
            $_POST = []; // Clear form
        } else {
            $error = 'Failed to add service. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Service - Service Provider Dashboard</title>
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
                    <h1 class="h2">Add New Service</h1>
                    <a href="services.php" class="btn btn-secondary">Back to Services</a>
                </div>

                <!-- Add Service Form -->
                <div class="row">
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-body">
                                <?php if ($error): ?>
                                <div class="alert alert-danger"><?php echo $error; ?></div>
                                <?php endif; ?>
                                
                                <?php if ($success): ?>
                                <div class="alert alert-success"><?php echo $success; ?></div>
                                <?php endif; ?>
                                
                                <form method="POST">
                                    <div class="mb-3">
                                        <label for="title" class="form-label">Service Title</label>
                                        <input type="text" class="form-control" id="title" name="title" 
                                               value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="description" class="form-label">Description</label>
                                        <textarea class="form-control" id="description" name="description" rows="4" required><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="price" class="form-label">Price ($)</label>
                                            <input type="number" class="form-control" id="price" name="price" 
                                                   step="0.01" min="0" 
                                                   value="<?php echo isset($_POST['price']) ? htmlspecialchars($_POST['price']) : ''; ?>" required>
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label for="category" class="form-label">Category</label>
                                            <select class="form-select" id="category" name="category" required>
                                                <option value="">Select Category</option>
                                                <option value="web_development" <?php echo (isset($_POST['category']) && $_POST['category'] === 'web_development') ? 'selected' : ''; ?>>Web Development</option>
                                                <option value="graphic_design" <?php echo (isset($_POST['category']) && $_POST['category'] === 'graphic_design') ? 'selected' : ''; ?>>Graphic Design</option>
                                                <option value="digital_marketing" <?php echo (isset($_POST['category']) && $_POST['category'] === 'digital_marketing') ? 'selected' : ''; ?>>Digital Marketing</option>
                                                <option value="content_writing" <?php echo (isset($_POST['category']) && $_POST['category'] === 'content_writing') ? 'selected' : ''; ?>>Content Writing</option>
                                                <option value="consulting" <?php echo (isset($_POST['category']) && $_POST['category'] === 'consulting') ? 'selected' : ''; ?>>Consulting</option>
                                            </select>
                                        </div>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary">Add Service</button>
                                    <a href="services.php" class="btn btn-secondary">Cancel</a>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h6>Tips for Creating Great Services</h6>
                            </div>
                            <div class="card-body">
                                <ul class="list-unstyled">
                                    <li>• Use clear, descriptive titles</li>
                                    <li>• Provide detailed descriptions</li>
                                    <li>• Set competitive prices</li>
                                    <li>• Choose the right category</li>
                                    <li>• Use high-quality images</li>
                                </ul>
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