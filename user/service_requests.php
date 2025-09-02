<?php
require_once '../includes/session.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

$database = new Database();
$conn = $database->getConnection();
$functions = new Functions($conn);

$user_id = $_SESSION['user_id'];

// Get all services for dropdown
$services = $conn->query("SELECT * FROM services WHERE status = 1")->fetchAll(PDO::FETCH_ASSOC);

// Create service request
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_request'])) {
    $service_id = $_POST['service_id'];
    $description = $_POST['description'];
    
    $query = "INSERT INTO service_requests (user_id, service_id, description, created_at) 
             VALUES (:user_id, :service_id, :description, NOW())";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':service_id', $service_id);
    $stmt->bindParam(':description', $description);
    
    if($stmt->execute()) {
        $_SESSION['success_message'] = "Service request submitted successfully!";
        header('Location: service_requests.php');
        exit;
    } else {
        $error_message = "Error submitting service request";
    }
}

// Get user service requests
$requests = $conn->query("SELECT sr.*, s.name as service_name, p.name as provider_name 
                         FROM service_requests sr 
                         JOIN services s ON sr.service_id = s.id 
                         LEFT JOIN users p ON sr.provider_id = p.id 
                         WHERE sr.user_id = $user_id 
                         ORDER BY sr.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<?php include 'user_header.php'; ?>

<h1>Service Requests</h1>

<!-- Create Request Form -->
<div class="form-section">
    <h2>Request a Service</h2>
    <form method="POST">
        <div class="form-group">
            <label>Select Service:</label>
            <select name="service_id" required>
                <option value="">Choose a service...</option>
                <?php foreach($services as $service): ?>
                <option value="<?php echo $service['id']; ?>"><?php echo $service['name']; ?> - <?php echo $functions->formatCurrency($service['price']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Description:</label>
            <textarea name="description" placeholder="Describe your service needs..." required></textarea>
        </div>
        <button type="submit" name="create_request" class="btn-primary">Submit Request</button>
    </form>
</div>

<!-- Requests List -->
<div class="list-section">
    <h2>My Service Requests</h2>
    <?php if($requests): ?>
    <table>
        <thead>
            <tr>
                <th>Service</th>
                <th>Description</th>
                <th>Provider</th>
                <th>Status</th>
                <th>Created At</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($requests as $request): ?>
            <tr>
                <td><?php echo $request['service_name']; ?></td>
                <td><?php echo $request['description']; ?></td>
                <td><?php echo $request['provider_name'] ?: 'Not Assigned'; ?></td>
                <td><span class="status-<?php echo $request['status']; ?>"><?php echo ucfirst($request['status']); ?></span></td>
                <td><?php echo date('M j, Y H:i', strtotime($request['created_at'])); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <p>No service requests found.</p>
    <?php endif; ?>
</div>

<?php include 'user_footer.php'; ?>