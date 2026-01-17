<?php
session_start();
require_once 'config.php';

$loggedin = isset($_SESSION['loggedin']) ? $_SESSION['loggedin'] : false;
$username = isset($_SESSION['username']) ? $_SESSION['username'] : '';
$firstname = isset($_SESSION['firstname']) ? $_SESSION['firstname'] : '';

$cart_count = 0;
if (isset($_SESSION['cart'])) {
    $cart_count = array_sum($_SESSION['cart']);
}

// Connect to DB
$conn = getConnection();

// Hardcoded Categories (Genres) as requested
$categories = [
    'Fiction', 'Non-Fiction', 'Sci-Fi', 'Mystery', 'Thriller', 
    'Romance', 'Fantasy', 'Biography', 'History', 'Self-Help', 
    'Business', 'Technology', 'Horror', 'Comics'
];

$selected_category = isset($_GET['category']) ? $_GET['category'] : '';

function getCategoryIcon($cat) {
    $icons = [
        'Fiction' => 'fa-book-open',
        'Non-Fiction' => 'fa-graduation-cap',
        'Sci-Fi' => 'fa-rocket',
        'Mystery' => 'fa-search',
        'Thriller' => 'fa-film', // or user-secret
        'Romance' => 'fa-heart',
        'Fantasy' => 'fa-dragon',
        'Biography' => 'fa-user-pen',
        'History' => 'fa-landmark',
        'Self-Help' => 'fa-hands-helping',
        'Business' => 'fa-briefcase',
        'Technology' => 'fa-laptop-code',
        'Horror' => 'fa-ghost',
        'Comics' => 'fa-mask'
    ];
    return $icons[$cat] ?? 'fa-book';
}

if ($selected_category) {
    // strict filtering since we have controlled genres now
    $sql = "SELECT * FROM books WHERE category = ? ORDER BY title";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $selected_category);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = null; // No default books
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Genres | Books4U</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="featured.css">
    <link rel="stylesheet" href="category.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="featured.js" defer></script>
