<?php
require_once 'config.php';

header('Content-Type: application/json');

$query = isset($_GET['q']) ? $_GET['q'] : '';

if (strlen($query) < 2) {
    echo json_encode(['books' => []]);
    exit;
}

$conn = getConnection();
// Prevent SQL injection
$searchTerm = "%" . $conn->real_escape_string($query) . "%";

// Search in title or author
$sql = "SELECT * FROM books WHERE title LIKE ? OR author LIKE ? LIMIT 20";
$stmt = $conn->prepare($sql);

if ($stmt) {
    $stmt->bind_param("ss", $searchTerm, $searchTerm);
    $stmt->execute();
    $result = $stmt->get_result();

    $books = [];
    while ($row = $result->fetch_assoc()) {
        $books[] = $row;
    }
    
    echo json_encode(['books' => $books]);
    $stmt->close();
} else {
    echo json_encode(['error' => 'Database error', 'books' => []]);
}

$conn->close();
?>
