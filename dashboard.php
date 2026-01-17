<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login.php");
    exit();
}

$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
// If user_id is not set in session, we might need to fetch it using username
if ($user_id === 0 && isset($_SESSION['username'])) {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->bind_param("s", $_SESSION['username']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $user_id = $row['id'];
        $_SESSION['user_id'] = $user_id;
    }
    $stmt->close();
    $conn->close();
}

$firstname = $_SESSION['firstname'];

// Fetch orders
$conn = getConnection();
$orders = [];
$sql = "SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $orders[] = $row;
}
$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Books4U</title>
    <link rel="stylesheet" href="dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .dashboard-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1rem;
            display: grid;
            grid-template-columns: 250px 1fr;
            gap: 2rem;
        }
        
        /* Sidebar Styles */
        .dash-sidebar {
            background: #fff;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            height: fit-content;
        }
        
        .dash-menu {
            list-style: none;
            padding: 0;
        }
        
        .dash-menu li {
            margin-bottom: 0.5rem;
        }
        
        .dash-menu a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 15px;
            color: #4b5563;
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.2s;
            font-weight: 500;
        }
        
        .dash-menu a:hover, .dash-menu a.active {
            background: #e0e7ff;
            color: #4f46e5;
        }
        
        /* Main Content Styles */
        .welcome-card {
            background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%);
            color: white;
            padding: 2rem;
            border-radius: 16px;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px -1px rgba(99, 102, 241, 0.2);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 3rem;
        }
        
        .stat-card {
            background: #fff;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            border-left: 4px solid #6366f1;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }
        
        .orders-section {
            background: #fff;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #f3f4f6;
        }
        
        .order-card {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            transition: all 0.2s;
        }
        
        .order-card:hover {
            border-color: #6366f1;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
        }
        
        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .order-id {
            font-weight: 600;
            color: #1f2937;
        }
        
        .order-date {
            color: #6b7280;
            font-size: 0.9rem;
        }
        
        .order-status {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
            text-transform: capitalize;
        }
        
        .status-paid { background: #dcfce7; color: #166534; }
        .status-pending { background: #fef9c3; color: #854d0e; }
        .status-failed { background: #fee2e2; color: #991b1b; }
        
        .order-total {
            font-weight: 700;
            color: #111827;
            font-size: 1.1rem;
        }
        
        .view-receipt-btn {
            display: inline-block;
            margin-top: 1rem;
            color: #6366f1;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.9rem;
        }
        
        .view-receipt-btn:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <header>
        <div class="logo">Books4U</div>
        <nav>
            <ul>
                <li><a href="bookstore.php">Home</a></li>
                <li class="user-menu">
                    <span class="user-greeting">Hi, <?php echo htmlspecialchars($firstname); ?>!</span>
                    <a href="logout.php" class="login-btn">Logout</a>
                </li>
            </ul>
        </nav>
    </header>

    <main class="dashboard-container">
        <!-- Sidebar -->
        <aside class="dash-sidebar">
            <ul class="dash-menu">
                <li><a href="#" class="active"><i class="fas fa-home"></i> Overview</a></li>
                <li><a href="#orders"><i class="fas fa-shopping-bag"></i> My Orders</a></li>
                <li><a href="#wishlist"><i class="fas fa-heart"></i> Wishlist</a></li>
                <li><a href="#settings"><i class="fas fa-cog"></i> Settings</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <section class="dash-content">
            <div class="welcome-card">
                <h1>Welcome back, <?php echo htmlspecialchars($firstname); ?>!</h1>
                <p>Track your orders and manage your account.</p>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo count($orders); ?></div>
                    <div class="stat-label">Total Orders</div>
                </div>
                <div class="stat-card" style="border-left-color: #10b981;">
                    <div class="stat-number">0</div>
                    <div class="stat-label">Wishlist Items</div>
                </div>
            </div>

            <div class="orders-section" id="orders">
                <div class="section-header">
                    <h2>Recent Orders</h2>
                </div>

                <?php if (empty($orders)): ?>
                    <div style="text-align: center; padding: 2rem; color: #6b7280;">
                        <i class="fas fa-box-open fa-3x" style="margin-bottom: 1rem; color: #d1d5db;"></i>
                        <p>No orders found yet.</p>
                        <a href="featured.php" style="color: #6366f1; font-weight: 500; margin-top: 1rem; display: inline-block;">Start Shopping</a>
                    </div>
                <?php else: ?>
                    <?php foreach ($orders as $order): ?>
                        <div class="order-card">
                            <div class="order-header">
                                <div>
                                    <div class="order-id">Order #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></div>
                                    <div class="order-date"><?php echo date('M d, Y', strtotime($order['created_at'])); ?></div>
                                </div>
                                <span class="order-status status-<?php echo strtolower($order['status']); ?>">
                                    <?php echo htmlspecialchars($order['status']); ?>
                                </span>
                            </div>
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <div class="order-total">₹<?php echo number_format($order['amount'], 2); ?></div>
                                <?php if ($order['status'] === 'paid'): ?>
                                    <a href="receipt.php?order_id=<?php echo $order['id']; ?>" class="view-receipt-btn">
                                        View Receipt <i class="fas fa-arrow-right"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    </main>
</body>
</html>
