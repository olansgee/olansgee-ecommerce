<?php
require_once '../includes/session.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

$database = new Database();
$conn = $database->getConnection();
$functions = new Functions($conn);

// Add new product
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_product'])) {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);
    $category = trim($_POST['category']);
    
    $image_result = ['success' => false];
    
    // Handle image URL or file upload
    if(!empty($_POST['image_url'])) {
        // Download image from URL
        $image_name = downloadImageFromUrl($_POST['image_url'], 'products', $name);
        if($image_name) {
            $image_result = ['success' => true, 'file_name' => $image_name];
        } else {
            $error_message = "Failed to download image from URL";
        }
    } elseif(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        // Handle file upload
        $image_result = $functions->uploadFile($_FILES['image'], 'product');
    }
    
    if($image_result['success'] || (!empty($_POST['image_url']) && $image_result['success']) || (empty($_POST['image_url']) && !isset($_FILES['image']))) {
        $image_name = $image_result['success'] ? $image_result['file_name'] : 'default.jpg';
        
        $query = "INSERT INTO products (name, description, price, stock, image, category, status, created_at) 
                 VALUES (:name, :description, :price, :stock, :image, :category, 1, NOW())";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':description', $description);
        $stmt->bindParam(':price', $price);
        $stmt->bindParam(':stock', $stock);
        $stmt->bindParam(':image', $image_name);
        $stmt->bindParam(':category', $category);
        
        if($stmt->execute()) {
            $_SESSION['success_message'] = "Product added successfully!";
            header('Location: products.php');
            exit;
        } else {
            $error_message = "Error adding product: " . implode(" ", $stmt->errorInfo());
        }
    } else {
        $error_message = $image_result['message'] ?? "Error uploading image";
    }
}

// Delete product
if(isset($_GET['delete_product'])) {
    $product_id = intval($_GET['delete_product']);
    
    // Get product image to delete it
    $stmt = $conn->prepare("SELECT image FROM products WHERE id = :id");
    $stmt->bindParam(':id', $product_id);
    $stmt->execute();
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if($product && $product['image'] != 'default.jpg') {
        $image_path = UPLOAD_PRODUCT . $product['image'];
        if(file_exists($image_path)) {
            unlink($image_path);
        }
    }
    
    $stmt = $conn->prepare("DELETE FROM products WHERE id = :id");
    $stmt->bindParam(':id', $product_id);
    
    if($stmt->execute()) {
        $_SESSION['success_message'] = "Product deleted successfully!";
        header('Location: products.php');
        exit;
    } else {
        $error_message = "Error deleting product";
    }
}

// Toggle product status
if(isset($_GET['toggle_status'])) {
    $product_id = intval($_GET['toggle_status']);
    
    $stmt = $conn->prepare("SELECT status FROM products WHERE id = :id");
    $stmt->bindParam(':id', $product_id);
    $stmt->execute();
    $current_status = $stmt->fetchColumn();
    
    $new_status = $current_status ? 0 : 1;
    
    $stmt = $conn->prepare("UPDATE products SET status = :status WHERE id = :id");
    $stmt->bindParam(':status', $new_status);
    $stmt->bindParam(':id', $product_id);
    
    if($stmt->execute()) {
        $_SESSION['success_message'] = "Product status updated!";
        header('Location: products.php');
        exit;
    }
}

