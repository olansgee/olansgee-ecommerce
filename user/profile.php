<?php
require_once '../includes/session.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

$database = new Database();
$conn = $database->getConnection();
$functions = new Functions($conn);

$user_id = $_SESSION['user_id'];

// Get user data
$user = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch(PDO::FETCH_ASSOC);

// Update profile
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $name = $_POST['name'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    
    $image_result = ['success' => false];
    if(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $image_result = $functions->uploadFile($_FILES['image'], 'profile');
    }
    
    if($image_result['success'] || !isset($_FILES['image'])) {
        $image_name = $image_result['success'] ? $image_result['file_name'] : $user['image'];
        
        $query = "UPDATE users SET name = :name, phone = :phone, address = :address, image = :image WHERE id = :id";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':phone', $phone);
        $stmt->bindParam(':address', $address);
        $stmt->bindParam(':image', $image_name);
        $stmt->bindParam(':id', $user_id);
        
        if($stmt->execute()) {
            $_SESSION['success_message'] = "Profile updated successfully!";
            $_SESSION['user_name'] = $name;
            header('Location: profile.php');
            exit;
        } else {
            $error_message = "Error updating profile";
        }
    } else {
        $error_message = $image_result['message'];
    }
}

// Change password
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if($new_password !== $confirm_password) {
        $error_message = "New passwords do not match";
    } elseif(strlen($new_password) < 6) {
        $error_message = "Password must be at least 6 characters";
    } else {
        // Verify current password
        $db_password = $conn->query("SELECT password FROM users WHERE id = $user_id")->fetchColumn();
        
        if(password_verify($current_password, $db_password)) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $conn->query("UPDATE users SET password = '$hashed_password' WHERE id = $user_id");
            $_SESSION['success_message'] = "Password changed successfully!";
            header('Location: profile.php');
            exit;
        } else {
            $error_message = "Current password is incorrect";
        }
    }
}
?>
<?php include 'user_header.php'; ?>

<h1>My Profile</h1>

<div class="profile-container">
    <div class="profile-form">
        <h2>Update Profile</h2>
        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label>Profile Image:</label>
                <?php if($user['image']): ?>
                <img src="../uploads/profile/<?php echo $user['image']; ?>" alt="Profile" class="profile-image">
                <?php endif; ?>
                <input type="file" name="image" accept="image/*" id="profile-image">
                <div id="image-preview"></div>
            </div>
            <div class="form-group">
                <input type="text" name="name" placeholder="Full Name" value="<?php echo $user['name']; ?>" required>
            </div>
            <div class="form-group">
                <input type="email" value="<?php echo $user['email']; ?>" disabled>
                <small>Email cannot be changed</small>
            </div>
            <div class="form-group">
                <input type="text" name="phone" placeholder="Phone Number" value="<?php echo $user['phone']; ?>" required>
            </div>
            <div class="form-group">
                <textarea name="address" placeholder="Address" required><?php echo $user['address']; ?></textarea>
            </div>
            <button type="submit" name="update_profile" class="btn-primary">Update Profile</button>
        </form>
    </div>

    <div class="password-form">
        <h2>Change Password</h2>
        <form method="POST">
            <div class="form-group">
                <input type="password" name="current_password" placeholder="Current Password" required>
            </div>
            <div class="form-group">
                <input type="password" name="new_password" placeholder="New Password" required>
            </div>
            <div class="form-group">
                <input type="password" name="confirm_password" placeholder="Confirm New Password" required>
            </div>
            <button type="submit" name="change_password" class="btn-primary">Change Password</button>
        </form>
    </div>
</div>

<script src="../assets/js/image-preview.js"></script>
<?php include 'user_footer.php'; ?>