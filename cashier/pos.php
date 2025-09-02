<?php
require_once '../includes/session.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

$database = new Database();
$conn = $database->getConnection();
$functions = new Functions($conn);

// Get all active products
$products = $conn->query("SELECT * FROM products WHERE status = 1 AND stock > 0 ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Process sale
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['process_sale'])) {
    $cart_items = json_decode($_POST['cart_items'], true);
    $total_amount = floatval($_POST['total_amount']);
    $payment_method = $_POST['payment_method'];
    $customer_type = $_POST['customer_type'];
    $user_id = ($customer_type == 'registered' && !empty($_POST['user_id'])) ? intval($_POST['user_id']) : null;
    
    // Validate cart
    if(empty($cart_items) || $total_amount <= 0) {
        $error_message = "Cart is empty or invalid total amount";
    } else {
        try {
            $conn->beginTransaction();
            
            // Create order
            $order_query = "INSERT INTO orders (user_id, cashier_id, total_amount, payment_method, status, created_at) 
                           VALUES (:user_id, :cashier_id, :total_amount, :payment_method, 'completed', NOW())";
            $order_stmt = $conn->prepare($order_query);
            $order_stmt->bindParam(':user_id', $user_id);
            $order_stmt->bindParam(':cashier_id', $_SESSION['user_id']);
            $order_stmt->bindParam(':total_amount', $total_amount);
            $order_stmt->bindParam(':payment_method', $payment_method);
            $order_stmt->execute();
            
            $order_id = $conn->lastInsertId();
            
            // Add order items and update stock
            foreach($cart_items as $item) {
                // Verify product exists and has enough stock
                $product_stmt = $conn->prepare("SELECT stock, price FROM products WHERE id = :id AND status = 1");
                $product_stmt->bindParam(':id', $item['id']);
                $product_stmt->execute();
                $product = $product_stmt->fetch(PDO::FETCH_ASSOC);
                
                if(!$product || $product['stock'] < $item['quantity']) {
                    throw new Exception("Insufficient stock for product ID: " . $item['id']);
                }
                
                $item_query = "INSERT INTO order_items (order_id, product_id, quantity, price, total) 
                              VALUES (:order_id, :product_id, :quantity, :price, :total)";
                $item_stmt = $conn->prepare($item_query);
                $item_stmt->bindParam(':order_id', $order_id);
                $item_stmt->bindParam(':product_id', $item['id']);
                $item_stmt->bindParam(':quantity', $item['quantity']);
                $item_stmt->bindParam(':price', $item['price']);
                $item_stmt->bindParam(':total', $item['total']);
                $item_stmt->execute();
                
                // Update product stock
                $update_stock = "UPDATE products SET stock = stock - :quantity WHERE id = :product_id";
                $stock_stmt = $conn->prepare($update_stock);
                $stock_stmt->bindParam(':quantity', $item['quantity']);
                $stock_stmt->bindParam(':product_id', $item['id']);
                $stock_stmt->execute();
            }
            
            $conn->commit();
            
            // Redirect to receipt
            $_SESSION['success_message'] = "Sale processed successfully!";
            header('Location: receipt.php?order_id=' . $order_id);
            exit;
            
        } catch(Exception $e) {
            $conn->rollBack();
            $error_message = "Error processing sale: " . $e->getMessage();
        }
    }
}

