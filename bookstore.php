<?php
session_start();
$loggedin = isset($_SESSION['loggedin']) ? $_SESSION['loggedin'] : false;
$username = isset($_SESSION['username']) ? $_SESSION['username'] : '';
$firstname = isset($_SESSION['firstname']) ? $_SESSION['firstname'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Books4U | Online Bookstore</title>
  <link rel="stylesheet" href="styles.css" />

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
        <li><a href="#notes">Notes</a></li>
        <li><a href="#reviews">Reviews</a></li>
        
        <?php if ($loggedin): ?>
          <li class="user-menu">
            <span class="user-greeting">Hi, <?php echo htmlspecialchars($firstname); ?>!</span>
            <a href="dashboard.php" class="dashboard-btn">Dashboard</a>
            <a href="logout.php" class="login-btn">Logout</a>
          </li>
        <?php else: ?>
          <li><a href="login.php" class="login-btn logged-out">Log in</a></li>
        <?php endif; ?>
      </ul>
    </nav>
  </header>

  <!-- Main content -->
  <main>
    <section class="hero-text">
      <?php if ($loggedin): ?>
        <span class="hero-badge">Welcome Back</span>
        <div class="hero-highlight">Hello, <?php echo htmlspecialchars($firstname); ?>!</div>
        <h1>Continue your reading journey.</h1>
        <p>
          Your personalized recommendations are ready. Pick up where you left off or discover something new.
        </p>
      <?php else: ?>
        <span class="hero-badge">New</span>
        <div class="hero-highlight">Welcome to Books4U</div>
        <h1>Your next favorite book is here.</h1>
        <p>
          Discover curated collections, featured reads, study notes, and honest reviews.
          Books4U brings the best titles to your digital shelf.
        </p>
      <?php endif; ?>
      
      <div class="hero-actions">
        <?php if ($loggedin): ?>
          <a href="dashboard.php" class="btn-primary">Go to Dashboard</a>
          <a href="featured.php" class="btn-outline">Browse Books</a>
        <?php else: ?>
          <a href="featured.php" class="btn-primary">Browse Featured</a>
          <a href="signup.php" class="btn-outline">Create Account</a>
        <?php endif; ?>
      </div>
      
      <p class="hero-stat extra-margin">
        10,000+ titles • Handpicked collections • Trusted reader reviews
      </p>
    </section>

    <section class="book-strip" id="category">
      <div class="book-strip-inner">
        <a href="category.php?category=Fiction" class="book-type">
          <img src="fiction.jpg" alt="Fiction" />
          <span>Fiction</span>
        </a>
        <a href="category.php?category=Non-Fiction" class="book-type">
          <img src="non_fic.jpg" alt="Non-Fiction" />
          <span>Non‑Fiction</span>
        </a>
        <a href="category.php?category=Comics" class="book-type">
          <img src="comic.jpeg" alt="Comics" />
          <span>Comics</span>
        </a>
        <a href="category.php?category=Sci-Fi" class="book-type">
          <img src="fiction.jpg" alt="Sci-Fi" />
          <span>Sci-Fi</span>
        </a>
        <a href="category.php?category=Mystery" class="book-type">
          <img src="fiction.jpg" alt="Mystery" />
          <span>Mystery</span>
        </a>
        <a href="category.php?category=Thriller" class="book-type">
          <img src="fiction.jpg" alt="Thriller" />
          <span>Thriller</span>
        </a>
        <a href="category.php?category=Romance" class="book-type">
          <img src="fiction.jpg" alt="Romance" />
          <span>Romance</span>
        </a>
        <a href="category.php?category=Fantasy" class="book-type">
          <img src="fiction.jpg" alt="Fantasy" />
          <span>Fantasy</span>
        </a>
        <a href="category.php?category=Biography" class="book-type">
          <img src="non_fic.jpg" alt="Biography" />
          <span>Biography</span>
        </a>
        <a href="category.php?category=History" class="book-type">
          <img src="non_fic.jpg" alt="History" />
          <span>History</span>
        </a>
        <a href="category.php?category=Business" class="book-type">
          <img src="non_fic.jpg" alt="Business" />
          <span>Business</span>
        </a>
        <a href="category.php?category=Technology" class="book-type">
          <img src="non_fic.jpg" alt="Technology" />
          <span>Technology</span>
        </a>
      </div>
    </section>

    <!-- Featured Books Section (Populated from Database) -->

  </main>

  <!-- Footer -->
  <footer>
    <div>© 2025 Books4U. All rights reserved.</div>
  </footer>
</body>
</html>