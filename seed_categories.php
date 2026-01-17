<?php
require_once 'config.php';

$conn = getConnection();

$categories = [
    'Fiction', 'Non-Fiction', 'Sci-Fi', 'Mystery', 'Thriller', 
    'Romance', 'Fantasy', 'Biography', 'History', 'Self-Help', 
    'Business', 'Technology', 'Horror', 'Comics'
];

echo "Updating books with new categories...<br>";

// Get all book IDs
$result = $conn->query("SELECT id, title FROM books");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $random_cat = $categories[array_rand($categories)];
        $id = $row['id'];
        
        // Update query
        $stmt = $conn->prepare("UPDATE books SET category = ? WHERE id = ?");
        $stmt->bind_param("si", $random_cat, $id);
        if ($stmt->execute()) {
            echo "Book ID $id ('{$row['title']}') -> $random_cat<br>";
        }
        $stmt->close();
    }
} else {
    echo "Error fetching books: " . $conn->error;
}

$conn->close();
echo "<br>Done! Go back to <a href='category.php'>Category Page</a>";
?>
