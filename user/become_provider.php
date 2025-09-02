<?php
require_once '../includes/session.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

$database = new Database();
$conn = $database->getConnection();
$functions = new Functions($conn);

$user_id = $_SESSION['user_id'];

// Check if user is already a provider
if($_SESSION['user_role'] == 4) {
    header('Location: dashboard.php');
    exit;
}

// Become service provider
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['become_provider'])) {
    $skills = $_POST['skills'];
    $experience = $_POST['experience'];
    $description = $_POST['description'];
    
    // Update user role to service provider
    $query = "UPDATE users SET role = 4, updated_at = NOW() WHERE id = :user_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    
    if($stmt->execute()) {
        $_SESSION['user_role'] = 4;
        $_SESSION['success_message'] = "You are now a service provider!";
        header('Location: dashboard.php');
        exit;
    } else {
        $error_message = "Error updating profile";
    }
}
?>
<?php include 'user_header.php'; ?>

<h1>Become a Service Provider</h1>

<div class="form-section">
    <div class="provider-info">
        <h2>Join Our Service Provider Network</h2>
        <p>As a service provider, you can:</p>
        <ul>
            <li>Offer your services to our customers</li>
            <li>Set your own prices and availability</li>
            <li>Build your reputation through reviews</li>
            <li>Earn money for your skills</li>
        </ul>
    </div>

    <form method="POST">
        <div class="form-group">
            <label>Your Skills:</label>
            <input type="text" name="skills" placeholder="e.g., Plumbing, Electrical, Cleaning, etc." required>
        </div>
        <div class="form-group">
            <label>Years of Experience:</label>
            <input type="number" name="experience" min="0" placeholder="Years of experience" required>
        </div>
        <div class="form-group">
            <label>Description:</label>
            <textarea name="description" placeholder="Describe your services and expertise..." required></textarea>
        </div>
        <button type="submit" name="become_provider" class="btn-primary">Become Service Provider</button>
    </form>
</div>

<?php include 'user_footer.php'; ?>