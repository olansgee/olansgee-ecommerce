<?php
require_once '../includes/session.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

$database = new Database();
$conn = $database->getConnection();
$functions = new Functions($conn);

$product_id = $_GET['id'] ?? 0;

// Get product data
$product = [];
if ($product_id) {
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = :id");
    $stmt->bindParam(':id', $product_id);
    $stmt->execute();
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
}

if (!$product) {
    $_SESSION['error_message'] = "Product not found!";
    header('Location: products.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_product'])) {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);
    $category = trim($_POST['category']);
    $status = intval($_POST['status']);
    
    $image_name = $product['image'];
    
    // Handle image upload if new file is provided
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $image_result = $functions->uploadFile($_FILES['image'], 'product');
        
        if ($image_result['success']) {
            // Delete old image if it's not the default
            if ($image_name != 'default.jpg') {
                $old_image_path = UPLOAD_PRODUCT . $image_name;
                if (file_exists($old_image_path)) {
                    unlink($old_image_path);
                }
            }
            $image_name = $image_result['file_name'];
        } else {
            $error_message = $image_result['message'];
        }
    }
    
    // Handle image URL if provided
    if (!empty($_POST['image_url'])) {
        $image_name = downloadImageFromUrl($_POST['image_url'], 'products', $name);
    }

    // Update product in database
    $query = "UPDATE products SET 
              name = :name, 
              description = :description, 
              price = :price, 
              stock = :stock, 
              category = :category, 
              image = :image, 
              status = :status, 
              updated_at = NOW() 
              WHERE id = :id";

    $stmt = $conn->prepare($query);
    $stmt->bindParam(':name', $name);
    $stmt->bindParam(':description', $description);
    $stmt->bindParam(':price', $price);
    $stmt->bindParam(':stock', $stock);
    $stmt->bindParam(':category', $category);
    $stmt->bindParam(':image', $image_name);
    $stmt->bindParam(':status', $status);
    $stmt->bindParam(':id', $product_id);

    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Product updated successfully!";
        header('Location: products.php');
        exit;
    } else {
        $error_message = "Error updating product: " . implode(" ", $stmt->errorInfo());
    }
}

