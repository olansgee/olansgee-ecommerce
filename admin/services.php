<?php
require_once '../includes/session.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

$database = new Database();
$conn = $database->getConnection();
$functions = new Functions($conn);

// Add new service
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_service'])) {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = floatval($_POST['price']);
    $category = trim($_POST['category']);
    
    $image_result = ['success' => false];
    
    // Handle image URL or file upload
    if(!empty($_POST['image_url'])) {
        // Download image from URL
        $image_name = downloadImageFromUrl($_POST['image_url'], 'services', $name);
        if($image_name) {
            $image_result = ['success' => true, 'file_name' => $image_name];
        } else {
            $error_message = "Failed to download image from URL";
        }
    } elseif(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        // Handle file upload
        $image_result = $functions->uploadFile($_FILES['image'], 'service');
    }
    
    if($image_result['success'] || (!empty($_POST['image_url']) && $image_result['success']) || (empty($_POST['image_url']) && !isset($_FILES['image']))) {
        $image_name = $image_result['success'] ? $image_result['file_name'] : 'default.jpg';
        
        $query = "INSERT INTO services (name, description, price, image, category, status, created_at) 
                 VALUES (:name, :description, :price, :image, :category, 1, NOW())";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':description', $description);
        $stmt->bindParam(':price', $price);
        $stmt->bindParam(':image', $image_name);
        $stmt->bindParam(':category', $category);
        
        if($stmt->execute()) {
            $_SESSION['success_message'] = "Service added successfully!";
            header('Location: services.php');
            exit;
        } else {
            $error_message = "Error adding service: " . implode(" ", $stmt->errorInfo());
        }
    } else {
        $error_message = $image_result['message'] ?? "Error uploading image";
    }
}

// Delete service
if(isset($_GET['delete_service'])) {
    $service_id = intval($_GET['delete_service']);
    
    // Get service image to delete it
    $stmt = $conn->prepare("SELECT image FROM services WHERE id = :id");
    $stmt->bindParam(':id', $service_id);
    $stmt->execute();
    $service = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if($service && $service['image'] != 'default.jpg') {
        $image_path = UPLOAD_SERVICE . $service['image'];
        if(file_exists($image_path)) {
            unlink($image_path);
        }
    }
    
    $stmt = $conn->prepare("DELETE FROM services WHERE id = :id");
    $stmt->bindParam(':id', $service_id);
    
    if($stmt->execute()) {
        $_SESSION['success_message'] = "Service deleted successfully!";
        header('Location: services.php');
        exit;
    } else {
        $error_message = "Error deleting service";
    }
}

// Toggle service status
if(isset($_GET['toggle_status'])) {
    $service_id = intval($_GET['toggle_status']);
    
    $stmt = $conn->prepare("SELECT status FROM services WHERE id = :id");
    $stmt->bindParam(':id', $service_id);
    $stmt->execute();
    $current_status = $stmt->fetchColumn();
    
    $new_status = $current_status ? 0 : 1;
    
    $stmt = $conn->prepare("UPDATE services SET status = :status WHERE id = :id");
    $stmt->bindParam(':status', $new_status);
    $stmt->bindParam(':id', $service_id);
    
    if($stmt->execute()) {
        $_SESSION['success_message'] = "Service status updated!";
        header('Location: services.php');
        exit;
    }
}

// Get all services
$services = $conn->query("SELECT * FROM services ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

// Sample services data for quick insertion
$sample_services = [
    [
        'name' => 'Web Development',
        'description' => 'Professional website development using modern frameworks like React, Vue, and Angular. Responsive design, SEO optimization, and cross-browser compatibility.',
        'price' => 150000.00,
        'category' => 'Development',
        'image_url' => 'https://images.unsplash.com/photo-1627398242454-45a1465c2479?w=400'
    ],
    [
        'name' => 'Software Engineering',
        'description' => 'Custom software solutions, system architecture design, and enterprise application development with scalable and maintainable code.',
        'price' => 200000.00,
        'category' => 'Development',
        'image_url' => 'https://images.unsplash.com/photo-1515879218367-8466d910aaa4?w=400'
    ],
    [
        'name' => 'Data Analysis',
        'description' => 'Statistical analysis, data visualization, and insights generation using tools like Python, R, and Tableau.',
        'price' => 120000.00,
        'category' => 'Data Science',
        'image_url' => 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?w=400'
    ],
    [
        'name' => 'Machine Learning',
        'description' => 'Building predictive models, recommendation systems, and AI solutions using scikit-learn, TensorFlow, and PyTorch.',
        'price' => 250000.00,
        'category' => 'AI/ML',
        'image_url' => 'https://images.unsplash.com/photo-1555949963-aa79dcee981c?w=400'
    ],
    [
        'name' => 'Graphic Design',
        'description' => 'Logo design, branding, marketing materials, and digital graphics using Adobe Creative Suite.',
        'price' => 75000.00,
        'category' => 'Design',
        'image_url' => 'https://images.unsplash.com/photo-1626785774573-4b799315345d?w=400'
    ]
];

// Function to download image from URL
function downloadImageFromUrl($url, $type, $name) {
    $upload_dir = $type == 'services' ? UPLOAD_SERVICE : UPLOAD_PRODUCT;
    
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $image_data = @file_get_contents($url);
    if ($image_data === false) {
        return false;
    }
    
    $file_extension = pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION);
    $file_extension = $file_extension ?: 'jpg';
    
    $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $name) . '.' . $file_extension;
    $filepath = $upload_dir . $filename;
    
    if (file_put_contents($filepath, $image_data)) {
        return $filename;
    }
    
    return false;
}
?>
<?php include 'admin_header.php'; ?>

