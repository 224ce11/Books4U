<?php
session_start();
// Include database configuration
require_once 'config.php';

$loggedin = isset($_SESSION['loggedin']) ? $_SESSION['loggedin'] : false;
$username = isset($_SESSION['username']) ? $_SESSION['username'] : '';
$firstname = isset($_SESSION['firstname']) ? $_SESSION['firstname'] : '';

// Initialize cart count
$cart_count = 0;
if (isset($_SESSION['cart'])) {
    $cart_count = array_sum($_SESSION['cart']);
}

$conn = getConnection();

// Add pagination
$items_per_page = 20;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $items_per_page;

// Fetch total count for pagination
$count_sql = "SELECT COUNT(*) as total FROM books";
$count_result = $conn->query($count_sql);
$total_books = $count_result ? $count_result->fetch_assoc()['total'] : 0;
$total_pages = ceil($total_books / $items_per_page);
if ($total_pages < 1) $total_pages = 1;
if ($page > $total_pages) $page = $total_pages;

// Fetch books with pagination
$sql = "SELECT * FROM books ORDER BY created_at DESC LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $items_per_page, $offset);
$stmt->execute();
$result = $stmt->get_result();
$books_count = $result ? $result->num_rows : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Featured Books | Books4U</title>
  <link rel="stylesheet" href="styles.css" />
  <link rel="stylesheet" href="featured.css" />
  
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script src="featured.js" defer></script>


