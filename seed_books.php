<?php
/**
 * BOOK SEEDING SCRIPT
 * 
 * This script fetches books from the Google Books API and populates your 'books' table.
 * 
 * REQUIRED TABLE STRUCTURE:
 * The script assumes your 'books' table looks something like this:
 * 
 * CREATE TABLE books (
 *     id INT AUTO_INCREMENT PRIMARY KEY,
 *     title VARCHAR(255) NOT NULL,
 *     author VARCHAR(255),
 *     description TEXT,
 *     price DECIMAL(10, 2),
 *     image_url VARCHAR(500),
 *     category VARCHAR(50),
 *     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 * );
 * 
 * If your columns are named differently, please update the $stmt line below.
 */

// Include database configuration
require_once 'config.php';

// Google Books API is free for public data (limited queries per day)
// You can use it without an API key for low volume testing.

function seedBooks() {
    $conn = getConnection();
    
    // Categories to fetch
    $categories = ['Fiction', 'Science', 'History', 'Technology', 'Cooking'];
    $total_added = 0;

    echo "<div style='font-family: sans-serif; padding: 20px;'>";
    echo "<h1>Starting Book Import...</h1>";

    foreach ($categories as $cat) {
        $search = urlencode("subject:$cat");
        $url = "https://www.googleapis.com/books/v1/volumes?q=$search&maxResults=8&langRestrict=en";
        
        echo "<p>Fetching <strong>$cat</strong> books...</p>";
        
        // Fetch data
        $json = @file_get_contents($url);
        
        if ($json === FALSE) {
            echo "<p style='color: red;'>Failed to connect to Google API for $cat.</p>";
            continue;
        }

        $data = json_decode($json, true);

        if (!isset($data['items'])) {
            echo "<p>No books found for $cat.</p>";
            continue;
        }

        $stmt = $conn->prepare("INSERT INTO books (title, author, category, price, description, image_url) VALUES (?, ?, ?, ?, ?, ?)");

        if (!$stmt) {
            die("<h2 style='color:red'>Error preparing statement: " . $conn->error . "</h2><br>Please check that your 'books' table columns match the script.");
        }

        foreach ($data['items'] as $item) {
            $info = $item['volumeInfo'];
            
            // Extract and sanitize data
            $title = isset($info['title']) ? $info['title'] : 'Unknown Title';
            
            // Authors is an array
            $author = isset($info['authors']) ? implode(', ', $info['authors']) : 'Unknown Author';
            
            // Description (truncate to avoid definition limits if needed)
            $description = isset($info['description']) ? substr($info['description'], 0, 1000) : 'No description available.';
            
            // Image
            $image_url = isset($info['imageLinks']['thumbnail']) 
                        ? $info['imageLinks']['thumbnail'] 
                        : 'https://via.placeholder.com/150'; // Fallback image
            
            // Generate a random price between ₹300 and ₹1500
            $price = rand(300, 1500);

            // Bind and Execute
            $stmt->bind_param("ssssss", $title, $author, $cat, $price, $description, $image_url);
            
            if ($stmt->execute()) {
                $total_added++;
            } else {
                // Ignore duplicates or errors
            }
        }
        
        // Respect API rate limits
        sleep(1); 
    }

    $stmt->close();
    $conn->close();

    echo "<h2 style='color: green;'>Success! Added $total_added books to the database.</h2>";
    echo "<p><a href='bookstore.php'>Go to Bookstore</a></p>";
    echo "</div>";
}

// Run the seeder
seedBooks();
?>
