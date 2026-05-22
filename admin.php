<?php
session_start();
include 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin-login.php");
    exit;
}

// Verify admin status
$stmt = $conn->prepare("SELECT is_admin FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['admin_id']);
$stmt->execute();
$stmt->bind_result($is_admin);
if (!$stmt->fetch() || !$is_admin) {
    echo "Access Denied. You are not an administrator.";
    exit;
}
$stmt->close();

// Handle order and chat status updates
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['update_status'])) {
        $order_id = intval($_POST['order_id']);
        $status = trim($_POST['status']);
        $allowed_statuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];

        if (in_array($status, $allowed_statuses, true)) {
            $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
            $stmt->bind_param("si", $status, $order_id);
            $stmt->execute();
            $stmt->close();
        }
    }

    if (isset($_POST['update_chat_status'])) {
        $chat_id = intval($_POST['chat_id']);
        $chat_status = trim($_POST['chat_status']);
        $allowed_chat_statuses = ['new', 'in_review', 'resolved'];

        if (in_array($chat_status, $allowed_chat_statuses, true)) {
            $stmt = $conn->prepare("UPDATE chat_messages SET status = ? WHERE id = ?");
            $stmt->bind_param("si", $chat_status, $chat_id);
            $stmt->execute();
            $stmt->close();
        }
    }
}

// Fetch all orders with customer information
$query = "SELECT o.id, o.user_id, o.fullname, o.contact_number, o.address, 
                 o.cart_items, o.subtotal, o.discount_amount, o.total, 
                 o.payment_method, o.status, o.created_at, u.email,
                 COALESCE(l.discount_percent, 0) as discount_percent
          FROM orders o 
          JOIN users u ON o.user_id = u.id 
          LEFT JOIN loyalty l ON o.user_id = l.user_id
          ORDER BY o.created_at DESC";

$result = $conn->query($query);
$orders = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }
}

// Fetch statistics
$stats = [];

// Total Revenue
$stmt = $conn->prepare("SELECT SUM(total) as total_revenue FROM orders");
$stmt->execute();
$stmt->bind_result($total_revenue);
$stmt->fetch();
$stats['total_revenue'] = $total_revenue ?? 0;
$stmt->close();

// Total Orders
$stmt = $conn->prepare("SELECT COUNT(*) as total_orders FROM orders");
$stmt->execute();
$stmt->bind_result($total_orders);
$stmt->fetch();
$stats['total_orders'] = $total_orders ?? 0;
$stmt->close();

// Total Customers
$stmt = $conn->prepare("SELECT COUNT(*) as total_customers FROM users WHERE is_admin = 0");
$stmt->execute();
$stmt->bind_result($total_customers);
$stmt->fetch();
$stats['total_customers'] = $total_customers ?? 0;
$stmt->close();

// Total Discounts Given
$stmt = $conn->prepare("SELECT SUM(discount_amount) as total_discounts FROM orders");
$stmt->execute();
$stmt->bind_result($total_discounts);
$stmt->fetch();
$stats['total_discounts'] = $total_discounts ?? 0;
$stmt->close();

// Chat message counts
$chat_counts = ['new' => 0, 'in_review' => 0, 'resolved' => 0, 'total' => 0];
$chatCountQuery = "SELECT status, COUNT(*) AS count FROM chat_messages GROUP BY status";
if ($result = $conn->query($chatCountQuery)) {
    while ($row = $result->fetch_assoc()) {
        $status = $row['status'];
        $chat_counts[$status] = intval($row['count']);
        $chat_counts['total'] += intval($row['count']);
    }
    $result->free();
}

// Latest chat messages
$chat_messages = [];
$chatMessageQuery = "SELECT id, user_id, name, email, message, admin_reply, status, created_at FROM chat_messages ORDER BY created_at DESC LIMIT 5";
if ($result = $conn->query($chatMessageQuery)) {
    while ($row = $result->fetch_assoc()) {
        $chat_messages[] = $row;
    }
    $result->free();
}

