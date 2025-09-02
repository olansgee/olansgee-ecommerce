<?php
require_once '../includes/session.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

$database = new Database();
$conn = $database->getConnection();
$functions = new Functions($conn);

// Get all users (customers and service providers)
$users = $conn->query("SELECT * FROM users WHERE role IN (3,4) ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

// Update user status
if(isset($_GET['toggle_status'])) {
    $user_id = $_GET['toggle_status'];
    $current_status = $conn->query("SELECT status FROM users WHERE id = $user_id")->fetchColumn();
    $new_status = $current_status ? 0 : 1;
    
    $conn->query("UPDATE users SET status = $new_status WHERE id = $user_id");
    $_SESSION['success_message'] = "User status updated successfully!";
    header('Location: users.php');
    exit;
}

// Delete user
if(isset($_GET['delete_user'])) {
    $user_id = $_GET['delete_user'];
    $conn->query("DELETE FROM users WHERE id = $user_id AND role IN (3,4)");
    $_SESSION['success_message'] = "User deleted successfully!";
    header('Location: users.php');
    exit;
}
?>
<?php include 'admin_header.php'; ?>

<h1>Manage Users</h1>

<div class="list-section">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Role</th>
                <th>Status</th>
                <th>Created At</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($users as $user): ?>
            <tr>
                <td><?php echo $user['id']; ?></td>
                <td><?php echo $user['name']; ?></td>
                <td><?php echo $user['email']; ?></td>
                <td><?php echo $user['phone']; ?></td>
                <td><?php echo $functions->getUserRole($user['role']); ?></td>
                <td>
                    <span class="status-<?php echo $user['status'] ? 'active' : 'inactive'; ?>">
                        <?php echo $user['status'] ? 'Active' : 'Inactive'; ?>
                    </span>
                </td>
                <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                <td>
                    <a href="users.php?toggle_status=<?php echo $user['id']; ?>" class="btn-small btn-primary">
                        <?php echo $user['status'] ? 'Deactivate' : 'Activate'; ?>
                    </a>
                    <a href="users.php?delete_user=<?php echo $user['id']; ?>" class="btn-small btn-danger" onclick="return confirm('Are you sure?')">Delete</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include 'admin_footer.php'; ?>