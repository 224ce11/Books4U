<?php
session_start();
header('Content-Type: application/json');

require_once 'config.php';
require_once 'config_razorpay.php';

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['razorpay_payment_id']) || !isset($input['razorpay_order_id']) || !isset($input['razorpay_signature'])) {
    echo json_encode(['success' => false, 'message' => 'Missing payment details']);
    exit;
}

$generated_signature = hash_hmac('sha256', $input['razorpay_order_id'] . '|' . $input['razorpay_payment_id'], RAZORPAY_KEY_SECRET);

if ($generated_signature === $input['razorpay_signature']) {
    // Payment successful
    try {
        $conn = getConnection();
        
        $sql = "UPDATE orders SET status = 'paid', razorpay_payment_id = ? WHERE id = ? AND razorpay_order_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sis", $input['razorpay_payment_id'], $input['order_id'], $input['razorpay_order_id']);
        
        if ($stmt->execute()) {
            // Clear cart
            unset($_SESSION['cart']);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database update failed']);
        }
        
        $stmt->close();
        $conn->close();
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid signature']);
}
?>