$conn->close();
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
    <title>Admin Dashboard - MallowBites</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html,
        body {
            min-height: 100%;
            font-family: 'Roboto', sans-serif;
            background: linear-gradient(135deg, #eff4ff 0%, #ffffff 100%);
            color: #1f2937;
        }

        body {
            padding: 24px;
        }

        .admin-app {
            display: flex;
            gap: 24px;
            max-width: 1700px;
            margin: 0 auto;
            align-items: stretch;
        }

        .admin-sidebar {
            width: 280px;
            background: #0f172a;
            border-radius: 32px;
            padding: 32px 24px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.16);
        }

        .brand {
            display: flex;
            gap: 14px;
            align-items: center;
            margin-bottom: 36px;
        }

        .brand-icon {
            width: 56px;
            height: 56px;
            border-radius: 18px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            color: #fff;
            font-size: 1.4rem;
        }

        .brand-name {
            font-size: 1.35rem;
            font-weight: 800;
            color: #f8fafc;
        }

        .brand-role {
            font-size: 0.95rem;
            color: #cbd5e1;
            margin-top: 4px;
        }

        .sidebar-nav {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 14px 16px;
            border-radius: 18px;
            color: #cbd5e1;
            text-decoration: none;
            transition: all 0.25s ease;
            font-weight: 600;
        }

        .nav-link:hover,
        .nav-link.active {
            background: rgba(99, 102, 241, 0.16);
            color: #eff6ff;
        }

        .nav-link i {
            min-width: 20px;
            text-align: center;
            color: #a5b4fc;
        }

        .sidebar-footer {
            display: grid;
            gap: 12px;
            margin-top: 36px;
        }

        .sidebar-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 12px 16px;
            border-radius: 18px;
            background: #4f46e5;
            color: #ffffff;
            text-decoration: none;
            font-weight: 700;
            transition: background 0.25s ease, transform 0.25s ease;
        }

        .sidebar-btn.secondary {
            background: rgba(255, 255, 255, 0.08);
            color: #e2e8f0;
        }

        .sidebar-btn:hover {
            transform: translateY(-1px);
        }

        .admin-container {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 24px;
        }

        .admin-section {
            display: none;
        }

        .admin-section.active {
            display: block;
        }

        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 24px;
            padding: 28px 32px;
            border-radius: 28px;
            background: #ffffff;
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.08);
        }

        .admin-title {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .page-subtitle {
            color: #64748b;
            font-size: 0.95rem;
        }

        .page-title {
            font-size: 2.25rem;
            font-weight: 800;
            color: #0f172a;
        }

        .admin-nav {
            display: flex;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
        }

        .admin-nav a,
        .admin-nav button {
            border: none;
            border-radius: 18px;
            padding: 12px 20px;
            font-size: 0.95rem;
            text-decoration: none;
            color: #ffffff;
            background: #4f46e5;
            cursor: pointer;
            transition: background 0.25s ease;
        }

        .admin-nav .btn-logout {
            background: #ef4444;
        }

        .admin-nav a:hover,
        .admin-nav button:hover {
            background: #4338ca;
        }

        .statistics {
            display: grid;
            grid-template-columns: repeat(4, minmax(220px, 1fr));
            gap: 20px;
        }

        .stat-card {
            background: #ffffff;
            padding: 26px;
            border-radius: 24px;
            box-shadow: 0 20px 50px rgba(15, 23, 42, 0.08);
            transition: transform 0.25s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-icon {
            width: 56px;
            height: 56px;
            border-radius: 18px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.6rem;
            margin-bottom: 18px;
        }

        .stat-icon.revenue {
            background: rgba(16, 185, 129, 0.12);
            color: #10b981;
        }

        .stat-icon.orders {
            background: rgba(37, 99, 235, 0.12);
            color: #2563eb;
        }

        .stat-icon.customers {
            background: rgba(239, 68, 68, 0.12);
            color: #ef4444;
        }

        .stat-icon.discounts {
            background: rgba(245, 158, 11, 0.13);
            color: #f59e0b;
        }

        .stat-label {
            color: #64748b;
            font-size: 0.95rem;
            font-weight: 700;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 800;
            color: #0f172a;
        }

        .content-grid {
            display: grid;
            grid-template-columns: 1.8fr 1fr;
            gap: 20px;
        }

        .dashboard-aside {
            display: grid;
            gap: 20px;
        }

        .transactions-section,
        .support-panel {
            background: #ffffff;
            padding: 30px;
            border-radius: 28px;
            box-shadow: 0 20px 50px rgba(15, 23, 42, 0.08);
        }

        .support-panel {
            display: grid;
            gap: 20px;
        }

        .section-title {
            font-size: 1.75rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .section-title i {
            color: #4f46e5;
        }

        .support-card {
            background: #f8fafc;
            padding: 22px 24px;
            border-radius: 22px;
            border: 1px solid #e2e8f0;
        }

        .card-title {
            font-size: 0.9rem;
            text-transform: uppercase;
            color: #475569;
            letter-spacing: 0.08em;
            margin-bottom: 12px;
            font-weight: 700;
        }

        .card-metric {
            font-size: 2.4rem;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 8px;
        }

        .card-text {
            color: #64748b;
            font-size: 0.95rem;
            line-height: 1.7;
        }

        .popular-products,
        .comments-panel {
            background: #f8fafc;
            border-radius: 24px;
            padding: 22px;
            border: 1px solid #e2e8f0;
            display: grid;
            gap: 16px;
        }

        .popular-products .product-item,
        .comments-panel .comment-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            padding: 14px 18px;
            border-radius: 18px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
        }

        .product-item span:first-child,
        .comment-item span:first-child {
            font-weight: 700;
            color: #0f172a;
        }

        .product-item span:last-child,
        .comment-item span:last-child {
            color: #475569;
            font-weight: 700;
        }

        .comment-item {
            flex-direction: column;
            align-items: flex-start;
        }

        .comment-item small {
            color: #64748b;
            margin-top: 8px;
            display: block;
            line-height: 1.6;
        }

        .table-responsive {
            overflow-x: auto;
            border-radius: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 820px;
        }

        thead {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        th,
        td {
            padding: 16px 18px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }

        tbody tr {
            transition: background-color 0.2s ease;
        }

        tbody tr:hover {
            background-color: #f8fafc;
        }

        .customer-info {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .customer-name {
            font-weight: 700;
            color: #0f172a;
        }

        .customer-email {
            color: #64748b;
            font-size: 0.92rem;
        }

        .order-items {
            max-width: 200px;
            color: #475569;
            font-size: 0.95rem;
        }

        .price-cell {
            font-weight: 700;
            color: #0f172a;
        }

        .discount-badge {
            display: inline-block;
            background: #fef3c7;
            color: #92400e;
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 0.85rem;
            font-weight: 700;
        }

        .discount-badge.high {
            background: #fee2e2;
            color: #991b1b;
        }

        .status-select {
            padding: 10px 14px;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            font-size: 0.95rem;
            background: #ffffff;
            outline: none;
            transition: border-color 0.25s ease;
        }

        .status-select:focus {
            border-color: #667eea;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 0.82rem;
            font-weight: 700;
            text-transform: uppercase;
        }

        .status-pending {
            background: #fefce8;
            color: #92400e;
        }

        .status-processing {
            background: #e0f2fe;
            color: #0c4a6e;
        }

        .status-shipped {
            background: #dbeafe;
            color: #1e40af;
        }

        .status-delivered {
            background: #dcfce7;
            color: #14532d;
        }

        .status-cancelled {
            background: #fee2e2;
            color: #7f1d1d;
        }

        .update-btn,
        .expand-btn {
            background: #4f46e5;
            color: white;
            border: none;
            padding: 9px 16px;
            border-radius: 12px;
            cursor: pointer;
            font-size: 0.9rem;
            transition: background 0.25s ease;
        }

        .update-btn:hover,
        .expand-btn:hover {
            background: #4338ca;
        }

        .action-cell {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }

        .details-row {
            display: none;
        }

        .details-row.active {
            display: table-row;
        }

        .details-cell {
            background: #f8fafc;
            padding: 20px;
        }

        .details-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
        }

        .detail-section {
            border-left: 4px solid #4f46e5;
            padding-left: 16px;
        }

        .detail-label {
            font-size: 0.9rem;
            color: #64748b;
            margin-bottom: 8px;
            text-transform: uppercase;
            font-weight: 700;
        }

        .detail-value {
            color: #0f172a;
            font-size: 1rem;
            line-height: 1.6;
        }

        .items-list {
            background: #ffffff;
            padding: 15px;
            border-radius: 16px;
            margin-top: 12px;
        }

        .item-entry {
            padding: 12px 0;
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            justify-content: space-between;
            gap: 12px;
        }

        .item-entry:last-child {
            border-bottom: none;
        }

        .item-name {
            font-weight: 700;
            color: #0f172a;
        }

        .item-qty {
            color: #64748b;
            font-size: 0.9rem;
        }

        .item-price {
            color: #10b981;
            font-weight: 700;
        }

        .no-data {
            text-align: center;
            padding: 40px;
            color: #64748b;
        }

        .no-data i {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.35;
        }

        .gcash-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .gcash-table thead {
            background: #2c3e50;
            color: white;
        }

        .gcash-table thead th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
            border: none;
        }

        .gcash-table tbody tr {
            border-bottom: 1px solid #ecf0f1;
        }

        .gcash-table tbody tr:hover {
            background: #f8f9fa;
        }

        .gcash-table tbody td {
            padding: 12px 15px;
            vertical-align: middle;
        }

        @media (max-width: 1200px) {
            .statistics {
                grid-template-columns: repeat(2, minmax(220px, 1fr));
            }

            .content-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 900px) {
            body {
                padding: 16px;
            }

            .admin-app {
                flex-direction: column;
            }

            .admin-sidebar {
                width: 100%;
            }

            .admin-header {
                flex-direction: column;
                align-items: flex-start;
            }
        }

        @media (max-width: 680px) {
            .statistics {
                grid-template-columns: 1fr;
            }

            .admin-nav {
                width: 100%;
                justify-content: flex-start;
                flex-wrap: wrap;
            }

            .admin-nav a,
            .admin-nav button {
                flex: 1 1 120px;
            }
        }
    </style>
</head>

<body>
    <div class="admin-app">
        <aside class="admin-sidebar">
            <div>
                <div class="brand">
                    <div class="brand-icon">
                        <i class="fas fa-cookie-bite"></i>
                    </div>
                    <div>
                        <div class="brand-name">MallowBites</div>
                        <div class="brand-role">Admin Panel</div>
                    </div>
                </div>
                <nav class="sidebar-nav">
                    <a href="#" class="nav-link active" data-section="dashboard"><i class="fas fa-home"></i>
                        Dashboard</a>
                    <a href="#" class="nav-link" data-section="products"><i class="fas fa-box-open"></i> Products</a>
                    <a href="#" class="nav-link" data-section="customers"><i class="fas fa-users"></i> Customers</a>
                    <a href="#" class="nav-link" data-section="shop"><i class="fas fa-store"></i> Shop</a>
                    <a href="#" class="nav-link" data-section="gcash"><i class="fas fa-mobile-alt"></i> GCash Verify</a>
                    <a href="#" class="nav-link" data-section="income"><i class="fas fa-chart-line"></i> Income</a>
                    <a href="#" class="nav-link" data-section="promote"><i class="fas fa-bullhorn"></i> Promote</a>
                    <a href="#" class="nav-link" data-section="settings"><i class="fas fa-cog"></i> Settings</a>
                </nav>
            </div>
            <div class="sidebar-footer">
                <a href="logout.php" class="sidebar-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
                <a href="index.php" class="sidebar-btn secondary"><i class="fas fa-external-link-alt"></i> View
                    Store</a>
            </div>
        </aside>

        <div class="admin-container">
            <div class="admin-header">
                <div class="admin-title">
                    <p class="page-subtitle">Overview of store activity</p>
                    <h1 class="page-title">Dashboard</h1>
                </div>
                <div class="admin-nav">
                    <a href="index.php" class="btn-home">
                        <i class="fas fa-home"></i> Store
                    </a>
                    <a href="logout.php" class="btn-logout">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>

            <section id="section-dashboard" class="admin-section active">
                <!-- Dashboard top section -->
                <div class="content-grid">
                    <div class="statistics">
                        <div class="stat-card">
                            <div class="stat-icon revenue">
                                <i class="fas fa-peso-sign"></i>
                            </div>
                            <div class="stat-label">Total Revenue</div>
                            <div class="stat-value">₱<?php echo number_format($stats['total_revenue'], 2); ?></div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-icon orders">
                                <i class="fas fa-shopping-cart"></i>
                            </div>
                            <div class="stat-label">Total Orders</div>
                            <div class="stat-value"><?php echo $stats['total_orders']; ?></div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-icon customers">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stat-label">Total Customers</div>
                            <div class="stat-value"><?php echo $stats['total_customers']; ?></div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-icon discounts">
                                <i class="fas fa-tag"></i>
                            </div>
                            <div class="stat-label">Total Discounts Given</div>
                            <div class="stat-value">₱<?php echo number_format($stats['total_discounts'], 2); ?></div>
                        </div>
                    </div>

                    <aside class="dashboard-aside">
                        <div class="support-card">
                            <div class="card-title">Support Queue</div>
                            <div class="card-metric"><?php echo intval($chat_counts['new']); ?></div>
                            <div class="card-text">New customer messages waiting for review.</div>
                        </div>
                        <div class="support-card">
                            <div class="card-title">Resolved Chats</div>
                            <div class="card-metric"><?php echo intval($chat_counts['resolved']); ?></div>
                            <div class="card-text">Messages marked resolved by admin.</div>
                        </div>
                        <div class="support-card">
                            <div class="card-title">Total Conversations</div>
                            <div class="card-metric"><?php echo intval($chat_counts['total']); ?></div>
                            <div class="card-text">Total customer support requests received.</div>
                        </div>
                    </aside>
                </div>

                <div class="main-grid">
                    <!-- Transactions Section -->
                    <div class="transactions-section">
                        <h2 class="section-title">
                            <i class="fas fa-list"></i>
                            All Transactions
                        </h2>

                        <div class="table-responsive">
                            <?php if (count($orders) > 0): ?>
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Order ID</th>
                                            <th>Customer</th>
                                            <th>Date</th>
                                            <th>Items</th>
                                            <th>Subtotal</th>
                                            <th>Discount</th>
                                            <th>Total</th>
                                            <th>Payment</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($orders as $index => $order):
                                            $cart_items = json_decode($order['cart_items'], true);
                                            $items_count = is_array($cart_items) ? count($cart_items) : 0;
                                            $discount_percent = $order['discount_percent'];
                                            ?>
                                            <tr>
                                                <td class="price-cell">#<?php echo $order['id']; ?></td>
                                                <td>
                                                    <div class="customer-info">
                                                        <div class="customer-name">
                                                            <?php echo htmlspecialchars($order['fullname']); ?>
                                                        </div>
                                                        <div class="customer-email">
                                                            <?php echo htmlspecialchars($order['email']); ?>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td><?php echo date('M d, Y H:i', strtotime($order['created_at'])); ?></td>
                                                <td>
                                                    <div class="order-items">
                                                        <?php echo $items_count; ?>
                                                        item<?php echo ($items_count != 1) ? 's' : ''; ?>
                                                    </div>
                                                </td>
                                                <td class="price-cell">₱<?php echo number_format($order['subtotal'], 2); ?></td>
                                                <td>
                                                    <?php if ($order['discount_amount'] > 0 || $discount_percent > 0): ?>
                                                        <div
                                                            class="discount-badge <?php echo ($order['discount_amount'] > 500) ? 'high' : ''; ?>">
                                                            -₱<?php echo number_format($order['discount_amount'], 2); ?>
                                                            <?php if ($discount_percent > 0)
                                                                echo "($discount_percent%)"; ?>
                                                        </div>
                                                    <?php else: ?>
                                                        <span style="color: #7f8c8d;">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="price-cell" style="color: #27ae60;">
                                                    ₱<?php echo number_format($order['total'], 2); ?></td>
                                                <td><?php echo htmlspecialchars($order['payment_method']); ?></td>
                                                <td>
                                                    <form method="POST" style="display: inline;">
                                                        <input type="hidden" name="order_id"
                                                            value="<?php echo $order['id']; ?>">
                                                        <input type="hidden" name="update_status" value="1">
                                                        <select name="status" class="status-select"
                                                            onchange="this.form.submit();">
                                                            <option value="pending" <?php echo ($order['status'] == 'pending') ? 'selected' : ''; ?>>Pending</option>
                                                            <option value="processing" <?php echo ($order['status'] == 'processing') ? 'selected' : ''; ?>>
                                                                Processing</option>
                                                            <option value="shipped" <?php echo ($order['status'] == 'shipped') ? 'selected' : ''; ?>>Shipped</option>
                                                            <option value="delivered" <?php echo ($order['status'] == 'delivered') ? 'selected' : ''; ?>>Delivered</option>
                                                            <option value="cancelled" <?php echo ($order['status'] == 'cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                                                        </select>
                                                    </form>
                                                </td>
                                                <td>
                                                    <button class="expand-btn" onclick="toggleDetails(<?php echo $index; ?>)">
                                                        <i class="fas fa-chevron-down"></i> Details
                                                    </button>
                                                </td>
                                            </tr>

                                            <!-- Details Row -->
                                            <tr class="details-row" id="details-<?php echo $index; ?>">
                                                <td colspan="10">
                                                    <div class="details-cell">
                                                        <div class="details-content">
                                                            <div class="detail-section">
                                                                <div class="detail-label">Contact Information</div>
                                                                <div class="detail-value">
                                                                    <?php echo htmlspecialchars($order['contact_number']); ?>
                                                                </div>
                                                                <div class="detail-value">
                                                                    <?php echo htmlspecialchars($order['address']); ?>
                                                                </div>
                                                            </div>

                                                            <div class="detail-section">
                                                                <div class="detail-label">Customer Loyalty Info</div>
                                                                <div class="detail-value">
                                                                    <?php if ($discount_percent > 0): ?>
                                                                        Spin Wheel Discount:
                                                                        <strong><?php echo $discount_percent; ?>%</strong>
                                                                    <?php else: ?>
                                                                        No active discount from spin wheel
                                                                    <?php endif; ?>
                                                                </div>
                                                            </div>

                                                            <div class="detail-section">
                                                                <div class="detail-label">Order Items</div>
                                                                <div class="items-list">
                                                                    <?php if (is_array($cart_items)): ?>
                                                                        <?php foreach ($cart_items as $item): ?>
                                                                            <div class="item-entry">
                                                                                <div>
                                                                                    <div class="item-name">
                                                                                        <?php echo htmlspecialchars($item['title']); ?>
                                                                                    </div>
                                                                                    <div class="item-qty">Qty:
                                                                                        <?php echo intval($item['qty']); ?>
                                                                                    </div>
                                                                                </div>
                                                                                <div class="item-price">
                                                                                    ₱<?php echo number_format(floatval(str_replace(['₱', ','], '', $item['price'])) * intval($item['qty']), 2); ?>
                                                                                </div>
                                                                            </div>
                                                                        <?php endforeach; ?>
                                                                    <?php endif; ?>
                                                                </div>
                                                            </div>

                                                            <div class="detail-section">
                                                                <div class="detail-label">Order Summary</div>
                                                                <div class="detail-value">
                                                                    Subtotal:
                                                                    ₱<?php echo number_format($order['subtotal'], 2); ?><br>
                                                                    Discount:
                                                                    -₱<?php echo number_format($order['discount_amount'], 2); ?><br>
                                                                    <strong>Total:
                                                                        ₱<?php echo number_format($order['total'], 2); ?></strong>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php else: ?>
                                <div class="no-data">
                                    <i class="fas fa-inbox"></i>
                                    <p>No transactions found</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="support-panel">
                        <h2 class="section-title">
                            <i class="fas fa-comments"></i>
                            Customer Chat Messages
                        </h2>
                        <?php if (count($chat_messages) > 0): ?>
                            <?php foreach ($chat_messages as $chat): ?>
                                <div class="chat-message-card">
                                    <div class="chat-message-header">
                                        <div>
                                            <strong><?php echo htmlspecialchars($chat['name'] ?: 'Guest'); ?></strong>
                                            <span><?php echo htmlspecialchars($chat['email'] ?? ''); ?></span>
                                            <div class="detail-value">
                                                <?php echo date('M d, Y H:i', strtotime($chat['created_at'])); ?>
                                            </div>
                                        </div>
                                        <span
                                            class="chat-status-badge chat-status-<?php echo htmlspecialchars($chat['status']); ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $chat['status'])); ?>
                                        </span>
                                    </div>
                                    <p><?php echo nl2br(htmlspecialchars($chat['message'])); ?></p>
                                    <?php if (!empty($chat['admin_reply'])): ?>
                                        <p class="chat-admin-reply"><strong>Admin Reply:</strong>
                                            <?php echo nl2br(htmlspecialchars($chat['admin_reply'])); ?></p>
                                    <?php endif; ?>
                                    <form method="post" class="chat-status-form">
                                        <input type="hidden" name="chat_id" value="<?php echo $chat['id']; ?>">
                                        <input type="hidden" name="update_chat_status" value="1">
                                        <div class="action-cell" style="gap: 10px; align-items: center; flex-wrap: wrap;">
                                            <select name="chat_status" class="status-select">
                                                <option value="new" <?php echo ($chat['status'] === 'new') ? 'selected' : ''; ?>>
                                                    New
                                                </option>
                                                <option value="in_review" <?php echo ($chat['status'] === 'in_review') ? 'selected' : ''; ?>>In Review</option>
                                                <option value="resolved" <?php echo ($chat['status'] === 'resolved') ? 'selected' : ''; ?>>Resolved</option>
                                            </select>
                                            <button type="submit" class="update-btn">Update Status</button>
                                        </div>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="no-data">
                                <i class="fas fa-comments"></i>
                                <p>No chat messages yet</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <section id="section-products" class="admin-section">
                <div class="transactions-section">
                    <h2 class="section-title"><i class="fas fa-box-open"></i> Products</h2>
                    <p>Product management is coming soon. Use this section to review and manage items, pricing, and
                        inventory.</p>
                </div>
            </section>

            <section id="section-customers" class="admin-section">
                <div class="transactions-section">
                    <h2 class="section-title"><i class="fas fa-users"></i> Customers & Messages</h2>
                    <p>Customer history, support messages and quick replies.</p>

                    <div class="admin-messages-wrap" style="display:flex; gap:18px; margin-top:18px;">
                        <div style="flex:0 0 340px;">
                            <div style="font-weight:800; margin-bottom:8px;">Messages</div>
                            <div id="admin-msg-list"
                                style="background:#fff; border-radius:12px; padding:12px; max-height:420px; overflow:auto; border:1px solid #e6eefb;">
                            </div>
                        </div>
                        <div style="flex:1;">
                            <div style="font-weight:800; margin-bottom:8px;">Conversation</div>
                            <div id="admin-msg-detail"
                                style="background:#fff; border-radius:12px; padding:16px; min-height:180px; border:1px solid #e6eefb; overflow:auto;">
                            </div>
                            <form id="admin-reply-form" style="margin-top:12px; display:flex; gap:8px;">
                                <input type="hidden" name="message_id" id="admin-reply-message-id" value="">
                                <textarea name="reply" id="admin-reply-text" placeholder="Write a reply..."
                                    style="flex:1; border-radius:10px; padding:10px; border:1px solid #dbe9ff; min-height:80px;"></textarea>
                                <button type="submit" class="btn-submit"
                                    style="align-self:flex-end; height:44px; padding:0 18px;">Reply</button>
                            </form>
                        </div>
                    </div>
                </div>
            </section>

            <section id="section-shop" class="admin-section">
                <div class="transactions-section">
                    <h2 class="section-title"><i class="fas fa-store"></i> Shop</h2>
                    <p>Shop settings and storefront controls are under development. Use this area to monitor shop status
                        and live offers.</p>
                </div>
            </section>

            <section id="section-gcash" class="admin-section">
                <div class="transactions-section">
                    <h2 class="section-title"><i class="fas fa-mobile-alt"></i> GCash Payment Verification</h2>
                    <div id="gcash-content" style="margin-top: 20px;">
                        <div id="gcash-pending-list" style="display: none;">
                            <table class="gcash-table">
                                <thead>
                                    <tr>
                                        <th>Order ID</th>
                                        <th>Customer</th>
                                        <th>Amount</th>
                                        <th>Date</th>
                                        <th>Receipt</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody id="gcash-tbody">
                                </tbody>
                            </table>
                        </div>
                        <div id="gcash-no-pending" style="display: none; text-align: center; padding: 40px;">
                            <i class="fas fa-check-circle"
                                style="font-size: 48px; color: #27ae60; margin-bottom: 15px;"></i>
                            <p style="font-size: 18px; color: #7f8c8d;">No pending GCash payments for verification</p>
                        </div>
                        <div id="gcash-loading" style="text-align: center; padding: 40px;">
                            <i class="fas fa-spinner fa-spin"
                                style="font-size: 32px; color: #ff6b6b; margin-bottom: 15px;"></i>
                            <p>Loading pending payments...</p>
                        </div>
                    </div>
                </div>

                <!-- GCash Verification Modal -->
                <div id="gcash-modal"
                    style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
                    <div
                        style="background: white; border-radius: 8px; padding: 30px; max-width: 600px; width: 90%; max-height: 80vh; overflow-y: auto;">
                        <h3 style="margin-bottom: 20px;">Verify GCash Payment</h3>
                        <div id="gcash-modal-content">
                            <div style="margin-bottom: 20px;">
                                <label style="display: block; margin-bottom: 10px; font-weight: bold;">Payment
                                    Receipt:</label>
                                <img id="gcash-receipt-img" src="" alt="Payment Receipt"
                                    style="max-width: 100%; max-height: 400px; border: 1px solid #ddd; border-radius: 5px;">
                            </div>
                            <div style="margin-bottom: 20px;">
                                <label style="display: block; margin-bottom: 10px; font-weight: bold;">Verification
                                    Notes:</label>
                                <textarea id="gcash-verify-notes"
                                    placeholder="Enter verification notes or reason for rejection..."
                                    style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-family: Arial, sans-serif; resize: vertical; height: 100px;"></textarea>
                            </div>
                            <div style="display: flex; gap: 10px;">
                                <button onclick="verifyGCashPayment(1)"
                                    style="flex: 1; padding: 10px; background: #27ae60; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold;">✓
                                    Approve</button>
                                <button onclick="verifyGCashPayment(0)"
                                    style="flex: 1; padding: 10px; background: #e74c3c; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold;">✕
                                    Reject</button>
                                <button onclick="closeGCashModal()"
                                    style="flex: 1; padding: 10px; background: #95a5a6; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold;">Cancel</button>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section id="section-income" class="admin-section">
                <div class="transactions-section">
                    <h2 class="section-title"><i class="fas fa-chart-line"></i> Income</h2>
                    <p>Revenue and payout data will be displayed here once enabled. Monitor income at a glance from this
                        section.</p>
                </div>
            </section>

            <section id="section-promote" class="admin-section">
                <div class="transactions-section">
                    <h2 class="section-title"><i class="fas fa-bullhorn"></i> Promote</h2>
                    <p>Marketing tools and promotions will be available here. Track campaigns, offers, and loyalty
                        engagement.</p>
                </div>
            </section>

            <section id="section-settings" class="admin-section">
                <div class="transactions-section">
                    <h2 class="section-title"><i class="fas fa-cog"></i> Settings</h2>
                    <p>Manage admin settings, store preferences, and security options from this settings panel.</p>
                </div>
            </section>

        </div>
    </div>

    <script>
        let currentGCashOrderId = null;

        function toggleDetails(index) {
            const detailsRow = document.getElementById('details-' + index);
            detailsRow.classList.toggle('active');
        }

        function loadGCashPendingPayments() {
            const content = document.getElementById('gcash-content');
            const loadingDiv = document.getElementById('gcash-loading');
            const noPendingDiv = document.getElementById('gcash-no-pending');
            const pendingList = document.getElementById('gcash-pending-list');

            loadingDiv.style.display = 'block';
            noPendingDiv.style.display = 'none';
            pendingList.style.display = 'none';

            fetch('admin_gcash_verify.php?action=get_pending')
                .then(response => response.json())
                .then(data => {
                    loadingDiv.style.display = 'none';

                    if (data.success && data.count > 0) {
                        const tbody = document.getElementById('gcash-tbody');
                        tbody.innerHTML = '';

                        data.payments.forEach(payment => {
                            const row = document.createElement('tr');
                            row.innerHTML = `
                                <td>#${payment.id}</td>
                                <td>
                                    <div><strong>${escapeHtml(payment.fullname)}</strong></div>
                                    <div style="font-size: 12px; color: #7f8c8d;">${escapeHtml(payment.email)}</div>
                                </td>
                                <td>₱${parseFloat(payment.total).toFixed(2)}</td>
                                <td>${new Date(payment.created_at).toLocaleDateString()}</td>
                                <td>
                                    ${payment.gcash_receipt_path ? '<i class="fas fa-check-circle" style="color: #27ae60;"></i>' : '<i class="fas fa-times-circle" style="color: #e74c3c;"></i>'}
                                </td>
                                <td>
                                    <button onclick="openGCashVerification(${payment.id}, '${escapeHtml(payment.gcash_receipt_path)}')" style="padding: 8px 15px; background: #3498db; color: white; border: none; border-radius: 4px; cursor: pointer;">Review</button>
                                </td>
                            `;
                            tbody.appendChild(row);
                        });

                        pendingList.style.display = '';
                    } else {
                        noPendingDiv.style.display = 'block';
                    }
                })
                .catch(error => {
                    console.error('Error loading GCash payments:', error);
                    loadingDiv.style.display = 'none';
                    noPendingDiv.innerHTML = '<p style="color: #e74c3c;">Error loading pending payments</p>';
                    noPendingDiv.style.display = 'block';
                });
        }

        function openGCashVerification(orderId, receiptPath) {
            currentGCashOrderId = orderId;
            const modal = document.getElementById('gcash-modal');
            const receiptImg = document.getElementById('gcash-receipt-img');
            const notesTextarea = document.getElementById('gcash-verify-notes');

            receiptImg.src = receiptPath;
            notesTextarea.value = '';
            modal.style.display = 'flex';
        }

        function closeGCashModal() {
            const modal = document.getElementById('gcash-modal');
            modal.style.display = 'none';
            currentGCashOrderId = null;
        }

        function verifyGCashPayment(verified) {
            if (!currentGCashOrderId) return;

            const notes = document.getElementById('gcash-verify-notes').value;
            if (!notes.trim() && verified === 0) {
                alert('Please enter a reason for rejection');
                return;
            }

            const formData = new FormData();
            formData.append('order_id', currentGCashOrderId);
            formData.append('verified', verified);
            formData.append('notes', notes);

            fetch('admin_gcash_verify.php?action=verify', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(data.message);
                        closeGCashModal();
                        loadGCashPendingPayments();
                    } else {
                        alert('Error: ' + (data.message || 'Unknown error'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while verifying the payment');
                });
        }

        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        document.addEventListener('DOMContentLoaded', function () {
            const sectionLinks = document.querySelectorAll('.sidebar-nav .nav-link[data-section]');
            const sections = document.querySelectorAll('.admin-section');
            const pageTitle = document.querySelector('.page-title');
            const pageSubtitle = document.querySelector('.page-subtitle');

            const sectionMeta = {
                dashboard: { title: 'Dashboard', subtitle: 'Overview of store activity' },
                products: { title: 'Products', subtitle: 'Manage inventory and menu items' },
                customers: { title: 'Customers', subtitle: 'Customer info and loyalty status' },
                shop: { title: 'Shop', subtitle: 'Storefront settings and shop controls' },
                gcash: { title: 'GCash Payment Verification', subtitle: 'Verify and approve GCash payments' },
                income: { title: 'Income', subtitle: 'Revenue and payout metrics' },
                promote: { title: 'Promote', subtitle: 'Marketing campaigns and offers' },
                settings: { title: 'Settings', subtitle: 'Admin preferences and security' }
            };

            function showAdminSection(id) {
                sections.forEach(section => {
                    section.classList.toggle('active', section.id === 'section-' + id);
                });

                // Load GCash payments when section is shown
                if (id === 'gcash') {
                    loadGCashPendingPayments();
                }
                sectionLinks.forEach(link => link.classList.toggle('active', link.dataset.section === id));

                if (sectionMeta[id]) {
                    pageTitle.textContent = sectionMeta[id].title;
                    pageSubtitle.textContent = sectionMeta[id].subtitle;
                }
            }

            sectionLinks.forEach(link => {
                link.addEventListener('click', function (event) {
                    event.preventDefault();
                    showAdminSection(this.dataset.section);
                });
            });

            // Admin messages polling and reply
            const adminList = document.getElementById('admin-msg-list');
            const adminDetail = document.getElementById('admin-msg-detail');
            const adminReplyForm = document.getElementById('admin-reply-form');
            const adminReplyId = document.getElementById('admin-reply-message-id');
            const adminReplyText = document.getElementById('admin-reply-text');

            let adminLastId = 0;
            const adminMessages = {};

            function renderAdminListItem(m) {
                const el = document.createElement('div');
                el.className = 'admin-msg-item';
                el.style.padding = '10px';
                el.style.borderBottom = '1px solid #eef6ff';
                el.style.cursor = 'pointer';
                const displayName = m.display_name || m.name || m.email || (`User #${m.user_id || 'Unknown'}`);
                const subtitle = `${m.email ? escapeHtml(m.email) + ' · ' : ''}${escapeHtml(m.created_at)}`;
                el.innerHTML = `<strong>${escapeHtml(displayName)}</strong><div style="font-size:0.85rem;color:#556;">${subtitle}</div>`;
                el.dataset.id = m.id;
                el.addEventListener('click', () => showAdminConversation(m.id));
                return el;
            }

            function showAdminConversation(id) {
                const m = adminMessages[id];
                if (!m) return;
                adminDetail.innerHTML = '';
                const displayName = m.display_name || m.name || m.email || (`User #${m.user_id || 'Unknown'}`);
                const userDiv = document.createElement('div');
                userDiv.className = 'chat-message';
                let inner = `<strong>${escapeHtml(displayName)} <span style="font-weight:600; font-size:0.8rem; color:#667">${escapeHtml(m.created_at)}</span></strong><p style="margin-top:6px">${escapeHtml(m.message)}</p>`;
                if (m.email && m.email !== m.display_name) {
                    inner += `<div style="font-size:0.85rem; color:#556; margin-top:8px;">${escapeHtml(m.email)}</div>`;
                }
                userDiv.innerHTML = inner;
                adminDetail.appendChild(userDiv);
                if (m.admin_reply) {
                    const rep = document.createElement('div');
                    rep.style.marginTop = '10px';
                    rep.style.padding = '10px';
                    rep.style.background = '#eef8ff';
                    rep.style.borderRadius = '10px';
                    rep.innerHTML = `<strong>Reply</strong><p style="margin-top:6px">${escapeHtml(m.admin_reply)}</p>`;
                    adminDetail.appendChild(rep);
                }
                adminReplyId.value = m.id;
                adminReplyText.value = '';
            }

            function pollAdminMessages() {
                const fd = new FormData();
                fd.append('action', 'fetch_all');
                fd.append('last_id', adminLastId);
                fetch('chat_handler.php', { method: 'POST', body: fd })
                    .then(r => r.json())
                    .then(data => {
                        if (data.success && Array.isArray(data.messages)) {
                            data.messages.forEach(m => {
                                adminMessages[m.id] = m;
                                adminLastId = Math.max(adminLastId, parseInt(m.id));
                                const item = renderAdminListItem(m);
                                adminList.appendChild(item);
                            });
                        }
                    })
                    .catch(err => console.error('Admin poll error', err));
            }

            if (adminList) {
                pollAdminMessages();
                setInterval(pollAdminMessages, 3000);
            }

            if (adminReplyForm) {
                adminReplyForm.addEventListener('submit', function (e) {
                    e.preventDefault();
                    const id = adminReplyId.value;
                    const reply = adminReplyText.value.trim();
                    if (!id || !reply) return alert('Select a message and write a reply.');
                    const fd = new FormData();
                    fd.append('action', 'reply');
                    fd.append('message_id', id);
                    fd.append('reply', reply);
                    fetch('chat_handler.php', { method: 'POST', body: fd })
                        .then(r => r.json())
                        .then(data => {
                            if (data.success) {
                                // update local message and refresh detail
                                if (adminMessages[id]) {
                                    adminMessages[id].admin_reply = reply;
                                }
                                showAdminConversation(id);
                                adminReplyText.value = '';
                            } else {
                                alert('Reply failed: ' + (data.message || 'Unknown'));
                            }
                        })
                        .catch(err => {
                            console.error(err);
                            alert('Failed to send reply.');
                        });
                });
            }
        });
    </script>
</body>

</html>