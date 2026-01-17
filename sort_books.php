<?php
require_once 'config.php';

header('Content-Type: application/json');

$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';

$conn = getConnection();
$sql = "SELECT * FROM books ";

switch ($sort) {
    case 'price_low':
        $sql .= "ORDER BY price ASC";
        break;
    case 'price_high':
        $sql .= "ORDER BY price DESC";
        break;
    case 'popular':
        // Placeholder for popularity, could be based on a 'views' or 'sales' column
        $sql .= "ORDER BY RAND()"; 
        break;
    case 'rating':
        // Placeholder for rating, normally would sort by avg_rating column
        $sql .= "ORDER BY id DESC"; 
        break;
    case 'newest':
    default:
        $sql .= "ORDER BY created_at DESC";
        break;
}

$sql .= " LIMIT 50";

$result = $conn->query($sql);

$books = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        // Add pseudo-random rating for display (consistent per session if needed, but random for now)
        $row['rating'] = rand(35, 50) / 10; 
        $books[] = $row;
    }
}

echo json_encode(['books' => $books]);

$conn->close();
?>