</head>
<body>
  <!-- Header -->
  <header>
    <div class="logo">Books4U</div>
    <nav>
      <ul>
        <li><a href="bookstore.php">Home</a></li>
        <li><a href="featured.php" class="active">Featured</a></li>
        <li><a href="category.php">Category</a></li>
        <li><a href="notes.php">Notes</a></li>
        <li><a href="reviews.php">Reviews</a></li>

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
                <span class="cart-count" style="display: <?php echo ($cart_count > 0) ? 'flex' : 'none'; ?>;"><?php echo $cart_count; ?></span>
            </a>
        </li>
      </ul>
    </nav>
  </header>

  <!-- Breadcrumb -->
  <div class="breadcrumb">
    <div class="container">
      <a href="bookstore.php">Home</a> <i class="fas fa-chevron-right"></i>
      <span>Featured Books</span>
    </div>
  </div>

  <!-- Main content -->
  <main class="container">
    <div class="page-header">
      <h1>Featured Collection</h1>
      <p class="subtitle">Explore our complete catalog of handpicked titles</p>
      
      <!-- Search Bar -->
      <div class="search-container" style="margin-bottom: 2rem;">
        <input type="text" id="searchBooks" placeholder="Search books by title, author...">
        <button id="searchBtn"><i class="fas fa-search"></i></button>
      </div>
      
      <!-- Sorting and Filtering Bar (Amazon-style) -->
      <div class="filter-bar">
        <div class="filter-left">
          <span class="results-count" data-total-books="<?php echo $total_books; ?>">Showing <?php echo $books_count; ?> of <?php echo $total_books; ?> results</span>
        </div>
        <div class="filter-right">
          <div class="sort-dropdown">
            <label for="sort">Sort by:</label>
            <select id="sort" name="sort" onchange="sortProducts(this.value)">
              <option value="newest">Newest Arrivals</option>
              <option value="price_low">Price: Low to High</option>
              <option value="price_high">Price: High to Low</option>
              <option value="popular">Most Popular</option>
              <option value="rating">Customer Rating</option>
            </select>
          </div>
          <button class="filter-btn"><i class="fas fa-filter"></i> Filter</button>
        </div>
      </div>
    </div>

    <!-- Products Grid Section -->
    <section class="products-section">
      <div class="products-grid">
        <?php if ($result && $result->num_rows > 0): ?>
          <?php while($book = $result->fetch_assoc()): 
            // Calculate rating stars
            $rating = isset($book['rating']) ? $book['rating'] : rand(35, 50) / 10;
            $full_stars = floor($rating);
            $has_half_star = ($rating - $full_stars) >= 0.5;
            $empty_stars = 5 - $full_stars - ($has_half_star ? 1 : 0);
            
            // Generate discount badge randomly (for demo)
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
                     onerror="this.src='https://via.placeholder.com/200x250/cccccc/666666?text=No+Image'">
                <div class="quick-view">Quick View</div>
              </div>
              
              <div class="product-info">
                <h3 class="product-title" title="<?php echo htmlspecialchars($book['title']); ?>">
                  <?php echo htmlspecialchars(mb_strlen($book['title']) > 50 ? mb_substr($book['title'], 0, 50) . '...' : $book['title']); ?>
                </h3>
                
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
                  <span class="review-count">(<?php echo rand(50, 500); ?>)</span>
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
                
                <div class="delivery-info">
                  <i class="fas fa-shipping-fast"></i>
                  <span>FREE delivery</span>
                </div>
                
                <button class="add-to-cart-btn" data-book-id="<?php echo $book['id']; ?>">
                  <i class="fas fa-cart-plus"></i> Add to Cart
                </button>
                
                <div class="product-actions">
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
        <?php else: ?>
          <div class="no-products">
            <i class="fas fa-book-open fa-3x"></i>
            <h3>No books found in our collection</h3>
            <p>Check back soon for new arrivals or try a different category.</p>
            <a href="seed_books.php" class="btn-primary">
              <i class="fas fa-database"></i> Populate Sample Books
            </a>
          </div>
        <?php endif; ?>
      </div>
    </section>
    
    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <div class="pagination">
      <?php if ($page > 1): ?>
        <a href="?page=<?php echo $page - 1; ?>" class="page-link prev">
          <i class="fas fa-chevron-left"></i> Previous
        </a>
      <?php endif; ?>
      
      <div class="page-numbers">
        <?php 
        $start_page = max(1, $page - 2);
        $end_page = min($total_pages, $page + 2);
        
        for ($i = $start_page; $i <= $end_page; $i++):
        ?>
          <a href="?page=<?php echo $i; ?>" class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
            <?php echo $i; ?>
          </a>
        <?php endfor; ?>
        
        <?php if ($end_page < $total_pages): ?>
          <span class="page-dots">...</span>
          <a href="?page=<?php echo $total_pages; ?>" class="page-link"><?php echo $total_pages; ?></a>
        <?php endif; ?>
      </div>
      
      <?php if ($page < $total_pages): ?>
        <a href="?page=<?php echo $page + 1; ?>" class="page-link next">
          Next <i class="fas fa-chevron-right"></i>
        </a>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </main>

  <!-- Footer -->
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

  <!-- Quick View Modal (hidden by default) -->
  <div id="quickViewModal" class="modal">
    <div class="modal-content">
      <span class="close-modal">&times;</span>
      <div id="quickViewContent"></div>
    </div>
  </div>

  <script>
    function sortProducts(value) {
      // In a real app, this would reload the page with sort parameter
      window.location.href = 'featured.php?sort=' + value + '&page=1';
    }
    
    // Add to cart functionality
    document.querySelectorAll('.add-to-cart-btn').forEach(button => {
      button.addEventListener('click', function() {
        const bookId = this.getAttribute('data-book-id');
        // AJAX call to add to cart
        fetch('add_to_cart.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
          },
          body: 'book_id=' + bookId
        })
        .then(response => response.json())
        .then(data => {
          if(data.success) {
            this.innerHTML = '<i class="fas fa-check"></i> Added';
            this.style.backgroundColor = '#10b981';
            setTimeout(() => {
              this.innerHTML = '<i class="fas fa-cart-plus"></i> Add to Cart';
              this.style.backgroundColor = '';
            }, 1500);
          }
        });
      });
    });
    
    // Quick view modal
    document.querySelectorAll('.quick-view').forEach(button => {
      button.addEventListener('click', function() {
        // In a real app, load book details via AJAX
        document.getElementById('quickViewModal').style.display = 'block';
      });
    });
    
    // Close modal
    document.querySelector('.close-modal').addEventListener('click', function() {
      document.getElementById('quickViewModal').style.display = 'none';
    });
  </script>
</body>
</html>
<?php
if (isset($conn)) {
    if (isset($stmt)) $stmt->close();
    $conn->close();
}
?>