<?php
session_start();
require_once 'config.php';

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

if ($order_id <= 0) {
    header('Location: bookstore.php');
    exit;
}

$conn = getConnection();

// Fetch order
$sql = "SELECT * FROM orders WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    die("Order not found");
}

// Fetch order items
$sql_items = "SELECT oi.*, b.title, b.author, b.image_url 
              FROM order_items oi 
              JOIN books b ON oi.book_id = b.id 
              WHERE oi.order_id = ?";
$stmt_items = $conn->prepare($sql_items);
$stmt_items->bind_param("i", $order_id);
$stmt_items->execute();
$result_items = $stmt_items->get_result();
$items = [];
while ($row = $result_items->fetch_assoc()) {
    $items[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Receipt #<?php echo $order_id; ?> | Books4U</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .receipt-container {
            max-width: 800px;
            margin: 4rem auto;
            background: #fff;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
        .receipt-header {
            text-align: center;
            border-bottom: 2px solid #f3f4f6;
            padding-bottom: 2rem;
            margin-bottom: 2rem;
        }
        .success-icon {
            color: #10b981;
            font-size: 4rem;
            margin-bottom: 1rem;
        }
        .order-meta {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 2rem;
            margin-bottom: 2rem;
        }
        .meta-group h3 {
            font-size: 0.875rem;
            color: #6b7280;
            text-transform: uppercase;
            margin-bottom: 0.5rem;
        }
        .meta-group p {
            font-weight: 500;
            color: #1f2937;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 2rem;
        }
        .items-table th {
            text-align: left;
            padding: 1rem;
            background: #f9fafb;
            color: #4b5563;
        }
        .items-table td {
            padding: 1rem;
            border-bottom: 1px solid #f3f4f6;
        }
        .total-section {
            display: flex;
            justify-content: flex-end;
            margin-top: 2rem;
        }
        .total-box {
            min-width: 300px;
        }
        .total-row {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem 0;
            color: #4b5563;
        }
        .total-row.grand-total {
            font-weight: 700;
            color: #111827;
            font-size: 1.25rem;
            border-top: 2px solid #e5e7eb;
            margin-top: 0.5rem;
            padding-top: 1rem;
        }
        .print-btn {
            display: block;
            width: 100%;
            max-width: 200px;
            margin: 2rem auto 0;
            padding: 1rem;
            background: #3b82f6;
            color: white;
            text-align: center;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
        }
        @media print {
            .print-btn, header, footer {
                display: none;
            }
            .receipt-container {
                box-shadow: none;
                margin: 0;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="logo">Books4U</div>
        <nav>
            <ul>
                <li><a href="bookstore.php">Home</a></li>
            </ul>
        </nav>
    </header>

    <main class="container">
        <div class="receipt-container">
            <div class="receipt-header">
                <i class="fas fa-check-circle success-icon"></i>
                <h1>Payment Successful!</h1>
                <p>Thank you for your purchase. Your order has been confirmed.</p>
            </div>

            <div class="order-meta">
                <div class="meta-group">
                    <h3>Order Number</h3>
                    <p>#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></p>
                </div>
                <div class="meta-group">
                    <h3>Date</h3>
                    <p><?php echo date('F j, Y, g:i a', strtotime($order['created_at'])); ?></p>
                </div>
                <div class="meta-group">
                    <h3>Customer Details</h3>
                    <p><?php echo htmlspecialchars($order['fullname']); ?></p>
                    <p><?php echo htmlspecialchars($order['email']); ?></p>
                </div>
                <div class="meta-group">
                    <h3>Payment ID</h3>
                    <p><?php echo htmlspecialchars($order['razorpay_payment_id']); ?></p>
                </div>
            </div>

            <table class="items-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Qty</th>
                        <th>Price</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td>
                            <div style="font-weight: 500;"><?php echo htmlspecialchars($item['title']); ?></div>
                            <div style="font-size: 0.875rem; color: #6b7280;"><?php echo htmlspecialchars($item['author']); ?></div>
                        </td>
                        <td><?php echo $item['quantity']; ?></td>
                        <td>₹<?php echo number_format($item['price'], 2); ?></td>
                        <td>₹<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="total-section">
                <div class="total-box">
                    <div class="total-row">
                        <span>Subtotal</span>
                        <span>₹<?php echo number_format($order['amount'] / 1.08, 2); ?></span>
                    </div>
                    <div class="total-row">
                        <span>Tax (8%)</span>
                        <span>₹<?php echo number_format($order['amount'] - ($order['amount'] / 1.08), 2); ?></span>
                    </div>
                    <div class="total-row grand-total">
                        <span>Total Paid</span>
                        <span>₹<?php echo number_format($order['amount'], 2); ?></span>
                    </div>
                </div>
            </div>

            <a href="#" onclick="window.print(); return false;" class="print-btn">
                <i class="fas fa-print"></i> Print Receipt
            </a>
            <a href="bookstore.php" style="display: block; text-align: center; margin-top: 1rem; color: #6b7280;">
                Return to Home
            </a>
        </div>
    </main>
</body>
</html>