// Function to download image from URL
function downloadImageFromUrl($url, $type, $name) {
    $upload_dir = $type == 'products' ? UPLOAD_PRODUCT : UPLOAD_SERVICE;
    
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

<div class="container">
    <div class="page-header">
        <a href="products.php" class="btn-back">
            <i class="fas fa-arrow-left"></i> Back to Products
        </a>
        <h1>✏️ Edit Product</h1>
    </div>

    <div class="edit-product-container">
        <div class="product-form-section">
            <div class="form-card">
                <h2>📋 Product Information</h2>
                <form method="POST" enctype="multipart/form-data" id="editProductForm">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="name">Product Name *</label>
                            <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($product['name']); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="price">Price (₦) *</label>
                            <input type="number" id="price" name="price" step="0.01" min="0" value="<?php echo $product['price']; ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="stock">Stock Quantity *</label>
                            <input type="number" id="stock" name="stock" min="0" value="<?php echo $product['stock']; ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="category">Category *</label>
                            <input type="text" id="category" name="category" value="<?php echo htmlspecialchars($product['category']); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="status">Status</label>
                            <select id="status" name="status">
                                <option value="1" <?php echo $product['status'] ? 'selected' : ''; ?>>Active</option>
                                <option value="0" <?php echo !$product['status'] ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>

                        <div class="form-group full-width">
                            <label for="description">Description *</label>
                            <textarea id="description" name="description" rows="4" required><?php echo htmlspecialchars($product['description']); ?></textarea>
                        </div>
                    </div>

                    <div class="image-upload-section">
                        <h3>🖼️ Product Image</h3>
                        <div class="image-upload-grid">
                            <div class="current-image">
                                <h4>Current Image</h4>
                                <div class="image-preview">
                                    <img src="../uploads/products/<?php echo $product['image']; ?>" 
                                         alt="<?php echo htmlspecialchars($product['name']); ?>"
                                         onerror="this.src='../assets/images/default-product.jpg'">
                                    <div class="image-info">
                                        <span><?php echo $product['image']; ?></span>
                                    </div>
                                </div>
                            </div>

                            <div class="upload-options">
                                <div class="upload-option">
                                    <h4>Upload New Image</h4>
                                    <div class="file-upload">
                                        <input type="file" id="image" name="image" accept="image/*" onchange="previewImage(this)">
                                        <label for="image" class="file-upload-label">
                                            <i class="fas fa-upload"></i>
                                            Choose File
                                        </label>
                                        <div id="file-name"></div>
                                    </div>
                                </div>

                                <div class="upload-option">
                                    <h4>Or Use Image URL</h4>
                                    <input type="url" name="image_url" placeholder="Paste image URL here" id="image-url">
                                    <button type="button" onclick="loadImageFromUrl()" class="btn-secondary">
                                        <i class="fas fa-eye"></i> Preview
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="image-preview-container">
                            <h4>Image Preview</h4>
                            <div id="image-preview" class="preview-area">
                                <p>No image selected. Upload a file or enter URL to preview.</p>
                            </div>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="button" onclick="window.history.back()" class="btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                        <button type="submit" name="update_product" class="btn-primary">
                            <i class="fas fa-save"></i> Update Product
                        </button>
                        <button type="button" onclick="resetForm()" class="btn-outline">
                            <i class="fas fa-redo"></i> Reset
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="product-preview-section">
            <div class="preview-card">
                <h2>👀 Live Preview</h2>
                <div class="product-preview">
                    <div class="preview-image">
                        <img src="../uploads/products/<?php echo $product['image']; ?>" 
                             alt="Product Preview" 
                             id="preview-image"
                             onerror="this.src='../assets/images/default-product.jpg'">
                    </div>
                    <div class="preview-details">
                        <h3 id="preview-name"><?php echo htmlspecialchars($product['name']); ?></h3>
                        <p class="preview-price" id="preview-price">₦<?php echo number_format($product['price'], 2); ?></p>
                        <p class="preview-stock" id="preview-stock">
                            <i class="fas fa-box"></i>
                            <?php echo $product['stock']; ?> in stock
                        </p>
                        <p class="preview-category" id="preview-category">
                            <i class="fas fa-tag"></i>
                            <?php echo htmlspecialchars($product['category']); ?>
                        </p>
                        <div class="preview-description" id="preview-description">
                            <?php echo nl2br(htmlspecialchars($product['description'])); ?>
                        </div>
                        <div class="preview-status">
                            <span class="status-badge status-<?php echo $product['status'] ? 'active' : 'inactive'; ?>">
                                <?php echo $product['status'] ? 'Active' : 'Inactive'; ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="quick-stats-card">
                <h2>📊 Product Stats</h2>
                <div class="stats-list">
                    <div class="stat-item">
                        <i class="fas fa-calendar-plus"></i>
                        <span>Created: <?php echo date('M j, Y', strtotime($product['created_at'])); ?></span>
                    </div>
                    <div class="stat-item">
                        <i class="fas fa-calendar-check"></i>
                        <span>Updated: <?php echo date('M j, Y', strtotime($product['updated_at'])); ?></span>
                    </div>
                    <div class="stat-item">
                        <i class="fas fa-shopping-cart"></i>
                        <span>Total Orders: 
                            <?php 
                            $order_count = $conn->query("SELECT COUNT(*) FROM order_items WHERE product_id = {$product['id']}")->fetchColumn();
                            echo $order_count;
                            ?>
                        </span>
                    </div>
                    <div class="stat-item">
                        <i class="fas fa-cubes"></i>
                        <span>Total Sold: 
                            <?php 
                            $total_sold = $conn->query("SELECT SUM(quantity) FROM order_items WHERE product_id = {$product['id']}")->fetchColumn();
                            echo $total_sold ?: '0';
                            ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Live preview functionality
document.addEventListener('DOMContentLoaded', function() {
    // Update preview on input changes
    const formInputs = ['name', 'price', 'stock', 'category', 'description', 'status'];
    
    formInputs.forEach(inputId => {
        const input = document.getElementById(inputId);
        if (input) {
            input.addEventListener('input', updatePreview);
        }
    });

    // Initial preview update
    updatePreview();
});

function updatePreview() {
    // Update name
    document.getElementById('preview-name').textContent = document.getElementById('name').value;
    
    // Update price
    const price = parseFloat(document.getElementById('price').value) || 0;
    document.getElementById('preview-price').textContent = '₦' + price.toFixed(2);
    
    // Update stock
    const stock = parseInt(document.getElementById('stock').value) || 0;
    document.getElementById('preview-stock').innerHTML = 
        `<i class="fas fa-box"></i> ${stock} in stock`;
    
    // Update category
    document.getElementById('preview-category').innerHTML = 
        `<i class="fas fa-tag"></i> ${document.getElementById('category').value}`;
    
    // Update description
    document.getElementById('preview-description').textContent = document.getElementById('description').value;
    
    // Update status
    const status = document.getElementById('status').value;
    const statusBadge = document.querySelector('.preview-status .status-badge');
    statusBadge.className = `status-badge status-${status ? 'active' : 'inactive'}`;
    statusBadge.textContent = status ? 'Active' : 'Inactive';
}

// Image preview functionality
function previewImage(input) {
    const preview = document.getElementById('image-preview');
    const file = input.files[0];
    
    if (file && file.type.match('image.*')) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.innerHTML = `
                <img src="${e.target.result}" alt="Image Preview" class="preview-img">
                <div class="preview-info">
                    <span>${file.name}</span>
                    <span>${(file.size / 1024).toFixed(1)} KB</span>
                </div>
            `;
            document.getElementById('preview-image').src = e.target.result;
        };
        reader.readAsDataURL(file);
        
        // Show file name
        document.getElementById('file-name').textContent = file.name;
    } else {
        preview.innerHTML = '<p>Please select a valid image file</p>';
    }
}