</head>
<body>
    <header>
        <div class="logo">Books4U</div>
        <nav>
            <ul>
                <li><a href="bookstore.php">Home</a></li>
                <li><a href="featured.php">Featured</a></li>
                <li><a href="category.php" class="active">Category</a></li>
                
                <?php if ($loggedin): ?>
                    <li class="user-menu">
                        <span class="user-greeting">Hi, <?php echo htmlspecialchars($firstname); ?>!</span>
                        <a href="dashboard.php" class="dashboard-btn">Dashboard</a>
                        <a href="logout.php" class="login-btn">Logout</a>
                    </li>
                <?php else: ?>
                    <li><a href="login.php" class="login-btn logged-out">Log in</a></li>
                <?php endif; ?>
                
                <li class="cart-icon">
                    <a href="cart.php" class="cart-link">
                        <i class="fas fa-shopping-cart"></i>
                        <span class="cart-count" style="display: <?php echo ($cart_count > 0) ? 'flex' : 'none'; ?>;"><?php echo $cart_count; ?></span>
                    </a>
                </li>
            </ul>
        </nav>
    </header>

    <main>
        <div class="category-hero">
            <div class="hero-content">
                <h1>Explore Genres</h1>
                <p>Click a genre above to find your next adventure</p>
            </div>
            
            <?php 
                // Generate floating bubbles for predefined categories
                foreach ($categories as $index => $cat):
                    // Distributed random positions to avoid clustering center
                    // We split screen into sectors or just constrain range
                    $top = rand(10, 80); 
                    $left = rand(5, 85);
                    
                    // Slower duration for less lag/jank
                    $duration = rand(25, 45); 
                    $delay = rand(0, 5) * -1;
            ?>
            <a href="?category=<?php echo urlencode($cat); ?>" 
               class="floating-category <?php echo $selected_category === $cat ? 'active' : ''; ?>"
               style="
                   top: <?php echo $top; ?>%; 
                   left: <?php echo $left; ?>%; 
                   animation: roam <?php echo $duration; ?>s infinite ease-in-out <?php echo $delay; ?>s;
               ">
                <i class="fas <?php echo getCategoryIcon($cat); ?>"></i>
                <?php echo htmlspecialchars($cat); ?>
            </a>
            <?php endforeach; ?>
        </div>

        <div class="container">
            <?php if ($selected_category && $result): ?>
                <div class="category-results-header">
                    <div class="results-title">
                        <h2><?php echo htmlspecialchars($selected_category); ?></h2>
                        <p class="results-count"><?php echo $result->num_rows; ?> results found</p>
                    </div>
                    
                    <a href="category.php" class="clear-filter-btn" style="color: #6366f1; text-decoration: none; font-weight: 500;">
                        Clear Filter <i class="fas fa-times"></i>
                    </a>
                </div>

                <?php if ($result->num_rows > 0): ?>
                    <div class="products-grid">
                        <?php while($book = $result->fetch_assoc()): 
                            // Reuse visual logic
                            $rating = isset($book['rating']) ? $book['rating'] : rand(35, 50) / 10;
                            $full_stars = floor($rating);
                            $has_half_star = ($rating - $full_stars) >= 0.5;
                            $empty_stars = 5 - $full_stars - ($has_half_star ? 1 : 0);
                            $discount = rand(0, 1) ? rand(10, 40) : 0;
                            $original_price = $discount > 0 ? $book['price'] / (1 - $discount/100) : 0;
                        ?>
                            <div class="product-card">
                                <?php if ($discount > 0): ?>
                                    <div class="discount-badge">-<?php echo $discount; ?>%</div>
                                <?php endif; ?>
                                
                                <div class="product-image">
                                    <img src="<?php echo htmlspecialchars($book['image_url']); ?>" 
                                         alt="<?php echo htmlspecialchars($book['title']); ?>"
                                         loading="lazy"
                                         onerror="this.src='https://via.placeholder.com/200x250/cccccc/666666?text=No+Image'">
                                    <div class="quick-view">Quick View</div>
                                </div>
                                
                                <div class="product-info">
                                    <h3 class="product-title" title="<?php echo htmlspecialchars($book['title']); ?>">
                                        <?php echo htmlspecialchars(mb_strlen($book['title']) > 50 ? mb_substr($book['title'], 0, 50) . '...' : $book['title']); ?>
                                    </h3>
                                    <div class="product-rating">
                                        <div class="stars">
                                            <i class="fas fa-star" style="color: #f59e0b;"></i>
                                            <span class="rating-number"><?php echo number_format($rating, 1); ?></span>
                                        </div>
                                    </div>
                                    <div class="product-price">
                                        <?php if ($discount > 0): ?>
                                            <span class="original-price">₹<?php echo number_format($original_price, 2); ?></span>
                                        <?php endif; ?>
                                        <span class="current-price">₹<?php echo htmlspecialchars($book['price']); ?></span>
                                        <?php if ($discount > 0): ?>
                                            <span class="save-amount">Save ₹<?php echo number_format($original_price - $book['price'], 2); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="card-buttons" style="display: flex; gap: 0.5rem; margin-top: 1rem;">
                                        <button class="add-to-cart-btn" data-book-id="<?php echo $book['id']; ?>" style="flex: 1;">
                                            <i class="fas fa-cart-plus"></i> Add
                                        </button>
                                        <button class="buy-now-btn" data-book-id="<?php echo $book['id']; ?>" style="flex: 1; background: #ea580c; color: white; border: none; padding: 0.5rem; border-radius: 8px; cursor: pointer; font-weight: 500; font-size: 0.9rem; transition: all 0.2s;">
                                            <i class="fas fa-bolt"></i> Buy
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div style="text-align: center; padding: 4rem;">
                        <i class="fas fa-search fa-3x" style="color: #d1d5db; margin-bottom: 1rem;"></i>
                        <h3>No books found for "<?php echo htmlspecialchars($selected_category); ?>"</h3>
                        <p style="color: #6b7280; margin-top: 0.5rem;">Try selecting a different genre.</p>
                        <a href="category.php" class="btn-primary" style="margin-top: 1rem; display: inline-block;">Show All Categories</a>
                    </div>
                <?php endif; ?>
            
            <?php else: ?>
                <!-- Empty State / Placeholder -->
                <div style="text-align: center; padding: 4rem 1rem; opacity: 0.7;">
                    <i class="fas fa-hand-pointer fa-3x bounce" style="color: #6366f1; margin-bottom: 1.5rem;"></i>
                    <h2 style="color: #1f2937; margin-bottom: 0.5rem;">Select a Genre</h2>
                    <p style="color: #6b7280; max-width: 400px; margin: 0 auto;">
                        Click on any floating bubble above to reveal books from your favorite genre.
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </main>
    
    <div id="quickViewModal" class="modal">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <div id="quickViewContent"></div>
        </div>
    </div>
</body>
</html>
<?php $conn->close(); ?>
