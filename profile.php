<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$message = '';

// Fetch or create loyalty data
$stmt = $conn->prepare("SELECT stamps, discount_percent, last_spin FROM loyalty WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($stamps, $discount_percent, $last_spin);
if ($stmt->fetch()) {
    $stamps = $stamps ?? 0;
    $discount_percent = $discount_percent ?? 0;
} else {
    // Insert new loyalty record
    $stmt->close();
    $stmt = $conn->prepare("INSERT INTO loyalty (user_id, stamps, discount_percent) VALUES (?, 0, 0)");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stamps = 0;
    $discount_percent = 0;
    $last_spin = null;
}
$stmt->close();

// Check if can spin
$can_spin = true;
if ($last_spin) {
    $last_spin_time = strtotime($last_spin);
    $current_time = time();
    $diff_hours = ($current_time - $last_spin_time) / 3600;
    if ($diff_hours < 24) {
        $can_spin = false;
        $hours_left = ceil(24 - $diff_hours);
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['spin'])) {
        // Handle spin
        if ($can_spin) {
            // Random result: 1-3 stamps or 10% discount
            $results = ['1 Stamp', '2 Stamps', 'Discount 10%', '3 Stamps'];
            $result = $results[array_rand($results)];
            if (strpos($result, 'Stamp') !== false) {
                $add_stamps = (int) filter_var($result, FILTER_SANITIZE_NUMBER_INT);
                $stmt = $conn->prepare("UPDATE loyalty SET stamps = stamps + ?, last_spin = NOW() WHERE user_id = ?");
                $stmt->bind_param("ii", $add_stamps, $user_id);
                $stmt->execute();
                $stamps += $add_stamps;
                $message = "Congratulations! You won $result. Total stamps: $stamps";
            } elseif (strpos($result, '%') !== false) {
                $discount = (int) filter_var($result, FILTER_SANITIZE_NUMBER_INT);
                $stmt = $conn->prepare("UPDATE loyalty SET discount_percent = ?, last_spin = NOW() WHERE user_id = ?");
                $stmt->bind_param("ii", $discount, $user_id);
                $stmt->execute();
                $discount_percent = $discount;
                $message = "Congratulations! You won $result. A $discount% discount will apply at checkout.";
            } else {
                $stmt = $conn->prepare("UPDATE loyalty SET last_spin = NOW() WHERE user_id = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $message = "Congratulations! You won $result.";
            }
            $can_spin = false;
            $last_spin = date('Y-m-d H:i:s');
        } else {
            $message = "You can spin again in $hours_left hours.";
        }
        $stmt->close();
    } else {
        // Handle profile update
        $name = trim($_POST['name']);
        $contact_number = trim($_POST['contact_number']);
        $address = trim($_POST['address']);

        $stmt = $conn->prepare("UPDATE users SET name = ?, contact_number = ?, address = ? WHERE id = ?");
        $stmt->bind_param("sssi", $name, $contact_number, $address, $user_id);

        if ($stmt->execute()) {
            $message = "Profile updated successfully!";
            $_SESSION['username'] = $name ?: $_SESSION['username']; // Update session if name changed
        } else {
            $message = "Error updating profile.";
        }
        $stmt->close();
    }
}

// Fetch current user data
$stmt = $conn->prepare("SELECT username, email, name, contact_number, address, created_at FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($username, $email, $name, $contact_number, $address, $created_at);
$stmt->fetch();
$stmt->close();

$joined_year = $created_at ? date('Y', strtotime($created_at)) : 'N/A';
$stamps_needed = max(0, 8 - $stamps);
$spin_status = $can_spin ? 'Ready to spin' : 'Next spin in ' . ($hours_left ?? 24) . 'h';

// Fetch orders for order history
$order_count = 0;
$orders = [];
$stmt = $conn->prepare("SELECT id, cart_items, total, created_at, status FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($order_id, $cart_items_json, $order_total, $order_created, $order_status);
while ($stmt->fetch()) {
    $cart_items = json_decode($cart_items_json, true);
    if (!is_array($cart_items)) {
        $cart_items = [];
    }
    $items = [];
    foreach ($cart_items as $item) {
        $items[] = [
            'title' => htmlspecialchars($item['title'] ?? 'Item'),
            'qty' => intval($item['qty'] ?? 1)
        ];
    }
    $orders[] = [
        'code' => sprintf('PO-%s-%04d', date('Ymd', strtotime($order_created)), $order_id),
        'created_at' => $order_created,
        'total' => $order_total,
        'status' => $order_status,
        'items' => $items
    ];
}
$order_count = count($orders);
$stmt->close();
$conn->close();

$spin_status = $can_spin ? 'Ready to spin' : 'Next spin in ' . ($hours_left ?? 24) . 'h';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - MallowBites</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            background: linear-gradient(180deg, #eef6fb 0%, #f7fbff 100%);
            min-height: 100vh;
            margin: 0;
            font-family: 'Roboto', sans-serif;
            color: #102a43;
        }

        .profile-container {
            max-width: 1100px;
            margin: 40px auto;
            padding: 24px;
        }

        .profile-header {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 28px;
        }

        .profile-title {
            font-size: 2.6rem;
            font-weight: 900;
            margin: 0;
            letter-spacing: -0.04em;
        }

        .profile-subtitle {
            color: #556b78;
            margin-top: 10px;
            font-size: 1rem;
            max-width: 620px;
            line-height: 1.6;
        }

        .profile-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 24px;
        }

        .profile-card,
        .profile-form-card,
        .loyalty-panel {
            background: #ffffff;
            border-radius: 28px;
            box-shadow: 0 24px 68px rgba(15, 23, 42, 0.09);
            border: 1px solid rgba(15, 23, 42, 0.06);
            padding: 28px;
        }

        .profile-card-header,
        .loyalty-panel-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            margin-bottom: 24px;
        }

        .profile-avatar {
            width: 76px;
            height: 76px;
            border-radius: 24px;
            display: grid;
            place-items: center;
            font-size: 2rem;
            font-weight: 900;
            color: #ffffff;
            background: linear-gradient(135deg, #2b8dd4 0%, #47c8ff 100%);
            box-shadow: 0 18px 42px rgba(43, 142, 204, 0.2);
        }

        .profile-card-header h1,
        .loyalty-panel-header h2 {
            margin: 0;
            font-size: 1.35rem;
            font-weight: 800;
            letter-spacing: -0.03em;
        }

        .profile-card-header p,
        .loyalty-panel-header p {
            margin: 6px 0 0;
            color: #617d91;
            line-height: 1.6;
        }

        .profile-metrics {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .metric-box {
            padding: 18px 20px;
            border-radius: 20px;
            background: #f4f8ff;
            border: 1px solid #d8e9f7;
            text-align: left;
        }

        .metric-box span {
            display: block;
            color: #6b7f92;
            font-size: 0.95rem;
            margin-bottom: 8px;
        }

        .metric-box strong {
            display: block;
            font-size: 1.35rem;
            color: #102a43;
        }

        .section-heading {
            font-size: 1.15rem;
            font-weight: 800;
            margin-bottom: 18px;
            color: #102a43;
        }

        .profile-form {
            display: grid;
            gap: 18px;
        }

        .form-label {
            font-size: 0.95rem;
            color: #445669;
            letter-spacing: 0.02em;
        }

        .profile-input {
            width: 100%;
            padding: 16px 18px;
            border-radius: 18px;
            border: 1px solid rgba(79, 136, 206, 0.25);
            background: #f6f9ff;
            color: #102a43;
            font-size: 1rem;
            outline: none;
            transition: border-color 0.2s, background-color 0.2s, box-shadow 0.2s;
        }

        .profile-input:focus {
            border-color: #3b8ee8;
            background: #ffffff;
            box-shadow: 0 0 0 4px rgba(59, 142, 232, 0.08);
        }

        .profile-input[disabled] {
            background: #f0f4fb;
            border-color: #d9e6f4;
            color: #6b7d8b;
            cursor: not-allowed;
        }

        .profile-textarea {
            min-height: 110px;
            resize: vertical;
        }

        .profile-info {
            display: grid;
            gap: 14px;
        }

        .profile-info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 18px;
            border-radius: 20px;
            background: #f7faff;
            border: 1px solid #dbeaf8;
            color: #102a43;
            font-size: 0.97rem;
        }

        .profile-info-item span {
            color: #5f7184;
        }

        .button-row {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
            justify-content: flex-start;
        }

        .profile-btn,
        .edit-btn,
        .secondary-btn {
            border: none;
            border-radius: 999px;
            cursor: pointer;
            font-weight: 700;
            padding: 14px 24px;
            transition: transform 0.2s, background-color 0.2s, box-shadow 0.2s;
            min-width: 160px;
            text-align: center;
        }

        .profile-btn {
            background: #1d6ed2;
            color: #ffffff;
            box-shadow: 0 12px 28px rgba(29, 110, 210, 0.18);
        }

        .profile-btn:hover {
            background: #165aab;
            transform: translateY(-1px);
        }

        .edit-btn {
            background: #ffffff;
            color: #1d6ed2;
            border: 1px solid #1d6ed2;
            min-width: auto;
        }

        .edit-btn:hover {
            background: #eef4ff;
        }

        .secondary-btn {
            background: transparent;
            color: #4a90e2;
            text-decoration: underline;
            padding: 0;
            min-width: auto;
        }

        .secondary-btn:hover {
            color: #155193;
        }

        .message {
            color: #1f7a41;
            background: #ebf7ed;
            border: 1px solid #c1eac1;
            border-radius: 18px;
            padding: 16px 20px;
            margin-bottom: 18px;
        }

        .loyalty-card-profile {
            margin-top: 26px;
        }

        .loyalty-card {
            border-radius: 28px;
            overflow: hidden;
            border: 1px solid rgba(31, 58, 82, 0.08);
            background: linear-gradient(135deg, #0f5ea8 0%, #70c6ff 100%);
            padding: 18px;
        }

        .loyalty-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 16px;
            border-radius: 999px;
            color: #ffffff;
            background: rgba(12, 92, 143, 0.95);
            font-weight: 700;
            font-size: 0.95rem;
        }

        .loyalty-actions {
            justify-content: space-between;
            margin-top: 20px;
        }

        .loyalty-spin-btn {
            min-width: 220px;
        }

        .support-chat-panel {
            margin-top: 24px;
            padding: 0;
            overflow: hidden;
            border-radius: 24px;
            box-shadow: 0 20px 45px rgba(15, 35, 70, 0.08);
        }

        .support-chat-panel .chat-header {
            border-radius: 24px 24px 0 0;
            padding: 22px 24px;
            background: linear-gradient(135deg, #3b82f6 0%, #0f4c92 100%);
            color: #fff;
        }

        .support-chat-panel .chat-header strong {
            display: block;
            font-size: 1.1rem;
            line-height: 1.35;
            margin-bottom: 6px;
        }

        .support-chat-panel .chat-header span {
            font-size: 0.95rem;
            color: rgba(255, 255, 255, 0.88);
        }

        .support-chat-panel .chat-body {
            background: #eef4ff;
            padding: 20px;
            max-height: 320px;
            overflow-y: auto;
        }

        .support-chat-panel .chat-messages {
            display: grid;
            gap: 14px;
        }

        .support-chat-panel .chat-empty {
            color: #5c7ca6;
            font-size: 0.95rem;
            text-align: center;
            padding: 42px 0;
        }

        .support-chat-panel .chat-message {
            background: #ffffff;
            border: 1px solid #dbe4f4;
            border-radius: 22px;
            box-shadow: 0 10px 22px rgba(15, 35, 70, 0.05);
            padding: 18px 20px;
            overflow-wrap: break-word;
        }

        .support-chat-panel .chat-message strong {
            display: block;
            margin-bottom: 10px;
            font-size: 0.95rem;
            color: #0f3c6d;
        }

        .support-chat-panel .chat-message p {
            margin: 0;
            color: #1f334b;
            line-height: 1.65;
        }

        .support-chat-panel .chat-message .admin-reply {
            margin-top: 14px;
            padding: 14px 16px;
            background: #f1f7ff;
            border: 1px solid #dbe4f4;
            border-radius: 18px;
        }

        .support-chat-panel .chat-message .admin-reply strong {
            display: block;
            margin-bottom: 8px;
            font-size: 0.92rem;
            color: #0f4c92;
        }

        .support-chat-panel .chat-form {
            border-top: 1px solid #e5e7eb;
            border-radius: 0 0 24px 24px;
            margin: 0;
            padding: 18px 22px 22px;
            background: #ffffff;
        }

        .support-chat-panel .chat-textarea {
            width: 100%;
            height: 110px;
            border-radius: 18px;
            border: 1px solid rgba(79, 136, 206, 0.25);
            padding: 16px 18px;
            font-size: 1rem;
            resize: vertical;
            background: #f6f9ff;
            outline: none;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .support-chat-panel .chat-textarea:focus {
            border-color: #3b8ee8;
            background: #ffffff;
            box-shadow: 0 0 0 4px rgba(59, 142, 232, 0.08);
        }

        .support-chat-panel .chat-send-btn {
            width: 100%;
            border: none;
            border-radius: 18px;
            background: #0f4c92;
            color: #ffffff;
            font-weight: 700;
            padding: 16px 20px;
            cursor: pointer;
            transition: transform 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
        }

        .support-chat-panel .chat-send-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 12px 28px rgba(15, 35, 70, 0.16);
            background: #06396c;
        }

        @media (max-width: 920px) {
            .profile-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 640px) {
            .profile-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .button-row,
            .loyalty-actions {
                justify-content: stretch;
            }

            .profile-btn,
            .edit-btn,
            .secondary-btn {
                width: 100%;
            }
        }
    </style>
</head>

<body>
    <nav class="navbar">
        <div class="nav-content">
            <ul class="nav-links nav-left">
                <li><a href="index.php" class="nav-tab">Home</a></li>
                <li><a href="index.php#tab-shop" class="nav-tab">Shop</a></li>
            </ul>
            <div class="logo-center">
                <a href="index.php">
                    <img src="assets/Logo.jpg" alt="Mallow Bites Logo" class="logo-img-center">
                </a>
            </div>
            <ul class="nav-links nav-right">
                <li><a href="index.php#tab-contact" class="nav-tab">Contact us</a></li>
                <li>
                    <a href="profile.php" class="nav-tab user-icon" title="Profile"
                        style="background:none;border:0;padding:0;display:inline-flex;align-items:center;justify-content:center;">
                        <svg width="28" height="28" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="32" cy="32" r="32" fill="#7fd3f7" />
                            <circle cx="32" cy="26" r="12" fill="#fff" />
                            <ellipse cx="32" cy="48" rx="16" ry="10" fill="#fff" />
                            <circle cx="32" cy="26" r="10" fill="#2bb6e6" />
                            <ellipse cx="32" cy="48" rx="14" ry="8" fill="#2bb6e6" />
                        </svg>
                    </a>
                </li>
                <li>
                    <a href="index.php#cart" class="cart-icon">
                        <img src="assets/cart.png" alt="Cart" class="cart-img-navbar">
                        <span class="cart-badge">0</span>
                    </a>
                </li>
            </ul>
        </div>
    </nav>

    <div class="profile-page-wrapper">
        <?php if ($message): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>

        <div class="profile-account-layout">
            <aside class="profile-account-sidebar">
                <div class="profile-user-card">
                    <div class="profile-avatar">
                        <?php echo htmlspecialchars(strtoupper(substr($name ?: $username, 0, 1))); ?>
                    </div>
                    <div class="profile-user-meta">
                        <span class="profile-greeting">Welcome back,</span>
                        <h2><?php echo htmlspecialchars($name ?: $username); ?></h2>
                        <div class="profile-user-email"><?php echo htmlspecialchars($email); ?></div>
                        <div class="profile-user-status">Joined <?php echo htmlspecialchars($joined_year); ?></div>
                    </div>
                </div>

                <div class="profile-sidebar-summary">
                    <div class="profile-summary-stat">
                        <span>Next reward</span>
                        <strong><?php echo $stamps_needed; ?> stamps</strong>
                    </div>
                    <div class="profile-summary-stat">
                        <span>Discount level</span>
                        <strong><?php echo intval($discount_percent); ?>%</strong>
                    </div>
                </div>

                <nav class="profile-nav">
                    <button type="button" class="profile-nav-item active" data-section="overview">Account
                        overview</button>
                    <button type="button" class="profile-nav-item" data-section="history">Order history</button>
                    <button type="button" class="profile-nav-item" data-section="settings">Settings</button>
                </nav>

                <a href="logout.php" class="profile-logout-btn">Logout</a>
            </aside>

            <main class="profile-account-main">
                <section id="overview-section" class="profile-section">
                    <div class="profile-account-header">
                        <div>
                            <span class="profile-section-label">MY ACCOUNT</span>
                            <h1>Account overview</h1>
                        </div>
                    </div>

                    <div class="profile-summary-grid">
                        <div class="summary-card">
                            <span>Orders</span>
                            <strong><?php echo intval($order_count); ?></strong>
                        </div>
                        <div class="summary-card">
                            <span>Loyalty stamps</span>
                            <strong><?php echo intval($stamps); ?></strong>
                        </div>
                        <div class="summary-card">
                            <span>Discount</span>
                            <strong><?php echo intval($discount_percent); ?>%</strong>
                        </div>
                        <div class="summary-card">
                            <span>Next reward</span>
                            <strong><?php echo $stamps_needed; ?> stamps</strong>
                        </div>
                    </div>

                    <div class="profile-panel loyalty-panel">
                        <div class="profile-panel-header">
                            <div>
                                <h2>Loyalty card</h2>
                                <p class="profile-panel-subtitle">Spin-style rewards with stamp tracking, just like the
                                    loyalty wheel.</p>
                            </div>
                            <form method="post">
                                <button type="submit" name="spin" class="btn-secondary" <?php echo !$can_spin ? 'disabled' : ''; ?>>
                                    <?php echo $can_spin ? 'Spin to win' : 'Next spin in ' . ($hours_left ?? 24) . 'h'; ?>
                                </button>
                            </form>
                        </div>

                        <div class="loyalty-card-section loyalty-card-profile">
                            <canvas id="loyalty-card-canvas" width="520" height="280"></canvas>
                        </div>

                        <div class="loyalty-note">Collect stamps to complete the card and unlock new MallowBites
                            rewards. The more you buy, the sweeter the prize.</div>
                    </div>

                    <div class="profile-panel support-chat-panel">
                        <div class="chat-header">
                            <div>
                                <strong>Chat with Support</strong>
                                <span>Send a message to admin and view replies right here.</span>
                            </div>
                        </div>
                        <div class="chat-body">
                            <div class="chat-messages" id="profile-chat-messages">
                                <div class="chat-empty">No messages yet. Send a message and the admin reply will show
                                    below.</div>
                            </div>
                        </div>
                        <form class="chat-form" id="profile-chat-form">
                            <textarea name="message" placeholder="Write your message..." required
                                class="chat-textarea"></textarea>
                            <button type="submit" class="chat-send-btn">Send Message</button>
                        </form>
                    </div>
                </section>

                <section id="history-section" class="profile-section" style="display:none;">
                    <div class="profile-account-header">
                        <div>
                            <span class="profile-section-label">ORDER HISTORY</span>
                            <h1>Your recent purchases</h1>
                        </div>
                    </div>

                    <div class="profile-panel order-history-panel">
                        <div class="profile-panel-header">
                            <div>
                                <h2>Order history</h2>
                                <p class="profile-panel-subtitle">Recent purchases with order codes and item details.
                                </p>
                            </div>
                        </div>
                        <div class="order-history-list">
                            <?php if (empty($orders)): ?>
                                <div class="order-history-card">
                                    <div class="history-meta">
                                        <span class="order-date">No orders yet</span>
                                    </div>
                                    <div class="item-text">You haven't placed any orders yet. Start shopping to see them
                                        here.</div>
                                </div>
                            <?php else: ?>
                                <?php foreach ($orders as $order): ?>
                                    <div class="order-history-card">
                                        <div class="history-meta">
                                            <span class="order-code"><?php echo htmlspecialchars($order['code']); ?></span>
                                            <span
                                                class="order-date"><?php echo date('F j, Y', strtotime($order['created_at'])); ?></span>
                                            <span class="order-total">Total
                                                ₱<?php echo number_format($order['total'], 2); ?></span>
                                        </div>
                                        <ul class="order-items">
                                            <?php foreach ($order['items'] as $item): ?>
                                                <li><span class="item-code">•</span><span
                                                        class="item-text"><?php echo htmlspecialchars($item['title']); ?>
                                                        ×<?php echo intval($item['qty']); ?></span></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </section>

                <section id="settings-section" class="profile-section" style="display:none;">
                    <div class="profile-account-header">
                        <div>
                            <span class="profile-section-label">SETTINGS</span>
                            <h1>Manage your profile</h1>
                        </div>
                    </div>

                    <div class="profile-panel settings-panel">
                        <form method="post" class="profile-form">
                            <input type="hidden" name="profile_update" value="1">
                            <label class="form-label" for="name">Full name</label>
                            <input type="text" id="name" name="name" class="profile-input" placeholder="Full Name"
                                value="<?php echo htmlspecialchars($name); ?>" required>

                            <label class="form-label" for="contact_number">Contact number</label>
                            <input type="text" id="contact_number" name="contact_number" class="profile-input"
                                placeholder="Contact Number" value="<?php echo htmlspecialchars($contact_number); ?>">

                            <label class="form-label" for="address">Delivery address</label>
                            <textarea id="address" name="address" class="profile-input profile-textarea"
                                placeholder="Address" rows="4"><?php echo htmlspecialchars($address); ?></textarea>

                            <div class="button-row">
                                <button type="submit" class="btn-secondary">Save changes</button>
                            </div>
                        </form>
                    </div>
                </section>
            </main>
        </div>
    </div>

    <script>
        const profileNavItems = document.querySelectorAll('.profile-nav-item');
        const profileSections = {
            overview: document.getElementById('overview-section'),
            history: document.getElementById('history-section'),
            settings: document.getElementById('settings-section')
        };

        function showProfileSection(section) {
            Object.keys(profileSections).forEach(key => {
                const sectionElement = profileSections[key];
                if (!sectionElement) return;
                sectionElement.style.display = key === section ? 'block' : 'none';
            });
            profileNavItems.forEach(item => {
                item.classList.toggle('active', item.dataset.section === section);
            });
        }

        profileNavItems.forEach(item => {
            item.addEventListener('click', () => {
                const section = item.dataset.section;
                if (section) {
                    showProfileSection(section);
                }
            });
        });

        function createChatBubble(message) {
            const bubble = document.createElement('div');
            bubble.className = 'chat-message';
            bubble.dataset.messageId = message.id;
            const when = new Date(message.created_at).toLocaleString();
            let inner = `<strong>${message.name || message.email || 'You'} <span style="font-weight:600; font-size:0.8rem; color:#667">${when}</span></strong>`;
            inner += `<p style="margin-top:10px; white-space:pre-wrap">${message.message.replace(/\n/g, '<br>')}</p>`;
            if (message.admin_reply) {
                inner += `<div class="admin-reply"><strong>Admin Reply</strong><p style="margin:6px 0 0 0">${message.admin_reply.replace(/\n/g, '<br>')}</p></div>`;
            }
            bubble.innerHTML = inner;
            return bubble;
        }

        const profileChatMessages = document.getElementById('profile-chat-messages');
        const profileChatForm = document.getElementById('profile-chat-form');
        let profileLastMessageId = 0;

        function renderProfileChat(messages) {
            if (!profileChatMessages) return;
            messages.forEach(m => {
                profileLastMessageId = Math.max(profileLastMessageId, parseInt(m.id, 10));
                const existing = profileChatMessages.querySelector('[data-message-id="' + m.id + '"]');
                if (existing) {
                    if (m.admin_reply && !existing.innerHTML.includes(m.admin_reply)) {
                        const replyBlock = document.createElement('div');
                        replyBlock.style.marginTop = '8px';
                        replyBlock.style.padding = '12px';
                        replyBlock.style.background = '#eef8ff';
                        replyBlock.style.borderRadius = '14px';
                        replyBlock.innerHTML = `<strong>Admin Reply</strong><p style="margin:6px 0 0 0">${m.admin_reply.replace(/\n/g, '<br>')}</p>`;
                        existing.appendChild(replyBlock);
                    }
                    return;
                }
                if (profileChatMessages.firstChild && profileChatMessages.firstChild.classList.contains('chat-empty')) {
                    profileChatMessages.innerHTML = '';
                }
                profileChatMessages.appendChild(createChatBubble(m));
            });
            profileChatMessages.scrollTop = profileChatMessages.scrollHeight;
        }

        function fetchProfileChat() {
            const fd = new FormData();
            fd.append('action', 'fetch');
            fd.append('last_id', profileLastMessageId);
            fetch('chat_handler.php', {
                method: 'POST',
                body: fd
            })
                .then(r => r.json())
                .then(data => {
                    if (data.success && Array.isArray(data.messages)) {
                        renderProfileChat(data.messages);
                    }
                })
                .catch(() => {
                    // ignore errors
                });
        }

        if (profileChatForm) {
            profileChatForm.addEventListener('submit', function (event) {
                event.preventDefault();
                const textarea = profileChatForm.querySelector('[name="message"]');
                if (!textarea.value.trim()) return;
                const formData = new FormData(profileChatForm);
                formData.append('action', 'send');
                profileChatForm.querySelector('.chat-send-btn').disabled = true;
                fetch('chat_handler.php', {
                    method: 'POST',
                    body: formData
                })
                    .then(response => response.json())
                    .then(data => {
                        profileChatForm.querySelector('.chat-send-btn').disabled = false;
                        if (data.success) {
                            textarea.value = '';
                            fetchProfileChat();
                        }
                    })
                    .catch(() => {
                        profileChatForm.querySelector('.chat-send-btn').disabled = false;
                    });
            });
        }

        showProfileSection('overview');

        document.addEventListener('DOMContentLoaded', function () {
            fetchProfileChat();
            setInterval(fetchProfileChat, 5000);
            const stampCount = <?php echo intval($stamps); ?>;
            drawLoyaltyCard('loyalty-card-canvas', stampCount, <?php echo isset($discount_percent) ? intval($discount_percent) : 0; ?>);
        });

        function drawLoyaltyCard(canvasId, stamps, discountPercent = 0) {
            const canvas = document.getElementById(canvasId);
            if (!canvas) return;
            const ctx = canvas.getContext('2d');
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            const bgImage = new Image();
            bgImage.src = 'assets/LoyaltyCard.jpg';
            bgImage.onload = function () {
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                ctx.drawImage(bgImage, 0, 0, canvas.width, canvas.height);
                drawStampOverlay(ctx, canvas.width, canvas.height, stamps, discountPercent);
            };
            if (bgImage.complete) {
                ctx.drawImage(bgImage, 0, 0, canvas.width, canvas.height);
                drawStampOverlay(ctx, canvas.width, canvas.height, stamps, discountPercent);
            }
        }

        function drawStampOverlay(ctx, width, height, stamps, discountPercent) {
            const maxStamps = 8;
            const filledStamps = Math.min(Math.max(stamps, 0), maxStamps);
            const circleRadius = 14;
            const gap = 18;
            const startX = 42;
            const startY = 105;
            const positions = [];
            for (let row = 0; row < 2; row++) {
                for (let col = 0; col < 4; col++) {
                    positions.push({
                        x: startX + col * (circleRadius * 2 + gap),
                        y: startY + row * 52
                    });
                }
            }
            positions.forEach((pos, index) => {
                ctx.beginPath();
                ctx.arc(pos.x, pos.y, circleRadius, 0, Math.PI * 2);
                ctx.strokeStyle = 'rgba(255,255,255,0.95)';
                ctx.lineWidth = 3;
                ctx.stroke();
                if (index < filledStamps) {
                    ctx.fillStyle = 'rgba(255,209,102,0.97)';
                    ctx.fill();
                    ctx.fillStyle = '#0a5fa8';
                    ctx.font = 'bold 14px Arial';
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';
                    ctx.fillText('✓', pos.x, pos.y + 1);
                }
            });
            ctx.fillStyle = '#ffffff';
            ctx.font = 'bold 16px Arial';
            ctx.textAlign = 'left';
            ctx.fillText(`Stamps: ${filledStamps}/${maxStamps}`, 26, 32);
            if (discountPercent > 0) {
                ctx.fillStyle = '#ffffff';
                ctx.font = 'bold 16px Arial';
                ctx.textAlign = 'left';
                ctx.fillText(`Discount: ${discountPercent}%`, 26, 52);
            }
        }
    </script>
</body>

</html>