function loadImageFromUrl() {
    const url = document.getElementById('image-url').value;
    const preview = document.getElementById('image-preview');
    
    if (url) {
        preview.innerHTML = '<p>Loading image...</p>';
        
        const img = new Image();
        img.onload = function() {
            preview.innerHTML = `
                <img src="${url}" alt="Image Preview" class="preview-img">
                <div class="preview-info">
                    <span>URL Image</span>
                    <span>Loaded from URL</span>
                </div>
            `;
            document.getElementById('preview-image').src = url;
        };
        img.onerror = function() {
            preview.innerHTML = '<p class="error">Failed to load image from URL</p>';
        };
        img.src = url;
    } else {
        preview.innerHTML = '<p>Enter image URL and click Preview</p>';
    }
}

// Form validation
document.getElementById('editProductForm').addEventListener('submit', function(e) {
    const requiredFields = this.querySelectorAll('[required]');
    let isValid = true;

    requiredFields.forEach(field => {
        if (!field.value.trim()) {
            isValid = false;
            field.style.borderColor = '#dc3545';
            field.style.boxShadow = '0 0 0 2px rgba(220, 53, 69, 0.2)';
        } else {
            field.style.borderColor = '';
            field.style.boxShadow = '';
        }
    });

    if (!isValid) {
        e.preventDefault();
        showNotification('Please fill in all required fields.', 'error');
    }
});

function resetForm() {
    if (confirm('Are you sure you want to reset all changes?')) {
        document.getElementById('editProductForm').reset();
        updatePreview();
        document.getElementById('image-preview').innerHTML = '<p>No image selected. Upload a file or enter URL to preview.</p>';
        document.getElementById('file-name').textContent = '';
        document.getElementById('preview-image').src = '../uploads/products/<?php echo $product["image"]; ?>';
    }
}

function showNotification(message, type = 'success') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check' : 'exclamation'}-circle"></i>
        <span>${message}</span>
        <button onclick="this.parentElement.remove()">&times;</button>
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.opacity = '0';
        notification.style.transition = 'opacity 0.5s';
        setTimeout(() => notification.remove(), 500);
    }, 3000);
}

// Auto-save form data
let saveTimeout;
document.querySelectorAll('#editProductForm input, #editProductForm textarea, #editProductForm select').forEach(input => {
    input.addEventListener('input', function() {
        clearTimeout(saveTimeout);
        saveTimeout = setTimeout(saveFormState, 1000);
    });
});

function saveFormState() {
    const formData = new FormData(document.getElementById('editProductForm'));
    localStorage.setItem('productEditBackup', JSON.stringify(Object.fromEntries(formData)));
}

// Load saved form data
window.addEventListener('load', function() {
    const savedData = localStorage.getItem('productEditBackup');
    if (savedData) {
        const data = JSON.parse(savedData);
        Object.keys(data).forEach(key => {
            const input = document.querySelector(`[name="${key}"]`);
            if (input && input.type !== 'file') {
                input.value = data[key];
            }
        });
        updatePreview();
        localStorage.removeItem('productEditBackup');
    }
});
</script>

<style>
.edit-product-container {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 2rem;
    margin-top: 2rem;
}

.form-card, .preview-card, .quick-stats-card {
    background: white;
    padding: 2rem;
    border-radius: 15px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    margin-bottom: 2rem;
}

.form-card h2, .preview-card h2, .quick-stats-card h2 {
    margin: 0 0 1.5rem 0;
    color: #2c3e50;
    border-bottom: 2px solid #3498db;
    padding-bottom: 0.5rem;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.form-group {
    display: flex;
    flex-direction: column;
}

.form-group.full-width {
    grid-column: 1 / -1;
}

.form-group label {
    font-weight: 600;
    margin-bottom: 0.5rem;
    color: #2c3e50;
}

.form-group input,
.form-group select,
.form-group textarea {
    padding: 0.75rem;
    border: 2px solid #e9ecef;
    border-radius: 8px;
    font-size: 1rem;
    transition: border-color 0.3s ease;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    outline: none;
    border-color: #3498db;
    box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
}

.form-group textarea {
    resize: vertical;
    min-height: 120px;
}

.image-upload-section {
    margin: 2rem 0;
}

.image-upload-section h3 {
    margin: 0 0 1rem 0;
    color: #2c3e50;
}

.image-upload-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1.5rem;
    margin-bottom: 1.5rem;
}