<h1>Manage Services</h1>

<!-- Add Service Form -->
<div class="form-section">
    <h2>Add New Service</h2>
    <form method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <input type="text" name="name" placeholder="Service Name" required>
        </div>
        <div class="form-group">
            <textarea name="description" placeholder="Service Description" required rows="4"></textarea>
        </div>
        <div class="form-row">
            <div class="form-group">
                <input type="number" name="price" step="0.01" placeholder="Price (₦)" required min="0">
            </div>
            <div class="form-group">
                <input type="text" name="category" placeholder="Category" required>
            </div>
        </div>
        
        <div class="form-group">
            <label>Service Image Upload:</label>
            <input type="file" name="image" accept="image/*" id="service-image">
        </div>
        
        <div class="form-group">
            <label>Or use Image URL:</label>
            <input type="url" name="image_url" placeholder="Paste image URL here" id="image-url">
            <button type="button" onclick="loadImageFromUrl()" class="btn-small">Preview Image</button>
        </div>
        
        <div class="form-group">
            <div id="image-preview"></div>
        </div>
        
        <button type="submit" name="add_service" class="btn-primary">Add Service</button>
    </form>
</div>

<!-- Quick Sample Services -->
<div class="sample-section">
    <h2>Quick Add Sample Services</h2>
    <div class="sample-grid">
        <?php foreach($sample_services as $index => $sample): ?>
        <div class="sample-card">
            <img src="<?php echo $sample['image_url']; ?>" alt="<?php echo $sample['name']; ?>" style="width: 100px; height: 100px; object-fit: cover;">
            <h4><?php echo $sample['name']; ?></h4>
            <p><?php echo $functions->formatCurrency($sample['price']); ?></p>
            <button type="button" onclick="fillSampleForm(<?php echo $index; ?>)" class="btn-small">Quick Add</button>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Services List -->
