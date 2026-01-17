<?php
session_start();
require_once 'config.php';

$loggedin = isset($_SESSION['loggedin']) ? $_SESSION['loggedin'] : false;
$username = isset($_SESSION['username']) ? $_SESSION['username'] : '';
$firstname = isset($_SESSION['firstname']) ? $_SESSION['firstname'] : '';

// Initialize cart count
$cart_count = 0;
if (isset($_SESSION['cart'])) {
    $cart_count = array_sum($_SESSION['cart']);
}

// Get book ID from URL
$book_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($book_id <= 0) {
    header('Location: featured.php');
    exit;
}

$conn = getConnection();

// Fetch book details
$sql = "SELECT * FROM books WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $book_id);
$stmt->execute();
$result = $stmt->get_result();
$book = $result->fetch_assoc();

if (!$book) {
    header('Location: featured.php');
    exit;
}

// Fetch related books (same category)
$category = $book['category'];
$related_sql = "SELECT * FROM books WHERE category = ? AND id != ? LIMIT 4";
$related_stmt = $conn->prepare($related_sql);
$related_stmt->bind_param("si", $category, $book_id);
$related_stmt->execute();
$related_result = $related_stmt->get_result();

// Calculate rating
$rating = isset($book['rating']) ? $book['rating'] : rand(35, 50) / 10;
$full_stars = floor($rating);
$has_half_star = ($rating - $full_stars) >= 0.5;
$empty_stars = 5 - $full_stars - ($has_half_star ? 1 : 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($book['title']); ?> | Books4U</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="featured.css">
    <link rel="stylesheet" href="book_detail.css">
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
                <li><a href="category.php">Category</a></li>
                
                <?php if ($loggedin): ?>
                    <li class="user-menu">
                        <span class="user-greeting">Hi, <?php echo htmlspecialchars($firstname); ?>!</span>
                        <a href="dashboard.php" class="dashboard-btn"><i class="fas fa-user-circle"></i> Dashboard</a>
                        <a href="logout.php" class="login-btn">Logout</a>
                    </li>
                <?php else: ?>
                    <li><a href="login.php" class="login-btn logged-out"><i class="fas fa-sign-in-alt"></i> Log in</a></li>
                <?php endif; ?>
                
                <!-- Cart Icon -->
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
    <div class="breadcrumb">
        <div class="container">
            <a href="bookstore.php">Home</a> <i class="fas fa-chevron-right"></i>
            <a href="featured.php">Featured</a> <i class="fas fa-chevron-right"></i>
            <span><?php echo htmlspecialchars($book['title']); ?></span>
        </div>
    </div>

    <main class="container">
        <!-- Product Details -->
        <div class="product-detail">
            <div class="product-gallery">
                <div class="main-image">
                    <img src="<?php echo htmlspecialchars($book['image_url']); ?>" 
                         alt="<?php echo htmlspecialchars($book['title']); ?>"
                         onerror="this.src='https://via.placeholder.com/400x500/cccccc/666666?text=No+Image'">
                </div>
            </div>
            
            <div class="product-info">
                <h1 class="product-title"><?php echo htmlspecialchars($book['title']); ?></h1>
                <p class="product-author">by <?php echo htmlspecialchars($book['author']); ?></p>
                
                <div class="product-rating">
                    <div class="stars">
                        <?php for($i = 0; $i < $full_stars; $i++): ?>
                            <i class="fas fa-star"></i>
                        <?php endfor; ?>
                        <?php if ($has_half_star): ?>
                            <i class="fas fa-star-half-alt"></i>
                        <?php endif; ?>
                        <?php for($i = 0; $i < $empty_stars; $i++): ?>
                            <i class="far fa-star"></i>
                        <?php endfor; ?>
                        <span class="rating-number"><?php echo number_format($rating, 1); ?></span>
                    </div>
                    <span class="review-count">(<?php echo rand(50, 500); ?> customer reviews)</span>
                </div>
                
                <div class="product-price-section">
                    <div class="price">
                        <span class="current-price">₹<?php echo htmlspecialchars($book['price']); ?></span>
                        <span class="tax">Inclusive of all taxes</span>
                    </div>
                    
                    <div class="delivery-info">
                        <i class="fas fa-shipping-fast"></i>
                        <div>
                            <strong>FREE delivery</strong>
                            <p>Delivery by Tomorrow, Order within 5 hrs 30 mins</p>
                        </div>
                    </div>
                    
                    <div class="stock-info">
                        <i class="fas fa-check-circle" style="color: #10b981;"></i>
                        <span>In stock</span>
                        <p>Ready to ship</p>
                    </div>
                </div>
                
                <div class="product-actions" style="border-top: 1px solid #e5e7eb; padding-top: 20px; margin-top: 20px;">
                    <div class="quantity-selector" style="margin-bottom: 20px;">
                        <label for="quantity" style="display: block; margin-bottom: 8px; font-weight: 600;">Quantity:</label>
                        <div class="quantity-controls" style="display: flex; gap: 10px;">
                            <button class="qty-btn minus"><i class="fas fa-minus"></i></button>
                            <input type="number" id="quantity" value="1" min="1" max="10" style="width: 60px; text-align: center; border: 1px solid #ccc; border-radius: 4px;">
                            <button class="qty-btn plus"><i class="fas fa-plus"></i></button>
                        </div>
                    </div>
                    
                    <div class="action-buttons" style="display: flex; gap: 15px; flex-wrap: wrap;">
                        <button class="add-to-cart-btn" data-book-id="<?php echo $book['id']; ?>" style="flex: 1; min-width: 200px; padding: 15px; background: #1e293b; color: white; border: none; border-radius: 8px; cursor: pointer; font-size: 1.1rem; font-weight: 600; display: flex; align-items: center; justify-content: center; gap: 10px;">
                            <i class="fas fa-cart-plus"></i> Add to Cart
                        </button>
                        <button class="buy-now-btn" data-book-id="<?php echo $book['id']; ?>" style="flex: 1; min-width: 200px; padding: 15px; background: #ea580c; color: white; border: none; border-radius: 8px; cursor: pointer; font-size: 1.1rem; font-weight: 600; display: flex; align-items: center; justify-content: center; gap: 10px;">
                            <i class="fas fa-bolt"></i> Buy Now
                        </button>
                    </div>
                    
                    <div class="secondary-actions" style="margin-top: 15px; display: flex; gap: 15px;">
                        <button class="wishlist-btn" title="Add to Wishlist" style="padding: 10px; background: transparent; border: 1px solid #ccc; border-radius: 4px; cursor: pointer;">
                            <i class="far fa-heart"></i> Add to Wishlist
                        </button>
                    </div>
                </div>
                
                <div class="product-meta">
                    <div class="meta-item">
                        <strong>Category:</strong>
                        <span><?php echo htmlspecialchars($book['category']); ?></span>
                    </div>
                    <div class="meta-item">
                        <strong>Language:</strong>
                        <span>English</span>
                    </div>
                    <div class="meta-item">
                        <strong>Publisher:</strong>
                        <span>Books4U Publications</span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Product Description -->
        <div class="product-description">
            <h2>Product Description</h2>
            <div class="description-content">
                <?php if (isset($book['description']) && !empty($book['description'])): ?>
                    <p><?php echo nl2br(htmlspecialchars($book['description'])); ?></p>
                <?php else: ?>
                    <p>No detailed description available for this book.</p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Customer Reviews -->
        <div class="product-reviews">
            <h2>Customer Reviews</h2>
            <div class="review-summary">
                <div class="average-rating">
                    <span class="rating-value"><?php echo number_format($rating, 1); ?></span>
                    <div class="stars">
                        <?php for($i = 0; $i < $full_stars; $i++): ?>
                            <i class="fas fa-star"></i>
                        <?php endfor; ?>
                        <?php if ($has_half_star): ?>
                            <i class="fas fa-star-half-alt"></i>
                        <?php endif; ?>
                        <?php for($i = 0; $i < $empty_stars; $i++): ?>
                            <i class="far fa-star"></i>
                        <?php endfor; ?>
                    </div>
                    <span class="total-reviews">Based on <?php echo rand(50, 500); ?> reviews</span>
                </div>
            </div>
            
            <div class="review-list">
                <!-- Fake Review 1 -->
                <div class="review-item">
                    <div class="review-header">
                        <div class="reviewer-info">
                            <div class="reviewer-avatar">JD</div>
                            <div>
                                <span class="reviewer-name">John Doe</span>
                                <span class="review-date">Verified Purchase</span>
                            </div>
                        </div>
                        <div class="review-rating">
                            <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                        </div>
                    </div>
                    <p class="review-text">Excellent book! The content is very well structured and easy to understand. Highly recommended for students.</p>
                </div>
                
                <!-- Fake Review 2 -->
                <div class="review-item">
                    <div class="review-header">
                        <div class="reviewer-info">
                            <div class="reviewer-avatar" style="background: #e11d48;">AS</div>
                            <div>
                                <span class="reviewer-name">Alice Smith</span>
                                <span class="review-date">Verified Purchase</span>
                            </div>
                        </div>
                        <div class="review-rating">
                            <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="far fa-star"></i>
                        </div>
                    </div>
                    <p class="review-text">Great read, but some chapters felt a bit rushed. Overall, a good addition to my library.</p>
                </div>

                <!-- Fake Review 3 -->
                <div class="review-item">
                    <div class="review-header">
                        <div class="reviewer-info">
                            <div class="reviewer-avatar" style="background: #059669;">RK</div>
                            <div>
                                <span class="reviewer-name">Rahul Kumar</span>
                                <span class="review-date">Verified Purchase</span>
                            </div>
                        </div>
                        <div class="review-rating">
                            <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                        </div>
                    </div>
                    <p class="review-text">Must buy! Helps a lot with exam preparation. Fast delivery by Books4U as always.</p>
                </div>
            </div>
        </div>
        
        <!-- Related Products -->
        <?php if ($related_result->num_rows > 0): ?>
        <div class="related-products">
            <h2>Related Books</h2>
            <div class="products-grid"> <!-- Changed to products-grid to match featured.php styles -->
                <?php while($related = $related_result->fetch_assoc()): 
                    $related_rating = isset($related['rating']) ? $related['rating'] : rand(35, 50) / 10;
                    $related_discount = isset($related['discount']) ? $related['discount'] : 0;
                    $related_original_price = isset($related['original_price']) ? $related['original_price'] : ($related['price'] * 1.2);
                ?>
                    <div class="product-card" onclick="window.location.href='book_detail.php?id=<?php echo $related['id']; ?>'">
                        <?php if ($related_discount > 0): ?>
                            <div class="discount-badge">-<?php echo $related_discount; ?>%</div>
                        <?php endif; ?>
                        
                        <div class="product-image">
                            <img src="<?php echo htmlspecialchars($related['image_url']); ?>" 
                                 alt="<?php echo htmlspecialchars($related['title']); ?>"
                                 loading="lazy"
                                 onerror="this.src='https://via.placeholder.com/200x250/cccccc/666666?text=No+Image'">
                            <div class="quick-view">Quick View</div>
                        </div>
                        
                        <div class="product-info">
                            <h3 class="product-title" title="<?php echo htmlspecialchars($related['title']); ?>">
                                <?php echo htmlspecialchars(mb_strlen($related['title']) > 50 ? mb_substr($related['title'], 0, 50) . '...' : $related['title']); ?>
                            </h3>
                            <p class="product-author">by <?php echo htmlspecialchars($related['author']); ?></p>
                            
                            <div class="product-rating">
                                <div class="stars">
                                    <?php
                                    $r_full = floor($related_rating);
                                    $r_half = ($related_rating - $r_full) >= 0.5;
                                    $r_empty = 5 - $r_full - ($r_half ? 1 : 0);
                                    
                                    for($i=0; $i<$r_full; $i++) echo '<i class="fas fa-star"></i>';
                                    if($r_half) echo '<i class="fas fa-star-half-alt"></i>';
                                    for($i=0; $i<$r_empty; $i++) echo '<i class="far fa-star"></i>';
                                    ?>
                                </div>
                                <span class="review-count">(<?php echo rand(50, 500); ?>)</span>
                            </div>
                            
                            <div class="product-price">
                                <?php if ($related_discount > 0): ?>
                                    <span class="original-price">₹<?php echo number_format($related_original_price, 2); ?></span>
                                <?php endif; ?>
                                <span class="current-price">₹<?php echo htmlspecialchars($related['price']); ?></span>
                                <?php if ($related_discount > 0): ?>
                                    <span class="save-amount">Save ₹<?php echo number_format($related_original_price - $related['price'], 2); ?></span>
                                <?php endif; ?>
                            </div>
                            
                            <button class="add-to-cart-btn" data-book-id="<?php echo $related['id']; ?>" onclick="event.stopPropagation();">
                                <i class="fas fa-cart-plus"></i> Add to Cart
                            </button>
                            
                            <div class="product-actions" onclick="event.stopPropagation();">
                                <button class="wishlist-btn" title="Add to Wishlist">
                                    <i class="far fa-heart"></i>
                                </button>
                                <button class="compare-btn" title="Add to Compare">
                                    <i class="fas fa-balance-scale"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
        <?php endif; ?>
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
        // Quantity controls
        document.querySelector('.qty-btn.minus').addEventListener('click', function() {
            const input = document.getElementById('quantity');
            if (input.value > 1) input.value = parseInt(input.value) - 1;
        });
        
        document.querySelector('.qty-btn.plus').addEventListener('click', function() {
            const input = document.getElementById('quantity');
            if (input.value < 10) input.value = parseInt(input.value) + 1;
        });
        
        // Add to cart
        document.querySelectorAll('.add-to-cart-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const bookId = this.dataset.bookId;
                const quantityInput = document.getElementById('quantity');
                const quantity = quantityInput ? quantityInput.value : 1;
                
                // Show loading
                const originalText = this.innerHTML;
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                
                fetch('add_to_cart.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        book_id: bookId,
                        quantity: parseInt(quantity)
                    })
                })
                .then(response => response.json())
                .then(data => {
                    this.innerHTML = originalText;
                    if(data.success) {
                        const cartCount = document.querySelector('.cart-count');
                        if (cartCount) {
                            cartCount.textContent = data.cart_count;
                            cartCount.style.display = 'flex';
                        }
                        alert('Book added to cart successfully!');
                    }
                })
                .catch(err => {
                    console.error(err);
                    this.innerHTML = originalText;
                });
            });
        });
        
        // Buy now
        document.querySelectorAll('.buy-now-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const bookId = this.dataset.bookId;
                const quantityInput = document.getElementById('quantity');
                const quantity = quantityInput ? quantityInput.value : 1;
                
                // Show loading
                const originalText = this.innerHTML;
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                
                fetch('add_to_cart.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        book_id: bookId,
                        quantity: parseInt(quantity)
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        window.location.href = 'checkout.php';
                    }
                })
                .catch(err => {
                   console.error(err);
                   this.innerHTML = originalText; 
                });
            });
        });
        
        // Wishlist
        document.querySelector('.wishlist-btn').addEventListener('click', function() {
            const bookId = document.querySelector('.add-to-cart-btn').dataset.bookId;
            // Add wishlist functionality here
            alert('Added to wishlist!');
        });
    </script>
</body>
</html>
<?php
$stmt->close();
if (isset($related_stmt)) $related_stmt->close();
$conn->close();
?>