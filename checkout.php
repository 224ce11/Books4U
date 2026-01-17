<?php
session_start();
require_once 'config.php';
require_once 'config_razorpay.php';

$loggedin = isset($_SESSION['loggedin']) ? $_SESSION['loggedin'] : false;
$firstname = isset($_SESSION['firstname']) ? $_SESSION['firstname'] : '';

// Redirect if cart is empty
if (empty($_SESSION['cart'])) {
    header('Location: cart.php');
    exit;
}

$cart_items = $_SESSION['cart'];
$cart_count = array_sum($cart_items);
$cart_total = 0;
$cart_details = [];

// Fetch cart details
$conn = getConnection();
$book_ids = array_keys($cart_items);
if (!empty($book_ids)) {
    $placeholders = str_repeat('?,', count($book_ids) - 1) . '?';
    $sql = "SELECT * FROM books WHERE id IN ($placeholders)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param(str_repeat('i', count($book_ids)), ...$book_ids);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $row['quantity'] = $cart_items[$row['id']];
        $row['subtotal'] = $row['price'] * $row['quantity'];
        $cart_total += $row['subtotal'];
        $cart_details[] = $row;
    }
    $stmt->close();
}
$conn->close();

$tax = $cart_total * 0.08;
$final_total = $cart_total + $tax;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout | Books4U</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="checkout.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="logo">Books4U</div>
        <nav>
            <ul>
                <li><a href="bookstore.php">Home</a></li>
                <li><a href="cart.php">Cart</a></li>
            </ul>
        </nav>
    </header>

    <main class="container">
        <div class="checkout-container">
            <!-- Left Side: Shipping Form -->
            <div class="checkout-form-section">
                <div class="section-title">
                    <i class="fas fa-map-marker-alt"></i> Shipping Details
                </div>
                
                <div id="errorMessage" class="error-message"></div>

                <form id="checkoutForm">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">First Name</label>
                            <input type="text" class="form-input" name="firstname" value="<?php echo htmlspecialchars($firstname); ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Last Name</label>
                            <input type="text" class="form-input" name="lastname" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Email Address</label>
                        <input type="email" class="form-input" name="email" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Phone Number</label>
                        <input type="tel" class="form-input" name="phone" required pattern="[0-9]{10}">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Street Address</label>
                        <input type="text" class="form-input" name="address" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">City</label>
                            <input type="text" class="form-input" name="city" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">State</label>
                            <input type="text" class="form-input" name="state" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">ZIP Code</label>
                            <input type="text" class="form-input" name="zip" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Country</label>
                            <input type="text" class="form-input" name="country" value="India" readonly>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Right Side: Order Summary -->
            <div class="order-summary-section">
                <div class="section-title">
                    <i class="fas fa-shopping-bag"></i> Order Summary
                </div>

                <div class="order-items">
                    <?php foreach ($cart_details as $item): ?>
                        <div class="order-item">
                            <img src="<?php echo htmlspecialchars($item['image_url']); ?>" class="item-image" alt="Book">
                            <div class="item-details">
                                <div class="item-title"><?php echo htmlspecialchars($item['title']); ?></div>
                                <div class="item-meta">Qty: <?php echo $item['quantity']; ?></div>
                                <div class="item-price">₹<?php echo number_format($item['price'] * $item['quantity'], 2); ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="summary-details">
                    <div class="summary-row">
                        <span>Subtotal</span>
                        <span>₹<?php echo number_format($cart_total, 2); ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Tax (8%)</span>
                        <span>₹<?php echo number_format($tax, 2); ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Shipping</span>
                        <span style="color: #10b981;">FREE</span>
                    </div>
                    <div class="summary-row summary-total">
                        <span>Total to Pay</span>
                        <span>₹<?php echo number_format($final_total, 2); ?></span>
                    </div>
                </div>

                <button id="payButton" class="pay-btn">
                    <i class="fas fa-lock"></i> Pay securely with Razorpay
                </button>
                
                <div class="secure-badge">
                    <i class="fas fa-shield-alt"></i> 100% Secure Payment
                </div>
            </div>
        </div>
    </main>

    <script>
        const payButton = document.getElementById('payButton');
        const checkoutForm = document.getElementById('checkoutForm');
        const errorMessage = document.getElementById('errorMessage');

        payButton.addEventListener('click', async (e) => {
            e.preventDefault();
            
            // Validate form
            if (!checkoutForm.checkValidity()) {
                checkoutForm.reportValidity();
                return;
            }

            // Disable button
            payButton.disabled = true;
            payButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';

            try {
                // 1. Create Order
                const formData = new FormData(checkoutForm);
                const customerDetails = Object.fromEntries(formData.entries());
                
                const response = await fetch('create_order.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(customerDetails)
                });

                const orderData = await response.json();

                if (!orderData.success) {
                    throw new Error(orderData.message);
                }

                // 2. Open Razorpay Checkout
                // 2. Open Razorpay Checkout
                const options = {
                    key: "<?php echo RAZORPAY_KEY_ID; ?>",
                    amount: orderData.amount,
                    currency: "INR",
                    name: "Books4U",
                    description: "Order #" + orderData.order_id,
                    image: "https://your-logo-url.com/logo.png",
                    order_id: orderData.razorpay_order_id,
                    handler: function (response) {
                        verifyPayment(response, orderData.order_id);
                    },
                    prefill: {
                        name: customerDetails.firstname + " " + customerDetails.lastname,
                        email: customerDetails.email,
                        contact: customerDetails.phone
                    },
                    theme: {
                        color: "#6366f1"
                    }
                };

                const rzp = new Razorpay(options);
                rzp.on('payment.failed', function (response) {
                    showError('Payment failed: ' + response.error.description);
                    payButton.disabled = false;
                    payButton.innerHTML = '<i class="fas fa-lock"></i> Pay securely with Razorpay';
                });
                rzp.open();

            } catch (error) {
                console.error(error);
                showError('Something went wrong. Please try again.');
                payButton.disabled = false;
                payButton.innerHTML = '<i class="fas fa-lock"></i> Pay securely with Razorpay';
            }
        });

        async function verifyPayment(response, orderId) {
            try {
                const verifyResponse = await fetch('verify_payment.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        razorpay_payment_id: response.razorpay_payment_id,
                        razorpay_order_id: response.razorpay_order_id,
                        razorpay_signature: response.razorpay_signature,
                        order_id: orderId
                    })
                });

                const data = await verifyResponse.json();

                if (data.success) {
                    window.location.href = 'receipt.php?order_id=' + orderId;
                } else {
                    showError('Payment verification failed');
                }
            } catch (error) {
                showError('Error verifying payment');
            }
        }

        function showError(msg) {
            errorMessage.textContent = msg;
            errorMessage.style.display = 'block';
            window.scrollTo(0, 0);
        }
    </script>
</body>
</html>
