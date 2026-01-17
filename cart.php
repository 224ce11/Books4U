<?php
session_start();
require_once 'config.php';

$loggedin = isset($_SESSION['loggedin']) ? $_SESSION['loggedin'] : false;

if (!$loggedin) {
    header("Location: login.php?redirect=cart");
    exit();
}

$username = isset($_SESSION['username']) ? $_SESSION['username'] : '';
$firstname = isset($_SESSION['firstname']) ? $_SESSION['firstname'] : '';

$cart_items = $_SESSION['cart'] ?? [];
$cart_count = array_sum($cart_items);
$cart_total = 0;

// Get cart items with details
$cart_details = [];
if (!empty($cart_items)) {
    $conn = getConnection();
    $book_ids = array_keys($cart_items);
    $placeholders = str_repeat('?,', count($book_ids) - 1) . '?';
    
    $sql = "SELECT * FROM books WHERE id IN ($placeholders)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param(str_repeat('i', count($book_ids)), ...$book_ids);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $row['quantity'] = $cart_items[$row['id']];
        $row['subtotal'] = $row['price'] * $row['quantity'];
        $cart_total += $row['subtotal'];
        $cart_details[] = $row;
    }
    
    $stmt->close();
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart | Books4U</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="cart.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Header -->
    <header>
        <div class="logo">Books4U</div>
        <nav>
            <ul>
                <li><a href="bookstore.php">Home</a></li>
                <li><a href="featured.php">Featured</a></li>
                <li><a href="#category">Category</a></li>
                
                <?php if ($loggedin): ?>
                    <li class="user-menu">
                        <span class="user-greeting">Hi, <?php echo htmlspecialchars($firstname); ?>!</span>
                        <a href="dashboard.php" class="dashboard-btn">
                            <i class="fas fa-user-circle"></i> Dashboard
                        </a>
                        <a href="logout.php" class="login-btn">Logout</a>
                    </li>
                <?php else: ?>
                    <li><a href="login.php" class="login-btn logged-out">
                        <i class="fas fa-sign-in-alt"></i> Log in
                    </a></li>
                <?php endif; ?>
                
                <!-- Cart Icon with Count -->
                <li class="cart-icon">
                    <a href="cart.php" class="cart-link">
                        <i class="fas fa-shopping-cart"></i>
                        <?php if ($cart_count > 0): ?>
                            <span class="cart-count"><?php echo $cart_count; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
            </ul>
        </nav>
    </header>

    <!-- Breadcrumb -->
    <div class="breadcrumb container">
        <a href="bookstore.php">Home</a> <i class="fas fa-chevron-right"></i>
        <span>Shopping Cart</span>
    </div>

    <main class="container">
        <div class="cart-header">
            <h1>Your Shopping Cart</h1>
            <?php if ($cart_count > 0): ?>
                <p class="subtitle">You have <?php echo $cart_count; ?> item(s) in your cart</p>
            <?php else: ?>
                <p class="subtitle">Your cart is empty</p>
            <?php endif; ?>
        </div>

        <div class="cart-container">
            <?php if (!empty($cart_details)): ?>
                <div class="cart-items">
                    <div class="cart-items-header">
                        <div class="header-product">Product</div>
                        <div class="header-price">Price</div>
                        <div class="header-quantity">Quantity</div>
                        <div class="header-subtotal">Subtotal</div>
                        <div class="header-actions">Actions</div>
                    </div>

                    <?php foreach ($cart_details as $item): ?>
                        <div class="cart-item" data-book-id="<?php echo $item['id']; ?>">
                            <div class="item-product">
                                <div class="product-image">
                                    <img src="<?php echo htmlspecialchars($item['image_url']); ?>" 
                                         alt="<?php echo htmlspecialchars($item['title']); ?>">
                                </div>
                                <div class="product-info">
                                    <h3 class="product-title"><?php echo htmlspecialchars($item['title']); ?></h3>
                                    <p class="product-author">by <?php echo htmlspecialchars($item['author']); ?></p>
                                </div>
                            </div>
                            
                            <div class="item-price">
                                <span class="price">₹<?php echo number_format($item['price'], 2); ?></span>
                            </div>
                            
                            <div class="item-quantity">
                                <div class="quantity-controls">
                                    <button class="quantity-btn minus" onclick="updateQuantity(<?php echo $item['id']; ?>, -1)">
                                        <i class="fas fa-minus"></i>
                                    </button>
                                    <input type="number" 
                                           class="quantity-input" 
                                           value="<?php echo $item['quantity']; ?>" 
                                           min="1" 
                                           max="10"
                                           onchange="updateQuantityInput(<?php echo $item['id']; ?>, this.value)">
                                    <button class="quantity-btn plus" onclick="updateQuantity(<?php echo $item['id']; ?>, 1)">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="item-subtotal">
                                <span class="subtotal">₹<?php echo number_format($item['subtotal'], 2); ?></span>
                            </div>
                            
                            <div class="item-actions">
                                <button class="remove-btn" onclick="removeFromCart(<?php echo $item['id']; ?>)">
                                    <i class="fas fa-trash"></i>
                                </button>
                                <button class="wishlist-btn" onclick="moveToWishlist(<?php echo $item['id']; ?>)">
                                    <i class="fas fa-heart"></i>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <div class="cart-actions">
                        <button class="continue-shopping" onclick="window.location.href='featured.php'">
                            <i class="fas fa-arrow-left"></i> Continue Shopping
                        </button>
                        <button class="clear-cart" onclick="clearCart()">
                            <i class="fas fa-trash-alt"></i> Clear Cart
                        </button>
                    </div>
                </div>

                <div class="cart-summary">
                    <div class="summary-header">
                        <h3>Order Summary</h3>
                    </div>
                    
                    <div class="summary-details">
                        <div class="summary-row">
                            <span>Subtotal</span>
                            <span>₹<?php echo number_format($cart_total, 2); ?></span>
                        </div>
                        <div class="summary-row">
                            <span>Shipping</span>
                            <span class="free">FREE</span>
                        </div>
                        <div class="summary-row">
                            <span>Tax</span>
                            <span>₹<?php echo number_format($cart_total * 0.08, 2); ?></span>
                        </div>
                        <div class="summary-divider"></div>
                        <div class="summary-row total">
                            <span>Total</span>
                            <span class="total-amount">₹<?php echo number_format($cart_total * 1.08, 2); ?></span>
                        </div>
                    </div>
                    
                    <div class="checkout-actions">
                        <?php if ($loggedin): ?>
                            <button class="checkout-btn" onclick="proceedToCheckout()">
                                <i class="fas fa-lock"></i> Proceed to Checkout
                            </button>
                        <?php else: ?>
                            <button class="checkout-btn" onclick="window.location.href='login.php?redirect=checkout'">
                                <i class="fas fa-sign-in-alt"></i> Login to Checkout
                            </button>
                        <?php endif; ?>
                        

                    </div>
                    
                    <div class="security-note">
                        <i class="fas fa-shield-alt"></i>
                        <span>Secure checkout • 30-day return policy</span>
                    </div>
                </div>
                
            <?php else: ?>
                <div class="empty-cart">
                    <div class="empty-icon">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <h2>Your cart is empty</h2>
                    <p>Looks like you haven't added any books to your cart yet.</p>
                    <button class="browse-books" onclick="window.location.href='featured.php'">
                        <i class="fas fa-book-open"></i> Browse Books
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <footer>
        <div class="footer-content container">
            <div class="footer-section">
                <h4>Books4U</h4>
                <p>Your one-stop destination for books, notes, and reviews.</p>
            </div>
            <div class="footer-section">
                <h4>Quick Links</h4>
                <a href="bookstore.php">Home</a>
                <a href="featured.php">Featured</a>
                <a href="category.php">Categories</a>
            </div>
            <div class="footer-section">
                <h4>Help</h4>
                <a href="#">Contact Us</a>
                <a href="#">Shipping Policy</a>
                <a href="#">Returns</a>
            </div>
            <div class="copyright">
                © 2025 Books4U. All rights reserved.
            </div>
        </div>
    </footer>

    <script>
        function updateQuantity(bookId, change) {
            const input = document.querySelector(`.cart-item[data-book-id="${bookId}"] .quantity-input`);
            let newQuantity = parseInt(input.value) + change;
            
            if (newQuantity < 1) newQuantity = 1;
            if (newQuantity > 10) newQuantity = 10;
            
            updateCart(bookId, newQuantity);
        }
        
        function updateQuantityInput(bookId, quantity) {
            if (quantity < 1) quantity = 1;
            if (quantity > 10) quantity = 10;
            
            updateCart(bookId, parseInt(quantity));
        }
        
        function updateCart(bookId, quantity) {
            fetch('add_to_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    book_id: bookId,
                    quantity: quantity,
                    action: 'update'
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Reload the page to reflect changes
                    location.reload();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to update cart. Please try again.');
            });
        }
        
        function removeFromCart(bookId) {
            if (confirm('Are you sure you want to remove this item from your cart?')) {
                fetch('add_to_cart.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        book_id: bookId,
                        action: 'remove'
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to remove item. Please try again.');
                });
            }
        }
        
        function clearCart() {
            if (confirm('Are you sure you want to clear your entire cart?')) {
                fetch('add_to_cart.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'clear'
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to clear cart. Please try again.');
                });
            }
        }
        
        function moveToWishlist(bookId) {
            // First add to wishlist
            fetch('add_to_wishlist.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ book_id: bookId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Then remove from cart
                    removeFromCart(bookId);
                    alert('Item moved to wishlist!');
                }
            });
        }
        
        function proceedToCheckout() {
            window.location.href = 'checkout.php';
        }
    </script>
</body>
</html>