// Search users for registered customers
if(isset($_GET['search_users']) && !empty($_GET['search_term'])) {
    $search_term = '%' . $_GET['search_term'] . '%';
    $user_query = "SELECT id, name, email FROM users WHERE (name LIKE :search OR email LIKE :search) AND role = 3 AND status = 1 LIMIT 10";
    $user_stmt = $conn->prepare($user_query);
    $user_stmt->bindParam(':search', $search_term);
    $user_stmt->execute();
    $users = $user_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    header('Content-Type: application/json');
    echo json_encode($users);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Point of Sale - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/pos.css">
</head>
<body>
    <?php include 'cashier_header.php'; ?>

    <div class="container">
        <h1>Point of Sale</h1>
        
        <?php if(isset($error_message)): ?>
        <div class="alert alert-error"><?php echo $error_message; ?></div>
        <?php endif; ?>
        
        <div class="pos-container">
            <!-- Products Grid -->
            <div class="products-section">
                <h2>Products</h2>
                <div class="search-box">
                    <input type="text" id="product-search" placeholder="Search products..." onkeyup="filterProducts()">
                </div>
                <div class="products-grid">
                    <?php foreach($products as $product): ?>
                    <div class="product-item" data-id="<?php echo $product['id']; ?>" 
                         data-name="<?php echo htmlspecialchars($product['name']); ?>" 
                         data-price="<?php echo $product['price']; ?>"
                         data-stock="<?php echo $product['stock']; ?>">
                        <img src="../uploads/products/<?php echo $product['image']; ?>" 
                             alt="<?php echo htmlspecialchars($product['name']); ?>"
                             onerror="this.src='../assets/images/default-product.jpg'">
                        <h4><?php echo htmlspecialchars($product['name']); ?></h4>
                        <p class="price"><?php echo $functions->formatCurrency($product['price']); ?></p>
                        <p class="stock">Stock: <?php echo $product['stock']; ?></p>
                        <button class="btn-add-to-cart" onclick="addToCart(<?php echo $product['id']; ?>)">
                            Add to Cart
                        </button>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Shopping Cart -->
            <div class="cart-section">
                <h2>Shopping Cart</h2>
                <div class="cart-container">
                    <div class="cart-items" id="cart-items">
                        <div class="empty-cart">
                            <p>No items in cart</p>
                        </div>
                    </div>
                    
                    <div class="cart-summary">
                        <div class="cart-total">
                            <h3>Total: <span id="cart-total">₦0.00</span></h3>
                        </div>
                        
                        <form method="POST" id="sale-form">
                            <input type="hidden" name="cart_items" id="cart-items-input">
                            <input type="hidden" name="total_amount" id="total-amount-input">
                            
                            <div class="form-group">
                                <label>Customer Type:</label>
                                <select name="customer_type" id="customer-type" onchange="toggleCustomerType()">
                                    <option value="walkin">Walk-in Customer</option>
                                    <option value="registered">Registered User</option>
                                </select>
                            </div>
                            
                            <div class="form-group" id="user-search-group" style="display: none;">
                                <label>Search User:</label>
                                <div class="user-search-container">
                                    <input type="text" id="user-search" placeholder="Search users by name or email...">
                                    <div id="user-results" class="user-results"></div>
                                </div>
                                <input type="hidden" name="user_id" id="user-id">
                            </div>
                            
                            <div class="form-group">
                                <label>Payment Method:</label>
                                <select name="payment_method" required>
                                    <option value="cash">Cash</option>
                                    <option value="card">Card</option>
                                    <option value="transfer">Transfer</option>
                                </select>
                            </div>
                            
                            <button type="submit" name="process_sale" class="btn-primary btn-process-sale">
                                Process Sale
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    let cart = [];
    const cartItems = document.getElementById('cart-items');
    const cartTotal = document.getElementById('cart-total');
    const cartItemsInput = document.getElementById('cart-items-input');
    const totalAmountInput = document.getElementById('total-amount-input');
    const customerType = document.getElementById('customer-type');
    const userSearchGroup = document.getElementById('user-search-group');
    const userSearch = document.getElementById('user-search');
    const userResults = document.getElementById('user-results');
    const userId = document.getElementById('user-id');

    // Add product to cart
    function addToCart(productId) {
        const productItem = document.querySelector(`.product-item[data-id="${productId}"]`);
        if (!productItem) return;

        const productName = productItem.dataset.name;
        const productPrice = parseFloat(productItem.dataset.price);
        const productStock = parseInt(productItem.dataset.stock);

        if (productStock <= 0) {
            alert('Product out of stock');
            return;
        }

        const existingItem = cart.find(item => item.id == productId);
        
        if (existingItem) {
            if (existingItem.quantity >= productStock) {
                alert('Not enough stock available');
                return;
            }
            existingItem.quantity++;
            existingItem.total = existingItem.quantity * existingItem.price;
        } else {
            cart.push({
                id: productId,
                name: productName,
                price: productPrice,
                quantity: 1,
                total: productPrice
            });
        }

        updateCart();
        showNotification('Product added to cart', 'success');
    }

    // Update cart display
    function updateCart() {
        cartItems.innerHTML = '';
        
        if (cart.length === 0) {
            cartItems.innerHTML = '<div class="empty-cart"><p>No items in cart</p></div>';
            cartTotal.textContent = '₦0.00';
            cartItemsInput.value = '';
            totalAmountInput.value = '0';
            return;
        }

        let total = 0;
        
        cart.forEach(item => {
            total += item.total;
            
            const cartItem = document.createElement('div');
            cartItem.className = 'cart-item';
            cartItem.innerHTML = `
                <div class="cart-item-info">
                    <h4>${item.name}</h4>
                    <p>${formatCurrency(item.price)} × ${item.quantity}</p>
                </div>
                <div class="cart-item-actions">
                    <span class="item-total">${formatCurrency(item.total)}</span>
                    <div class="quantity-controls">
                        <button onclick="decreaseQuantity(${item.id})" class="btn-quantity">-</button>
                        <span class="quantity">${item.quantity}</span>
                        <button onclick="increaseQuantity(${item.id})" class="btn-quantity">+</button>
                    </div>
                    <button onclick="removeFromCart(${item.id})" class="btn-remove">×</button>
                </div>
            `;
            
            cartItems.appendChild(cartItem);
        });

        cartTotal.textContent = formatCurrency(total);
        cartItemsInput.value = JSON.stringify(cart);
        totalAmountInput.value = total;
    }

    // Increase item quantity
    function increaseQuantity(productId) {
        const item = cart.find(item => item.id == productId);
        if (item) {
            // Check stock (in real app, you might want to verify with server)
            const productItem = document.querySelector(`.product-item[data-id="${productId}"]`);
            const productStock = parseInt(productItem.dataset.stock);
            
            if (item.quantity >= productStock) {
                alert('Not enough stock available');
                return;
            }
            
            item.quantity++;
            item.total = item.quantity * item.price;
            updateCart();
        }
    }

    // Decrease item quantity
    function decreaseQuantity(productId) {
        const item = cart.find(item => item.id == productId);
        if (item && item.quantity > 1) {
            item.quantity--;
            item.total = item.quantity * item.price;
            updateCart();
        }
    }

    // Remove item from cart
    function removeFromCart(productId) {
        cart = cart.filter(item => item.id != productId);
        updateCart();
        showNotification('Product removed from cart', 'warning');
    }

    // Toggle customer type
    function toggleCustomerType() {
        if (customerType.value === 'registered') {
            userSearchGroup.style.display = 'block';
        } else {
            userSearchGroup.style.display = 'none';
            userId.value = '';
            userSearch.value = '';
            userResults.innerHTML = '';
        }
    }

    // Search users with debounce
    let searchTimeout;
    userSearch.addEventListener('input', function(e) {
        clearTimeout(searchTimeout);
        const searchTerm = e.target.value.trim();
        
        if (searchTerm.length < 2) {
            userResults.innerHTML = '';
            return;
        }
        
        searchTimeout = setTimeout(() => {
            searchUsers(searchTerm);
        }, 300);
    });

    // Search users function
    function searchUsers(searchTerm) {
        fetch(`?search_users=1&search_term=${encodeURIComponent(searchTerm)}`)
            .then(response => response.json())
            .then(users => {
                userResults.innerHTML = '';
                
                if (users.length === 0) {
                    userResults.innerHTML = '<div class="user-result">No users found</div>';
                    return;
                }
                
                users.forEach(user => {
                    const result = document.createElement('div');
                    result.className = 'user-result';
                    result.innerHTML = `
                        <strong>${user.name}</strong><br>
                        <small>${user.email}</small>
                    `;
                    result.addEventListener('click', function() {
                        userId.value = user.id;
                        userSearch.value = user.name;
                        userResults.innerHTML = '';
                        showNotification('User selected: ' + user.name, 'success');
                    });
                    
                    userResults.appendChild(result);
                });
            })
            .catch(error => {
                console.error('Error searching users:', error);
                userResults.innerHTML = '<div class="user-result">Error searching users</div>';
            });
    }

    // Filter products
    function filterProducts() {
        const searchTerm = document.getElementById('product-search').value.toLowerCase();
        const productItems = document.querySelectorAll('.product-item');
        
        productItems.forEach(item => {
            const name = item.dataset.name.toLowerCase();
            if (name.includes(searchTerm)) {
                item.style.display = 'block';
            } else {
                item.style.display = 'none';
            }
        });
    }

    // Utility functions
    function formatCurrency(amount) {
        return '₦' + parseFloat(amount).toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,');
    }

    function showNotification(message, type = 'success') {
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.textContent = message;
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 12px 20px;
            border-radius: 4px;
            color: white;
            z-index: 10000;
            font-weight: bold;
        `;
        
        if (type === 'success') {
            notification.style.background = '#28a745';
        } else if (type === 'error') {
            notification.style.background = '#dc3545';
        } else if (type === 'warning') {
            notification.style.background = '#ffc107';
            notification.style.color = '#212529';
        }
        
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.style.opacity = '0';
            notification.style.transition = 'opacity 0.5s';
            setTimeout(() => notification.remove(), 500);
        }, 3000);
    }

    // Initialize cart
    updateCart();
    </script>

<?php include 'cashier_footer.php'; ?>
</body>
</html>