<div class="list-section">
    <h2>Services List</h2>
    
    <div class="filters">
        <input type="text" id="service-search" placeholder="Search services..." onkeyup="filterServices()">
        <select id="category-filter" onchange="filterServices()">
            <option value="">All Categories</option>
            <?php
            $categories = $conn->query("SELECT DISTINCT category FROM services WHERE category IS NOT NULL ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
            foreach($categories as $category): ?>
            <option value="<?php echo htmlspecialchars($category); ?>"><?php echo htmlspecialchars($category); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    
    <div class="services-grid" id="services-grid">
        <?php foreach($services as $service): ?>
        <div class="service-card" data-category="<?php echo htmlspecialchars($service['category']); ?>">
            <img src="../uploads/services/<?php echo $service['image']; ?>" alt="<?php echo $service['name']; ?>" 
                 onerror="this.src='../assets/images/default-service.jpg'">
            <div class="service-info">
                <h3><?php echo $service['name']; ?></h3>
                <p class="price"><?php echo $functions->formatCurrency($service['price']); ?></p>
                <p class="category">Category: <?php echo $service['category']; ?></p>
                <p class="status">Status: 
                    <span class="status-<?php echo $service['status'] ? 'active' : 'inactive'; ?>">
                        <?php echo $service['status'] ? 'Active' : 'Inactive'; ?>
                    </span>
                </p>
            </div>
            <div class="service-actions">
                <a href="edit_service.php?id=<?php echo $service['id']; ?>" class="btn-small">Edit</a>
                <a href="services.php?toggle_status=<?php echo $service['id']; ?>" class="btn-small">
                    <?php echo $service['status'] ? 'Deactivate' : 'Activate'; ?>
                </a>
                <a href="services.php?delete_service=<?php echo $service['id']; ?>" class="btn-small btn-danger" onclick="return confirm('Are you sure you want to delete this service?')">Delete</a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    
    <?php if(empty($services)): ?>
    <p class="no-services">No services found. Add your first service above.</p>
    <?php endif; ?>
</div>

<script>
// Sample services data
const sampleServices = <?php echo json_encode($sample_services); ?>;

function fillSampleForm(index) {
    const service = sampleServices[index];
    document.querySelector('input[name="name"]').value = service.name;
    document.querySelector('textarea[name="description"]').value = service.description;
    document.querySelector('input[name="price"]').value = service.price;
    document.querySelector('input[name="category"]').value = service.category;
    document.querySelector('input[name="image_url"]').value = service.image_url;
    
    // Preview the image
    loadImageFromUrl();
    
    alert('Sample service data filled. Click "Add Service" to save.');
}

function loadImageFromUrl() {
    const url = document.getElementById('image-url').value;
    const preview = document.getElementById('image-preview');
    
    if (url) {
        preview.innerHTML = '<p>Loading image...</p>';
        
        const img = new Image();
        img.onload = function() {
            preview.innerHTML = '';
            const previewImg = document.createElement('img');
            previewImg.src = url;
            previewImg.style.maxWidth = '200px';
            previewImg.style.maxHeight = '200px';
            previewImg.style.borderRadius = '4px';
            preview.appendChild(previewImg);
        };
        img.onerror = function() {
            preview.innerHTML = '<p style="color: #e74c3c;">Failed to load image from URL</p>';
        };
        img.src = url;
    } else {
        preview.innerHTML = '<p>Enter image URL and click Preview</p>';
    }
}

function filterServices() {
    const searchTerm = document.getElementById('service-search').value.toLowerCase();
    const categoryFilter = document.getElementById('category-filter').value.toLowerCase();
    const services = document.querySelectorAll('.service-card');
    
    services.forEach(service => {
        const name = service.querySelector('h3').textContent.toLowerCase();
        const category = service.getAttribute('data-category').toLowerCase();
        const matchesSearch = name.includes(searchTerm);
        const matchesCategory = categoryFilter === '' || category.includes(categoryFilter);
        
        if (matchesSearch && matchesCategory) {
            service.style.display = 'block';
        } else {
            service.style.display = 'none';
        }
    });
}

// Initialize image preview for file upload
document.getElementById('service-image').addEventListener('change', function(e) {
    const file = this.files[0];
    const preview = document.getElementById('image-preview');
    
    if (file && file.type.match('image.*')) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.innerHTML = '';
            const img = document.createElement('img');
            img.src = e.target.result;
            img.style.maxWidth = '200px';
            img.style.maxHeight = '200px';
            img.style.borderRadius = '4px';
            preview.appendChild(img);
        };
        reader.readAsDataURL(file);
    } else {
        preview.innerHTML = '<p style="color: #e74c3c;">Please select a valid image file</p>';
    }
});
</script>

<style>
.form-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 1rem;
}

.sample-section {
    background: #f8f9fa;
    padding: 2rem;
    border-radius: 8px;
    margin: 2rem 0;
}

.sample-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1rem;
    margin-top: 1rem;
}

.sample-card {
    background: white;
    padding: 1rem;
    border-radius: 8px;
    text-align: center;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.sample-card h4 {
    margin: 0.5rem 0;
    font-size: 0.9rem;
}

.services-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 1.5rem;
    margin-top: 1rem;
}

.service-card {
    background: white;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    transition: transform 0.3s ease;
}

.service-card:hover {
    transform: translateY(-2px);
}

.service-card img {
    width: 100%;
    height: 200px;
    object-fit: cover;
}

.service-info {
    padding: 1rem;
}

.service-info h3 {
    margin: 0 0 0.5rem 0;
    color: #2c3e50;
}

.service-info .price {
    font-size: 1.2rem;
    font-weight: bold;
    color: #e74c3c;
    margin: 0.5rem 0;
}

.service-info .category,
.service-info .status {
    margin: 0.25rem 0;
    font-size: 0.9rem;
    color: #7f8c8d;
}

.service-actions {
    padding: 1rem;
    background: #f8f9fa;
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.filters {
    background: white;
    padding: 1rem;
    border-radius: 8px;
    margin-bottom: 1rem;
    display: flex;
    gap: 1rem;
    align-items: center;
}

.filters input,
.filters select {
    padding: 0.5rem;
    border: 1px solid #ddd;
    border-radius: 4px;
    flex: 1;
}

.no-services {
    text-align: center;
    padding: 2rem;
    color: #7f8c8d;
    font-style: italic;
}
</style>

<?php include 'admin_footer.php'; ?>    