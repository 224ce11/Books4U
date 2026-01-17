<?php
require_once 'config.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    echo '<div style="padding: 20px; text-align: center;">Invalid book ID.</div>';
    exit;
}

$conn = getConnection();
$stmt = $conn->prepare("SELECT * FROM books WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo '<div style="padding: 20px; text-align: center;">Book not found.</div>';
    exit;
}

$book = $result->fetch_assoc();

// Mock rating data
$rating = rand(35, 50) / 10;
$review_count = rand(10, 200);
?>

<div class="quick-view-wrapper" style="display: flex; gap: 30px; padding: 10px;">
    <!-- Left Column: Image -->
    <div class="qv-image" style="flex: 0 0 40%; display: flex; align-items: center; justify-content: center; background: #f9fafb; border-radius: 8px; padding: 20px;">
        <img src="<?php echo htmlspecialchars($book['image_url']); ?>" 
             alt="<?php echo htmlspecialchars($book['title']); ?>" 
             style="max-width: 100%; max-height: 350px; object-fit: contain; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
    </div>

    <!-- Right Column: Details -->
    <div class="qv-details" style="flex: 1;">
        <h2 style="margin-top: 0; margin-bottom: 10px; font-size: 1.8rem; color: #111;"><?php echo htmlspecialchars($book['title']); ?></h2>
        
        <p style="color: #666; margin-bottom: 15px;">by <strong><?php echo htmlspecialchars($book['author']); ?></strong></p>
        
        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 20px;">
            <div style="color: #ffa41c;">
                <?php
                for($i=1; $i<=5; $i++) {
                    if ($i <= $rating) echo '<i class="fas fa-star"></i>';
                    elseif ($i - 0.5 <= $rating) echo '<i class="fas fa-star-half-alt"></i>';
                    else echo '<i class="far fa-star"></i>';
                }
                ?>
            </div>
            <span style="color: #007185;"><?php echo $review_count; ?> reviews</span>
        </div>

        <div style="font-size: 0.95rem; line-height: 1.6; color: #333; margin-bottom: 25px; max-height: 150px; overflow-y: auto;">
            <?php echo nl2br(htmlspecialchars($book['description'])); ?>
        </div>

        <div style="margin-bottom: 25px;">
            <span style="font-size: 1.8rem; color: #B12704; font-weight: bold;">₹<?php echo htmlspecialchars($book['price']); ?></span>
            <span style="display: block; color: #007600; font-size: 0.9rem; font-weight: 500; margin-top: 5px;">
                <i class="fas fa-check"></i> In Stock
            </span>
        </div>

        <div style="display: flex; gap: 10px; margin-top: 20px;">
            <button class="add-to-cart-btn" data-book-id="<?php echo $book['id']; ?>" 
                    style="flex: 1; padding: 12px; background: #FFD814; border: none; border-radius: 25px; cursor: pointer; font-weight: 600; color: #111; display: flex; align-items: center; justify-content: center; gap: 8px;">
                <i class="fas fa-cart-plus"></i> Add to Cart
            </button>
            <button class="buy-now-btn" data-book-id="<?php echo $book['id']; ?>" 
                    style="flex: 1; padding: 12px; background: #ea580c; border: none; border-radius: 25px; cursor: pointer; font-weight: 600; color: white; display: flex; align-items: center; justify-content: center; gap: 8px;">
                <i class="fas fa-bolt"></i> Buy Now
            </button>
        </div>
    </div>
</div>

<?php
$stmt->close();
$conn->close();
?>