// Get all products
$products = $conn->query("SELECT * FROM products ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

// Sample products data for quick insertion
$sample_products = [
    [
        'name' => 'Wireless Mechanical Keyboard',
        'description' => 'RGB backlit mechanical keyboard with wireless connectivity and programmable keys',
        'price' => 8500.00,
        'stock' => 15,
        'category' => 'Keyboards',
        'image_url' => 'https://images.unsplash.com/photo-1541140532154-b024d705b90a?w=400'
    ],
    [
        'name' => 'Gaming Mouse RGB',
        'description' => 'High precision gaming mouse with customizable RGB lighting and 6 programmable buttons',
        'price' => 6500.00,
        'stock' => 20,
        'category' => 'Mice',
        'image_url' => 'https://images.unsplash.com/photo-1527864550417-7fd91fc51a46?w=400'
    ],
    [
        'name' => '27-inch 4K Monitor',
        'description' => 'Ultra HD monitor with IPS panel, 99% sRGB color gamut, and slim bezels',
        'price' => 45000.00,
        'stock' => 8,
        'category' => 'Monitors',
        'image_url' => 'https://images.unsplash.com/photo-1593640408182-31c70c8268f5?w=400'
    ],
    [
        'name' => 'Noise Cancelling Headphones',
        'description' => 'Wireless headphones with active noise cancellation and 30-hour battery life',
        'price' => 12500.00,
        'stock' => 12,
        'category' => 'Audio',
        'image_url' => 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=400'
    ],
    [
        'name' => 'Webcam 1080p HD',
        'description' => 'Full HD webcam with built-in microphone and automatic light correction',
        'price' => 7500.00,
        'stock' => 18,
        'category' => 'Webcams',
        'image_url' => 'https://images.unsplash.com/photo-1581291518633-83b4ebd1d83e?w=400'
    ]
];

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

<h1>Manage Products</h1>

<!-- Add Product Form -->
<div class="form-section">
    <h2>Add New Product</h2>
    <form method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <input type="text" name="name" placeholder="Product Name" required>
        </div>
        <div class="form-group">
            <textarea name="description" placeholder="Product Description" required rows="4"></textarea>
        </div>
        <div class="form-row">
            <div class="form-group">
                <input type="number" name="price" step="0.01" placeholder="Price (₦)" required min="0">
            </div>
            <div class="form-group">
                <input type="number" name="stock" placeholder="Stock Quantity" required min="0">
            </div>
            <div class="form-group">
                <input type="text" name="category" placeholder="Category" required>
            </div>
        </div>
        
        <div class="form-group">
            <label>Product Image Upload:</label>
            <input type="file" name="image" accept="image/*" id="product-image">
        </div>
        
        <div class="form-group">
            <label>Or use Image URL:</label>
            <input type="url" name="image_url" placeholder="Paste image URL here" id="image-url">
            <button type="button" onclick="loadImageFromUrl()" class="btn-small">Preview Image</button>
        </div>
        
        <div class="form-group">
            <div id="image-preview"></div>
        </div>
        
        <button type="submit" name="add_product" class="btn-primary">Add Product</button>
    </form>
</div>

<!-- Quick Sample Products -->
<div class="sample-section">
    <h2>Quick Add Sample Products</h2>
    <div class="sample-grid">
        <?php foreach($sample_products as $index => $sample): ?>
        <div class="sample-card">
            <img src="<?php echo $sample['image_url']; ?>" alt="<?php echo $sample['name']; ?>" style="width: 100px; height: 100px; object-fit: cover;">
            <h4><?php echo $sample['name']; ?></h4>
            <p><?php echo $functions->formatCurrency($sample['price']); ?></p>
            <button type="button" onclick="fillSampleForm(<?php echo $index; ?>)" class="btn-small">Quick Add</button>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Products List -->
<div class="list-section">
    <h2>Products List</h2>
    
    <div class="filters">
        <input type="text" id="product-search" placeholder="Search products..." onkeyup="filterProducts()">
        <select id="category-filter" onchange="filterProducts()">
            <option value="">All Categories</option>
            <?php
            $categories = $conn->query("SELECT DISTINCT category FROM products WHERE category IS NOT NULL ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
            foreach($categories as $category): ?>
            <option value="<?php echo htmlspecialchars($category); ?>"><?php echo htmlspecialchars($category); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    
    <div class="products-grid" id="products-grid">
        <?php foreach($products as $product): ?>
        <div class="product-card" data-category="<?php echo htmlspecialchars($product['category']); ?>">
            <img src="../uploads/products/<?php echo $product['image']; ?>" alt="<?php echo $product['name']; ?>" 
                 onerror="this.src='../assets/images/default-product.jpg'">
            <div class="product-info">
                <h3><?php echo $product['name']; ?></h3>
                <p class="price"><?php echo $functions->formatCurrency($product['price']); ?></p>
                <p class="stock">Stock: <?php echo $product['stock']; ?></p>
                <p class="category">Category: <?php echo $product['category']; ?></p>
                <p class="status">Status: 
                    <span class="status-<?php echo $product['status'] ? 'active' : 'inactive'; ?>">
                        <?php echo $product['status'] ? 'Active' : 'Inactive'; ?>
                    </span>
                </p>
            </div>
            <div class="product-actions">
                <a href="edit_product.php?id=<?php echo $product['id']; ?>" class="btn-small">Edit</a>
                <a href="products.php?toggle_status=<?php echo $product['id']; ?>" class="btn-small">
                    <?php echo $product['status'] ? 'Deactivate' : 'Activate'; ?>
                </a>
                <a href="products.php?delete_product=<?php echo $product['id']; ?>" class="btn-small btn-danger" onclick="return confirm('Are you sure you want to delete this product?')">Delete</a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    
    <?php if(empty($products)): ?>
    <p class="no-products">No products found. Add your first product above.</p>
    <?php endif; ?>
</div>

<script>
// Sample products data
const sampleProducts = <?php echo json_encode($sample_products); ?>;

function fillSampleForm(index) {
    const product = sampleProducts[index];
    document.querySelector('input[name="name"]').value = product.name;
    document.querySelector('textarea[name="description"]').value = product.description;
    document.querySelector('input[name="price"]').value = product.price;
    document.querySelector('input[name="stock"]').value = product.stock;
    document.querySelector('input[name="category"]').value = product.category;
    document.querySelector('input[name="image_url"]').value = product.image_url;
    
    // Preview the image
    loadImageFromUrl();
    
    alert('Sample product data filled. Click "Add Product" to save.');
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

function filterProducts() {
    const searchTerm = document.getElementById('product-search').value.toLowerCase();
    const categoryFilter = document.getElementById('category-filter').value.toLowerCase();
    const products = document.querySelectorAll('.product-card');
    
    products.forEach(product => {
        const name = product.querySelector('h3').textContent.toLowerCase();
        const category = product.getAttribute('data-category').toLowerCase();
        const matchesSearch = name.includes(searchTerm);
        const matchesCategory = categoryFilter === '' || category.includes(categoryFilter);
        
        if (matchesSearch && matchesCategory) {
            product.style.display = 'block';
        } else {
            product.style.display = 'none';
        }
    });
}

// Initialize image preview for file upload
document.getElementById('product-image').addEventListener('change', function(e) {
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

.products-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 1.5rem;
    margin-top: 1rem;
}

.product-card {
    background: white;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    transition: transform 0.3s ease;
}

.product-card:hover {
    transform: translateY(-2px);
}

.product-card img {
    width: 100%;
    height: 200px;
    object-fit: cover;
}

.product-info {
    padding: 1rem;
}

.product-info h3 {
    margin: 0 0 0.5rem 0;
    color: #2c3e50;
}

.product-info .price {
    font-size: 1.2rem;
    font-weight: bold;
    color: #e74c3c;
    margin: 0.5rem 0;
}

.product-info .stock,
.product-info .category,
.product-info .status {
    margin: 0.25rem 0;
    font-size: 0.9rem;
    color: #7f8c8d;
}

.product-actions {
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

.no-products {
    text-align: center;
    padding: 2rem;
    color: #7f8c8d;
    font-style: italic;
}
</style>

<?php include 'admin_footer.php'; ?>