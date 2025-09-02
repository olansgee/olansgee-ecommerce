<?php
require_once '../includes/session.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

$database = new Database();
$conn = $database->getConnection();
$functions = new Functions($conn);

// Get all service requests with user and provider info
$requests = $conn->query("SELECT sr.*, u.name as user_name, p.name as provider_name, s.name as service_name 
                         FROM service_requests sr 
                         JOIN users u ON sr.user_id = u.id 
                         LEFT JOIN users p ON sr.provider_id = p.id 
                         JOIN services s ON sr.service_id = s.id 
                         ORDER BY sr.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

// Update request status
if(isset($_GET['update_status'])) {
    $request_id = $_GET['update_status'];
    $new_status = $_GET['status'];
    
    $query = "UPDATE service_requests SET status = :status WHERE id = :id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':status', $new_status);
    $stmt->bindParam(':id', $request_id);
    
    if($stmt->execute()) {
        $_SESSION['success_message'] = "Service request status updated!";
        header('Location: service_requests.php');
        exit;
    }
}

// Assign provider
if(isset($_POST['assign_provider'])) {
    $request_id = $_POST['request_id'];
    $provider_id = $_POST['provider_id'];
    
    $query = "UPDATE service_requests SET provider_id = :provider_id, status = 'approved' WHERE id = :id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':provider_id', $provider_id);
    $stmt->bindParam(':id', $request_id);
    
    if($stmt->execute()) {
        $_SESSION['success_message'] = "Service provider assigned!";
        header('Location: service_requests.php');
        exit;
    }
}

// Get service providers
$providers = $conn->query("SELECT id, name FROM users WHERE role = 4 AND status = 1")->fetchAll(PDO::FETCH_ASSOC);
?>
<?php include 'admin_header.php'; ?>

<h1>Service Requests</h1>

<div class="list-section">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>User</th>
                <th>Service</th>
                <th>Provider</th>
                <th>Status</th>
                <th>Created At</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($requests as $request): ?>
            <tr>
                <td><?php echo $request['id']; ?></td>
                <td><?php echo $request['user_name']; ?></td>
                <td><?php echo $request['service_name']; ?></td>
                <td><?php echo $request['provider_name'] ?: 'Not Assigned'; ?></td>
                <td><span class="status-<?php echo $request['status']; ?>"><?php echo ucfirst($request['status']); ?></span></td>
                <td><?php echo date('M j, Y H:i', strtotime($request['created_at'])); ?></td>
                <td>
                    <?php if($request['status'] == 'pending'): ?>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
                        <select name="provider_id" required>
                            <option value="">Select Provider</option>
                            <?php foreach($providers as $provider): ?>
                            <option value="<?php echo $provider['id']; ?>"><?php echo $provider['name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" name="assign_provider" class="btn-small">Assign</button>
                    </form>
                    <?php endif; ?>
                    
                    <a href="update_request_status.php?id=<?php echo $request['id']; ?>&status=completed" class="btn-small">Complete</a>
                    <a href="update_request_status.php?id=<?php echo $request['id']; ?>&status=cancelled" class="btn-small btn-danger">Cancel</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include 'admin_footer.php'; ?>