.current-image h4,
.upload-option h4 {
    margin: 0 0 1rem 0;
    color: #6c757d;
}

.image-preview {
    text-align: center;
}

.image-preview img {
    width: 100%;
    max-width: 200px;
    height: 200px;
    object-fit: cover;
    border-radius: 8px;
    border: 2px solid #e9ecef;
}

.image-info {
    margin-top: 0.5rem;
    font-size: 0.9rem;
    color: #6c757d;
}

.upload-options {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.file-upload {
    position: relative;
}

.file-upload input[type="file"] {
    position: absolute;
    left: -9999px;
}

.file-upload-label {
    display: inline-block;
    padding: 0.75rem 1.5rem;
    background: #f8f9fa;
    border: 2px dashed #dee2e6;
    border-radius: 8px;
    cursor: pointer;
    text-align: center;
    transition: all 0.3s ease;
}

.file-upload-label:hover {
    background: #e9ecef;
    border-color: #3498db;
}

#file-name {
    margin-top: 0.5rem;
    font-size: 0.9rem;
    color: #6c757d;
}

.image-preview-container {
    margin-top: 1.5rem;
}

.image-preview-container h4 {
    margin: 0 0 1rem 0;
    color: #6c757d;
}

.preview-area {
    border: 2px dashed #dee2e6;
    border-radius: 8px;
    padding: 1.5rem;
    text-align: center;
    min-height: 200px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.preview-area img {
    max-width: 100%;
    max-height: 180px;
    border-radius: 6px;
}

.preview-info {
    margin-top: 0.5rem;
    display: flex;
    justify-content: space-between;
    font-size: 0.8rem;
    color: #6c757d;
}

.form-actions {
    display: flex;
    gap: 1rem;
    justify-content: flex-end;
    margin-top: 2rem;
    padding-top: 1.5rem;
    border-top: 2px solid #f1f3f4;
}

/* Product Preview */
.product-preview {
    border: 2px solid #f1f3f4;
    border-radius: 12px;
    overflow: hidden;
}

.preview-image {
    height: 200px;
    overflow: hidden;
}

.preview-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.preview-details {
    padding: 1.5rem;
}

.preview-details h3 {
    margin: 0 0 0.5rem 0;
    color: #2c3e50;
    font-size: 1.3rem;
}

.preview-price {
    font-size: 1.5rem;
    font-weight: 700;
    color: #e74c3c;
    margin: 0 0 1rem 0;
}

.preview-stock,
.preview-category {
    margin: 0.5rem 0;
    color: #6c757d;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.preview-description {
    margin: 1rem 0;
    color: #6c757d;
    line-height: 1.6;
}

.preview-status {
    margin-top: 1rem;
}

.status-badge {
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-size: 0.9rem;
    font-weight: 600;
}

.status-active {
    background: #d4edda;
    color: #155724;
}

.status-inactive {
    background: #f8d7da;
    color: #721c24;
}

/* Quick Stats */
.stats-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.stat-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.75rem;
    background: #f8f9fa;
    border-radius: 8px;
}

.stat-item i {
    color: #3498db;
    width: 20px;
}

/* Notifications */
.notification {
    position: fixed;
    top: 20px;
    right: 20px;
    padding: 1rem 1.5rem;
    border-radius: 8px;
    color: white;
    z-index: 10000;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    display: flex;
    align-items: center;
    gap: 0.75rem;
    animation: slideIn 0.3s ease-in-out;
}

.notification-success {
    background: #28a745;
}

.notification-error {
    background: #dc3545;
}

.notification button {
    background: none;
    border: none;
    color: inherit;
    font-size: 1.2rem;
    cursor: pointer;
    margin-left: auto;
}

@keyframes slideIn {
    from { transform: translateX(100%); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
}

/* Responsive Design */
@media (max-width: 1024px) {
    .edit-product-container {
        grid-template-columns: 1fr;
    }
    
    .image-upload-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .form-grid {
        grid-template-columns: 1fr;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .product-preview {
        margin-bottom: 2rem;
    }
}

@media (max-width: 480px) {
    .form-card, .preview-card, .quick-stats-card {
        padding: 1.5rem;
    }
    
    .preview-image {
        height: 150px;
    }
}
</style>

<?php include 'admin_footer.php'; ?>