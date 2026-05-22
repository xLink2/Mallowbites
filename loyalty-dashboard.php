<?php
session_start();
include 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch user info
$stmt = $conn->prepare("SELECT id, username, email, name, contact_number, address FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($id, $username, $email, $name, $contact_number, $address);
$stmt->fetch();
$stmt->close();

// Fetch loyalty data
$stmt = $conn->prepare("SELECT stamps, discount_percent, last_spin FROM loyalty WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($stamps, $discount_percent, $last_spin);
if ($stmt->fetch()) {
    $stamps = $stamps ?? 0;
    $discount_percent = $discount_percent ?? 0;
} else {
    $stamps = 0;
    $discount_percent = 0;
    $last_spin = null;
}
$stmt->close();

// Fetch user orders
$stmt = $conn->prepare("SELECT id, total, discount_amount, status, created_at FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$orders = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Calculate total spent
$stmt = $conn->prepare("SELECT SUM(total) as total_spent FROM orders WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($total_spent);
$stmt->fetch();
$stmt->close();
$total_spent = $total_spent ?? 0;

// Calculate total discounts
$stmt = $conn->prepare("SELECT SUM(discount_amount) as total_discounts FROM orders WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($total_discounts);
$stmt->fetch();
$stmt->close();
$total_discounts = $total_discounts ?? 0;

$conn->close();

// Check if can spin (24 hours)
$can_spin = true;
$seconds_left = 0;
if ($last_spin) {
    $last_spin_time = strtotime($last_spin);
    $current_time = time();
    $elapsed_seconds = $current_time - $last_spin_time;
    $seconds_left = max(0, 24 * 3600 - $elapsed_seconds);
    if ($seconds_left > 0) {
        $can_spin = false;
        $hours_left = ceil($seconds_left / 3600);
        $minutes_left = ceil(($seconds_left % 3600) / 60);
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700;900&family=Roboto:wght@300;400;500;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <title>My Loyalty Dashboard - MallowBites</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Roboto', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .dashboard {
            max-width: 1200px;
            margin: 0 auto;
        }

        .header {
            background: white;
            padding: 25px 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .greeting {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .greeting-text {
            font-size: 1.5rem;
            font-weight: 700;
            color: #0a2a47;
        }

        .greeting-text small {
            display: block;
            font-size: 0.9rem;
            color: #7f8c8d;
            font-weight: 400;
        }

        .nav-links {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .nav-link {
            padding: 10px 20px;
            border-radius: 10px;
            border: none;
            cursor: pointer;
            font-size: 0.95rem;
            text-decoration: none;
            transition: all 0.3s ease;
            color: white;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .nav-link.primary {
            background: #667eea;
        }

        .nav-link.primary:hover {
            background: #764ba2;
            transform: translateY(-2px);
        }

        .nav-link.secondary {
            background: #2bb6e6;
        }

        .nav-link.secondary:hover {
            background: #1a9ccf;
        }

        .nav-link.danger {
            background: #e74c3c;
        }

        .nav-link.danger:hover {
            background: #c0392b;
        }

        .content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            margin-bottom: 30px;
        }

        .card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }

        .card-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: #0a2a47;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-title i {
            color: #667eea;
            font-size: 1.5rem;
        }

        .loyalty-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 20px;
        }

        .stat {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
            border-radius: 12px;
            color: white;
            text-align: center;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            display: block;
        }

        .stat-label {
            font-size: 0.85rem;
            opacity: 0.9;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .discount-info {
            background: #fff3cd;
            border-left: 4px solid #f39c12;
            padding: 15px;
            border-radius: 8px;
            margin-top: 15px;
        }

        .discount-info strong {
            color: #856404;
        }

        .no-discount {
            background: #ecf0f1;
            border-left: 4px solid #95a5a6;
            padding: 15px;
            border-radius: 8px;
            margin-top: 15px;
            color: #34495e;
        }

        .order-item {
            padding: 12px;
            border-bottom: 1px solid #ecf0f1;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .order-item:last-child {
            border-bottom: none;
        }

        .order-info {
            flex: 1;
        }

        .order-id {
            font-weight: 600;
            color: #0a2a47;
        }

        .order-date {
            font-size: 0.85rem;
            color: #7f8c8d;
        }

        .order-price {
            font-weight: 700;
            color: #27ae60;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 0.75rem;
            font-weight: 600;
            margin-left: 10px;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-processing {
            background: #d1ecf1;
            color: #0c5460;
        }

        .status-shipped {
            background: #cfe2ff;
            color: #084298;
        }

        .status-delivered {
            background: #d1e7dd;
            color: #0f5132;
        }

        .full-width {
            grid-column: 1 / -1;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #7f8c8d;
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        .btn-primary {
            background: #667eea;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            transition: background 0.3s ease;
            width: 100%;
            margin-top: 20px;
        }

        .btn-primary:hover {
            background: #764ba2;
        }

        .countdown {
            font-size: 0.9rem;
            color: #e74c3c;
            margin-top: 10px;
        }

        @media (max-width: 768px) {
            .content {
                grid-template-columns: 1fr;
            }

            .header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }

            .nav-links {
                justify-content: center;
            }

            .loyalty-stats {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <div class="dashboard">
        <!-- Header -->
        <div class="header">
            <div class="greeting">
                <i class="fas fa-user-circle" style="font-size: 2rem; color: #667eea;"></i>
                <div>
                    <div class="greeting-text">
                        Hello, <?php echo htmlspecialchars($name ?? $username); ?>!
                        <small>Welcome to your Loyalty Dashboard</small>
                    </div>
                </div>
            </div>
            <div class="nav-links">
                <a href="index.php" class="nav-link primary">
                    <i class="fas fa-shopping-bag"></i> Shop
                </a>
                <a href="profile.php" class="nav-link secondary">
                    <i class="fas fa-user"></i> Profile
                </a>
                <a href="logout.php" class="nav-link danger">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>

        <!-- Content -->
        <div class="content">
            <!-- Loyalty Status -->
            <div class="card">
                <h2 class="card-title">
                    <i class="fas fa-star"></i>
                    Your Loyalty Status
                </h2>

                <div class="loyalty-stats">
                    <div class="stat">
                        <span class="stat-value"><?php echo $stamps; ?></span>
                        <span class="stat-label">Stamps</span>
                    </div>
                    <div class="stat">
                        <span class="stat-value">₱<?php echo number_format($total_spent, 0); ?></span>
                        <span class="stat-label">Total Spent</span>
                    </div>
                </div>

                <?php if ($discount_percent > 0): ?>
                    <div class="discount-info">
                        <i class="fas fa-gift"></i>
                        <strong>Active Discount:</strong> <?php echo $discount_percent; ?>% OFF on your next purchase!
                        <br><small>This discount will be applied to your first item in the next order.</small>
                    </div>
                <?php else: ?>
                    <div class="no-discount">
                        <i class="fas fa-info-circle"></i>
                        No active discount. Spin the wheel to win one!
                    </div>
                <?php endif; ?>

                <a href="index.php" class="btn-primary">
                    <i class="fas fa-redo"></i> Spin the Wheel
                </a>
            </div>

            <!-- Spending Summary -->
            <div class="card">
                <h2 class="card-title">
                    <i class="fas fa-chart-pie"></i>
                    Spending Summary
                </h2>

                <div class="loyalty-stats">
                    <div class="stat">
                        <span class="stat-value">₱<?php echo number_format($total_discounts, 0); ?></span>
                        <span class="stat-label">Total Saved</span>
                    </div>
                    <div class="stat">
                        <span class="stat-value"><?php echo count($orders); ?></span>
                        <span class="stat-label">Orders</span>
                    </div>
                </div>

                <div style="background: #f8f9fa; padding: 15px; border-radius: 10px; margin-top: 15px;">
                    <p style="color: #0a2a47; font-weight: 600; margin-bottom: 10px;">How to Earn:</p>
                    <ul style="list-style: none; color: #7f8c8d; font-size: 0.9rem;">
                        <li><i class="fas fa-check-circle" style="color: #27ae60;"></i> Spin the wheel daily for stamps
                            and discounts</li>
                        <li><i class="fas fa-check-circle" style="color: #27ae60;"></i> Every purchase earns you loyalty
                            points</li>
                        <li><i class="fas fa-check-circle" style="color: #27ae60;"></i> Use discounts on your next
                            purchase</li>
                    </ul>
                </div>
            </div>

            <!-- Recent Orders -->
            <div class="card full-width">
                <h2 class="card-title">
                    <i class="fas fa-history"></i>
                    Recent Orders
                </h2>

                <?php if (count($orders) > 0): ?>
                    <?php foreach ($orders as $order): ?>
                        <div class="order-item">
                            <div class="order-info">
                                <div class="order-id">Order #<?php echo $order['id']; ?></div>
                                <div class="order-date">
                                    <?php echo date('M d, Y H:i', strtotime($order['created_at'])); ?>
                                    <?php if ($order['discount_amount'] > 0): ?>
                                        <span style="color: #27ae60; margin-left: 10px;">
                                            <i class="fas fa-discount"></i> Saved
                                            ₱<?php echo number_format($order['discount_amount'], 2); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div style="text-align: right;">
                                <div class="order-price">₱<?php echo number_format($order['total'], 2); ?></div>
                                <span class="status-badge status-<?php echo $order['status']; ?>">
                                    <?php echo ucfirst($order['status']); ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-shopping-cart"></i>
                        <p>No orders yet. Start shopping to earn stamps and discounts!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>

</html>