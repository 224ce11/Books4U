<?php
session_start();
header('Content-Type: application/json');

// Check method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Get POST data
$book_id = null;
$quantity = 1;
$action = 'add'; // Can be 'add', 'remove', 'update'

$contentType = isset($_SERVER["CONTENT_TYPE"]) ? trim($_SERVER["CONTENT_TYPE"]) : '';

if (strpos($contentType, 'application/json') !== false) {
    $content = trim(file_get_contents("php://input"));
    $decoded = json_decode($content, true);
    $book_id = $decoded['book_id'] ?? null;
    $quantity = (int)($decoded['quantity'] ?? 1);
    $action = $decoded['action'] ?? 'add';
} else {
    $book_id = $_POST['book_id'] ?? null;
    $quantity = (int)($_POST['quantity'] ?? 1);
    $action = $_POST['action'] ?? 'add';
}

// Validate book ID
if (!$book_id) {
    echo json_encode(['success' => false, 'message' => 'Book ID required']);
    exit;
}

// Initialize cart
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle different actions
switch ($action) {
    case 'add':
        if (isset($_SESSION['cart'][$book_id])) {
            $_SESSION['cart'][$book_id] += $quantity;
        } else {
            $_SESSION['cart'][$book_id] = $quantity;
        }
        $message = 'Item added to cart';
        break;
        
    case 'update':
        if ($quantity <= 0) {
            unset($_SESSION['cart'][$book_id]);
            $message = 'Item removed from cart';
        } else {
            $_SESSION['cart'][$book_id] = $quantity;
            $message = 'Cart updated';
        }
        break;
        
    case 'remove':
        if (isset($_SESSION['cart'][$book_id])) {
            unset($_SESSION['cart'][$book_id]);
            $message = 'Item removed from cart';
        }
        break;
        
    case 'clear':
        $_SESSION['cart'] = [];
        $message = 'Cart cleared';
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        exit;
}

// Calculate cart totals
$cart_count = array_sum($_SESSION['cart']);
$cart_total = calculateCartTotal();

echo json_encode([
    'success' => true,
    'message' => $message,
    'cart_count' => $cart_count,
    'cart_total' => $cart_total,
    'cart_items' => $_SESSION['cart']
]);

function calculateCartTotal() {
    if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
        return 0;
    }
    
    require_once 'config.php';
    $conn = getConnection();
    
    $total = 0;
    $book_ids = array_keys($_SESSION['cart']);
    $placeholders = str_repeat('?,', count($book_ids) - 1) . '?';
    
    $sql = "SELECT id, price FROM books WHERE id IN ($placeholders)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param(str_repeat('i', count($book_ids)), ...$book_ids);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $prices = [];
    while ($row = $result->fetch_assoc()) {
        $prices[$row['id']] = $row['price'];
    }
    
    foreach ($_SESSION['cart'] as $book_id => $qty) {
        if (isset($prices[$book_id])) {
            $total += $prices[$book_id] * $qty;
        }
    }
    
    $stmt->close();
    $conn->close();
    
    return number_format($total, 2);
}
?>