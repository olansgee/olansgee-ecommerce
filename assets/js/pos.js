// POS System JavaScript
document.addEventListener('DOMContentLoaded', function() {
    initPOS();
});

function initPOS() {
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
    
    // Initialize product items
    const productItems = document.querySelectorAll('.product-item');
    productItems.forEach(item => {
        item.addEventListener('click', function() {
            const productId = this.dataset.id;
            const productName = this.dataset.name;
            const productPrice = parseFloat(this.dataset.price);
            const productStock = parseInt(this.dataset.stock);
            
            if (productStock <= 0) {
                App.showNotification('Product out of stock', 'error');
                return;
            }
            
            addToCart(productId, productName, productPrice, productStock);
        });
    });
    
    // Customer type change
    customerType.addEventListener('change', function() {
        if (this.value === 'registered') {
            userSearchGroup.style.display = 'block';
        } else {
            userSearchGroup.style.display = 'none';
            userId.value = '';
        }
    });
    
    // User search functionality
    userSearch.addEventListener('input', App.debounce(function(e) {
        const searchTerm = e.target.value.trim();
        
        if (searchTerm.length < 2) {
            userResults.innerHTML = '';
            return;
        }
        
        searchUsers(searchTerm);
    }, 300));
    
    // Product search
    const productSearch = document.getElementById('product-search');
    productSearch.addEventListener('input', function(e) {
        const searchTerm = e.target.value.toLowerCase();
        
        productItems.forEach(item => {
            const productName = item.dataset.name.toLowerCase();
            if (productName.includes(searchTerm)) {
                item.style.display = 'block';
            } else {
                item.style.display = 'none';
            }
        });
    });
    
    function addToCart(productId, productName, productPrice, productStock) {
        const existingItem = cart.find(item => item.id === productId);
        
        if (existingItem) {
            if (existingItem.quantity >= productStock) {
                App.showNotification('Not enough stock available', 'error');
                return;
            }
            existingItem.quantity++;
            existingItem.total = existingItem.quantity * existingItem.price;
        } else {
            if (productStock < 1) {
                App.showNotification('Product out of stock', 'error');
                return;
            }
            cart.push({
                id: productId,
                name: productName,
                price: productPrice,
                quantity: 1,
                total: productPrice
            });
        }
        
        updateCart();
        App.showNotification('Product added to cart', 'success');
    }
    
    function updateCart() {
        cartItems.innerHTML = '';
        
        if (cart.length === 0) {
            cartItems.innerHTML = '<p>No items in cart</p>';
            cartTotal.textContent = '₦0.00';
            return;
        }
        
        let total = 0;
        
        cart.forEach(item => {
            total += item.total;
            
            const cartItem = document.createElement('div');
            cartItem.className = 'cart-item';
            cartItem.innerHTML = `
                <div class="cart-item-info">
                    <strong>${item.name}</strong>
                    <br>
                    <small>${App.formatCurrency(item.price)} × ${item.quantity}</small>
                </div>
                <div class="cart-item-actions">
                    <span>${App.formatCurrency(item.total)}</span>
                    <button onclick="decreaseQuantity('${item.id}')">-</button>
                    <button onclick="increaseQuantity('${item.id}')">+</button>
                    <button onclick="removeFromCart('${item.id}')" style="color: #e74c3c;">×</button>
                </div>
            `;
            
            cartItems.appendChild(cartItem);
        });
        
        cartTotal.textContent = App.formatCurrency(total);
        
        // Update hidden inputs
        cartItemsInput.value = JSON.stringify(cart);
        totalAmountInput.value = total;
    }
    
    function searchUsers(searchTerm) {
        // Simulate AJAX search - in real implementation, use fetch API
        fetch(`../api/search_users.php?q=${encodeURIComponent(searchTerm)}`)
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
                    result.textContent = `${user.name} - ${user.email}`;
                    result.addEventListener('click', function() {
                        userId.value = user.id;
                        userSearch.value = user.name;
                        userResults.innerHTML = '';
                        App.showNotification('User selected', 'success');
                    });
                    
                    userResults.appendChild(result);
                });
            })
            .catch(error => {
                console.error('Error searching users:', error);
                userResults.innerHTML = '<div class="user-result">Error searching users</div>';
            });
    }
    
    // Expose functions to global scope for onclick attributes
    window.increaseQuantity = function(productId) {
        const item = cart.find(item => item.id === productId);
        if (item) {
            // Check stock - in real implementation, you'd verify with server
            item.quantity++;
            item.total = item.quantity * item.price;
            updateCart();
        }
    };
    
    window.decreaseQuantity = function(productId) {
        const item = cart.find(item => item.id === productId);
        if (item && item.quantity > 1) {
            item.quantity--;
            item.total = item.quantity * item.price;
            updateCart();
        }
    };
    
    window.removeFromCart = function(productId) {
        cart = cart.filter(item => item.id !== productId);
        updateCart();
        App.showNotification('Product removed from cart', 'warning');
    };
    
    // Initialize empty cart
    updateCart();
}