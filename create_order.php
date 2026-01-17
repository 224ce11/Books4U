<?php
session_start();
header('Content-Type: application/json');

require_once 'config.php';
require_once 'config_razorpay.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

if (empty($_SESSION['cart'])) {
    echo json_encode(['success' => false, 'message' => 'Cart is empty']);
    exit;
}

// Get customer details
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit;
}

try {
    $conn = getConnection();
    
    // Ensure tables exist
    $conn->query("CREATE TABLE IF NOT EXISTS orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NULL,
        fullname VARCHAR(255) NOT NULL,
        email VARCHAR(255) NOT NULL,
        phone VARCHAR(20) NOT NULL,
        address TEXT NOT NULL,
        amount DECIMAL(10, 2) NOT NULL,
        razorpay_order_id VARCHAR(255),
        razorpay_payment_id VARCHAR(255),
        status VARCHAR(50) DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    $conn->query("CREATE TABLE IF NOT EXISTS order_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        book_id INT NOT NULL,
        quantity INT NOT NULL,
        price DECIMAL(10, 2) NOT NULL,
        FOREIGN KEY (order_id) REFERENCES orders(id)
    )");

    // Calculate total securely
    $cart_items = $_SESSION['cart'];
    $book_ids = array_keys($cart_items);
    $placeholders = str_repeat('?,', count($book_ids) - 1) . '?';
    
    $sql = "SELECT id, price FROM books WHERE id IN ($placeholders)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param(str_repeat('i', count($book_ids)), ...$book_ids);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $total_amount = 0;
    while ($row = $result->fetch_assoc()) {
        $qty = $cart_items[$row['id']];
        $total_amount += $row['price'] * $qty;
    }
    
    // Add tax
    $total_amount_with_tax = $total_amount * 1.08;
    
    // Amount in paise for Razorpay
    $amount_paise = round($total_amount_with_tax * 100);
    
    // Create Razorpay Order via cURL
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://api.razorpay.com/v1/orders');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        'amount' => $amount_paise,
        'currency' => 'INR',
        'receipt' => 'order_' . time(),
        'payment_capture' => 1
    ]));
    curl_setopt($ch, CURLOPT_USERPWD, RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    
    $result = curl_exec($ch);
    
    if (curl_errno($ch)) {
        throw new Exception(curl_error($ch));
    }
    
    curl_close($ch);
    
    $razorpay_order = json_decode($result, true);
    
    if (isset($razorpay_order['error'])) {
        throw new Exception($razorpay_order['error']['description']);
    }
    
    // Save order to database
    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
    $fullname = $input['firstname'] . ' ' . $input['lastname'];
    $address = $input['address'] . ', ' . $input['city'] . ', ' . $input['state'] . ' - ' . $input['zip'];
    
    $insert_sql = "INSERT INTO orders (user_id, fullname, email, phone, address, amount, razorpay_order_id, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')";
    $stmt = $conn->prepare($insert_sql);
    $stmt->bind_param("issssss", $user_id, $fullname, $input['email'], $input['phone'], $address, $total_amount_with_tax, $razorpay_order['id']);
    
    if (!$stmt->execute()) {
        throw new Exception("Database error: " . $stmt->error);
    }
    
    $order_id = $conn->insert_id;
    
    // Save order items
    $item_sql = "INSERT INTO order_items (order_id, book_id, quantity, price) VALUES (?, ?, ?, ?)";
    $item_stmt = $conn->prepare($item_sql);
    
    // Reset result pointer for price fetching or re-fetch logic is needed
    // Actually we need to loop again. Optimization: store prices in array
    $stmt->close(); // close previous insert stmt
    
    foreach ($cart_items as $book_id => $qty) {
        // We ideally need the price again. For simplicity let's assume valid prices from previous fetch logic
        // But the result set is exhausted. Let's just create a quick map from previous fetch
        // Refetching effectively
    }
    // Re-doing the item insert properly
    // ... Actually I already closed the result set above implicitly by not saving rows?
    // Let's refetch to be safe and clean
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param(str_repeat('i', count($book_ids)), ...$book_ids);
    $stmt->execute();
    $result_items = $stmt->get_result();
    
    while ($row = $result_items->fetch_assoc()) {
        $qty = $cart_items[$row['id']];
        $price = $row['price'];
        $item_stmt->bind_param("iiid", $order_id, $row['id'], $qty, $price);
        $item_stmt->execute();
    }
    
    echo json_encode([
        'success' => true,
        'order_id' => $order_id,
        'razorpay_order_id' => $razorpay_order['id'],
        'amount' => $amount_paise
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>
