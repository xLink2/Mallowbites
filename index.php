<?php
session_start();
include 'config.php';

$user_logged_in = isset($_SESSION['user_id']);
$user_id = $user_logged_in ? $_SESSION['user_id'] : null;
$message = '';
$order_count = 0;
$orders = [];
$joined_year = 'N/A';
$name = '';
$email = '';
$contact_number = '';
$address = '';
$username = '';
$stamps = 0;
$discount_percent = 0;
$last_spin = null;
$can_spin = true;
$hours_left = 24;
$seconds_left = 0;

function safe_prepare($sql)
{
    global $conn, $host, $user, $password, $database;

    if (!isset($conn) || !$conn->ping()) {
        $conn = mysqli_connect($host, $user, $password, $database);
        if (!$conn) {
            die('Database connection failed: ' . mysqli_connect_error());
        }
    }

    $stmt = $conn->prepare($sql);
    if (!$stmt && in_array($conn->errno, [2006, 2013], true)) {
        $conn = mysqli_connect($host, $user, $password, $database);
        if (!$conn) {
            die('Database reconnect failed: ' . mysqli_connect_error());
        }
        $stmt = $conn->prepare($sql);
    }

    if (!$stmt) {
        die('Database prepare failed: ' . $conn->error);
    }

    return $stmt;
}

if ($user_logged_in) {
    // Fetch loyalty data
    $stmt = safe_prepare("SELECT stamps, discount_percent, last_spin FROM loyalty WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($stamps, $discount_percent, $last_spin);
    if ($stmt->fetch()) {
        $stamps = $stamps ?? 0;
    } else {
        $stmt->close();
        $stmt = safe_prepare("INSERT INTO loyalty (user_id, stamps, discount_percent) VALUES (?, 0, 0)");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stamps = 0;
        $discount_percent = 0;
        $last_spin = null;
    }
    $stmt->close();

    // Check if can spin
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
        }
    }

    // Fetch basic user profile data for in-page profile tab
    $username = '';
    $email = '';
    $name = '';
    $contact_number = '';
    $address = '';
    $created_at = null;
    $stmt = safe_prepare("SELECT username, email, name, contact_number, address, created_at FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($username, $email, $name, $contact_number, $address, $created_at);
    $stmt->fetch();
    $stmt->close();

    $joined_year = $created_at ? date('Y', strtotime($created_at)) : 'N/A';
    $order_count = 0;
    $orders = [];
    $stmt = safe_prepare("SELECT id, cart_items, total, created_at, status FROM orders WHERE user_id = ? ORDER BY created_at DESC");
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
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['spin_result']) && $user_logged_in) {
    if ($can_spin) {
        $result = trim($_POST['spin_result']);
        $allowedResults = ['1 Stamp', '2 Stamps', '10% Off', '3 Stamps'];
        if (!in_array($result, $allowedResults, true)) {
            $message = 'Invalid spin result. Please try again.';
        } else {
            if (strpos($result, 'Stamp') !== false) {
                $add_stamps = (int) filter_var($result, FILTER_SANITIZE_NUMBER_INT);
                $stmt = safe_prepare("UPDATE loyalty SET stamps = stamps + ?, last_spin = NOW() WHERE user_id = ?");
                $stmt->bind_param("ii", $add_stamps, $user_id);
                $stmt->execute();
                $stmt->close();
                $stamps += $add_stamps;
                $message = "Congratulations! You won $result. Total stamps: $stamps";
            } elseif (strpos($result, '%') !== false) {
                $discount = (int) filter_var($result, FILTER_SANITIZE_NUMBER_INT);
                $stmt = safe_prepare("UPDATE loyalty SET discount_percent = ?, last_spin = NOW() WHERE user_id = ?");
                $stmt->bind_param("ii", $discount, $user_id);
                $stmt->execute();
                $stmt->close();
                $discount_percent = $discount;
                $message = "Congratulations! You won $result. A $discount% discount will apply at checkout.";
            } else {
                $stmt = safe_prepare("UPDATE loyalty SET last_spin = NOW() WHERE user_id = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $stmt->close();
                $message = "Congratulations! You won $result.";
            }
            $can_spin = false;
            $last_spin = date('Y-m-d H:i:s');
            $seconds_left = 24 * 3600;
            $hours_left = 24;
        }
    } else {
        $message = "You can spin again in $hours_left hours.";
    }
}

// Handle profile update submitted from in-page profile form
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['profile_update']) && $user_logged_in) {
    $p_name = trim($_POST['name']);
    $p_contact = trim($_POST['contact_number']);
    $p_address = trim($_POST['address']);

    $stmt = safe_prepare("UPDATE users SET name = ?, contact_number = ?, address = ? WHERE id = ?");
    $stmt->bind_param("sssi", $p_name, $p_contact, $p_address, $user_id);
    if ($stmt->execute()) {
        $message = "Profile updated successfully!";
        $name = $p_name ?: $name;
        $contact_number = $p_contact ?: $contact_number;
        $address = $p_address ?: $address;
        if (!empty($name))
            $_SESSION['username'] = $name;
    } else {
        $message = "Error updating profile.";
    }
    $stmt->close();
}

if (isset($conn))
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
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <title>MallowBites</title>
</head>

<body>
    <!-- Login/Register Modal -->
    <div id="auth-modal" class="auth-modal" style="display:none;">
        <div class="auth-modal-content">
            <button class="auth-modal-close"
                onclick="document.getElementById('auth-modal').style.display='none'">&times;</button>
            <div id="login-form" class="auth-form">
                <div style="display:flex;justify-content:center;align-items:center;margin-bottom:18px;">
                    <svg width="48" height="48" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <circle cx="32" cy="32" r="32" fill="#7fd3f7" />
                        <circle cx="32" cy="26" r="12" fill="#fff" />
                        <ellipse cx="32" cy="48" rx="16" ry="10" fill="#fff" />
                        <circle cx="32" cy="26" r="10" fill="#2bb6e6" />
                        <ellipse cx="32" cy="48" rx="14" ry="8" fill="#2bb6e6" />
                    </svg>
                </div>
                <div class="login-title">Sign In to MallowBites</div>
                <form action="login.php" method="post">
                    <input type="text" name="username_or_email" class="login-input" placeholder="Username or Email"
                        required>
                    <input type="password" name="password" class="login-input" placeholder="Password" required>
                    <button type="submit" class="login-btn">Login</button>
                </form>
                <a href="#" class="login-link" onclick="showForgotPassword();return false;">Forgot password?</a>
                <a href="#" class="login-link" onclick="showRegister();return false;">Create an account</a>
            </div>
            <div id="register-form" class="auth-form" style="display:none;">
                <div class="login-title">Create Your Account</div>
                <form action="register.php" method="post">
                    <input type="text" name="username" class="login-input" placeholder="Username" required>
                    <input type="email" name="email" class="login-input" placeholder="Email" required>
                    <input type="password" name="password" class="login-input" placeholder="Password" required>
                    <input type="password" name="confirm_password" class="login-input" placeholder="Confirm Password"
                        required>
                    <button type="submit" class="login-btn">Register</button>
                </form>
                <a href="#" class="login-link" onclick="showLogin();return false;">Already have an account? Sign in</a>
            </div>
            <div id="forgot-form" class="auth-form" style="display:none;">
                <div class="login-title">Forgot Password</div>
                <form action="forgot-password.html" method="get">
                    <input type="email" name="email" class="login-input" placeholder="Enter your email" required>
                    <button type="submit" class="login-btn">Send Reset Link</button>
                </form>
                <a href="#" class="login-link" onclick="showLogin();return false;">Back to Sign In</a>
            </div>
        </div>
    </div>

    <!-- Loyalty Wheel Modal -->
    <div id="wheel-modal" class="wheel-modal" style="display: none;">
        <div class="wheel-modal-content">
            <span class="wheel-close">&times;</span>
            <div class="wheel-ad-grid">
                <div class="wheel-ad-copy">
                    <span class="wheel-tag">Spin the Wheel</span>
                    <h3>Spin and win sweet loyalty rewards</h3>
                    <p>Collect stamps and earn discounts every 24 hours. Your next treat is just one spin away.</p>
                    <div class="wheel-copy-footer">
                        <div class="reward-pill">Loyalty stamps</div>
                        <div class="reward-pill">Discount rewards</div>
                    </div>
                </div>
                <div class="wheel-ad-panel">
                    <div class="wheel-arrow-top"></div>
                    <div class="wheel-ad-frame">
                        <canvas id="wheel-canvas" width="340" height="340"></canvas>
                    </div>
                    <button class="spin-btn" id="spin-btn" <?php if (!$user_logged_in || !$can_spin)
                        echo 'disabled'; ?>>
                        <?php
                        if (!$user_logged_in) {
                            echo 'Login to spin';
                        } elseif (!$can_spin && isset($seconds_left) && $seconds_left > 0) {
                            $display_hours = floor($seconds_left / 3600);
                            $display_minutes = floor(($seconds_left % 3600) / 60);
                            $display_seconds = $seconds_left % 60;
                            echo sprintf('Next spin in %02d:%02d:%02d', $display_hours, $display_minutes, $display_seconds);
                        } else {
                            echo 'Spin the Wheel';
                        }
                        ?>
                    </button>
                    <div class="prize-display">
                        <p id="spin-result" class="spin-result"><?php echo htmlspecialchars($message); ?></p>
                    </div>
                    <?php if (!$user_logged_in): ?>
                        <p class="spin-result" style="margin-top:8px; color:#ffffff;">Please <a href="login.php"
                                style="color:#ffd166; text-decoration:underline;">login</a> to play.</p>
                    <?php endif; ?>
                </div>
                <div class="loyalty-card-section">
                    <canvas id="modal-loyalty-card-canvas" width="400" height="220"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Confetti Canvas -->
    <canvas id="confetti-canvas"
        style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; pointer-events: none; z-index: 999;"></canvas>

    <!-- Navigation Bar with Tabs -->
    <nav class="navbar">
        <div class="nav-content">
            <ul class="nav-links nav-left">
                <li><button type="button" class="nav-tab active" data-tab="home">Home</button></li>
                <li><button type="button" class="nav-tab" data-tab="shop">Shop</button></li>
            </ul>
            <div class="logo-center">
                <div class="logo-cloud">
                    <a href="index.php">
                        <img src="assets/Logo.jpg" alt="Mallow Bites Logo" class="logo-img-center">
                    </a>
                </div>
            </div>
            <ul class="nav-links nav-right">
                <li><button type="button" class="nav-tab" data-tab="contact">Contact us</button></li>
                <li>
                    <a href="profile.php" class="nav-tab user-icon" title="Profile"
                        style="background:none;border:0;padding:0; display:inline-flex; align-items:center; justify-content:center;">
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
                    <a href="#cart" class="cart-icon">
                        <img src="assets/cart.png" alt="Cart" class="cart-img-navbar">
                        <span class="cart-badge">0</span>
                    </a>
                </li>
            </ul>
        </div>
    </nav>

    <div class="chat-widget" id="chat-widget">
        <button class="chat-widget-toggle" id="chat-toggle" title="Chat with Support"><i
                class="fas fa-comments"></i></button>
        <div class="chat-panel" id="chat-panel">
            <div class="chat-header">
                <div>
                    <strong>Chat with Support</strong>
                    <span>Send your order or product question.</span>
                </div>
                <button class="chat-close" id="chat-close" type="button">&times;</button>
            </div>
            <div class="chat-body">
                <div class="chat-messages" id="chat-messages">
                    <div class="chat-empty">Send us a message and we&apos;ll reply soon.</div>
                </div>
            </div>
            <form class="chat-form" id="chat-form">
                <?php if (!$user_logged_in): ?>
                    <input type="text" name="name" placeholder="Your name" required class="chat-input">
                    <input type="email" name="email" placeholder="Your email" required class="chat-input">
                <?php endif; ?>
                <textarea name="message" placeholder="Write your message..." required class="chat-textarea"></textarea>
                <button type="submit" class="chat-send-btn">Send Message</button>
            </form>
        </div>
    </div>

    <!-- Tab Content Sections -->
    <section class="tab-content" id="tab-home">
        <!-- Introduction Section -->
        <div class="intro-section">
            <div class="intro-content">
                <h1 class="intro-title">Welcome to MallowBites</h1>
                <p class="intro-subtitle">Handcrafted Delights, Shared Happiness</p>
                <p class="intro-description">Discover the perfect blend of premium marshmallow treats and delightful
                    flavors. Each bite is a moment of joy, carefully crafted for those who appreciate quality and taste.
                </p>
                <button class="intro-cta" onclick="document.querySelector('[data-tab=shop]').click()">Shop Now</button>
            </div>
        </div>

        <!-- Customer Gallery Section -->
        <div class="customer-gallery-section">
            <h2 class="gallery-title">Loved by Our Community</h2>
            <div class="customer-gallery">
                <div class="customer-card">
                    <img src="assets/customers/Customer1.jpg" alt="Customer 1" class="customer-img">
                </div>
                <div class="customer-card">
                    <img src="assets/customers/Customer2.jpg" alt="Customer 2" class="customer-img">
                </div>
                <div class="customer-card">
                    <img src="assets/customers/Customer3.jpg" alt="Customer 3" class="customer-img">
                </div>
                <div class="customer-card">
                    <img src="assets/customers/Customer4.jpg" alt="Customer 4" class="customer-img">
                </div>
                <div class="customer-card">
                    <img src="assets/customers/Customer5.jpg" alt="Customer 5" class="customer-img">
                </div>
                <div class="customer-card">
                    <img src="assets/customers/Customer6.jpg" alt="Customer 6" class="customer-img">
                </div>
            </div>
        </div>

        <!-- Featured Offers Section -->
        <div class="offers-section">
            <h2 class="offers-title">Featured Offers</h2>
            <div class="portfolio-grid">
                <div class="portfolio-card">
                    <div class="portfolio-img" style="background-image:url('assets/customers/Photos1.jpg')"></div>
                    <div class="portfolio-info">
                        <div class="portfolio-title">Special Offer</div>
                        <div class="portfolio-desc">Enjoy up to <b>15% OFF</b> on select treats!<br><button
                                class="portfolio-btn">Order Now</button></div>
                    </div>
                </div>
                <div class="portfolio-card">
                    <div class="portfolio-img" style="background-image:url('assets/customers/Photos2.jpg')"></div>
                    <div class="portfolio-info">
                        <div class="portfolio-title">Special Menu</div>
                        <div class="portfolio-desc">Try our chef's new marshmallow creations.<br><button
                                class="portfolio-btn">Order Now</button></div>
                    </div>
                </div>
                <div class="portfolio-card">
                    <div class="portfolio-img" style="background-image:url('assets/customers/Photos3.jpg')"></div>
                    <div class="portfolio-info">
                        <div class="portfolio-title">New Menu</div>
                        <div class="portfolio-desc">Discover our latest flavors and seasonal sets.<br><button
                                class="portfolio-btn">See More</button></div>
                    </div>
                </div>
                <div class="portfolio-card">
                    <div class="portfolio-img" style="background-image:url('assets/customers/Photos4.jpg')"></div>
                    <div class="portfolio-info">
                        <div class="portfolio-title">Best Menu</div>
                        <div class="portfolio-desc">Our all-time customer favorites, always available.<br><button
                                class="portfolio-btn">Order Now</button></div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <section class="tab-content" id="tab-shop" style="display:none;">
        <div class="shop-section">
            <div class="search-bar-container">
                <input type="text" class="search-bar" placeholder="Search">
                <button class="search-btn">
                    <img src="assets/search.png" alt="Search" width="20" height="20">
                </button>
            </div>
            <div class="products-container">
                <div class="product-card">
                    <img src="assets/Berry.jpg" alt="Berry Biscuit" class="product-img">
                    <div class="product-info">
                        <div class="product-title">Berry Biscuit</div>
                        <div class="product-price">₱60.00</div>
                    </div>
                    <button class="add-cart-btn">&#128722;</button>
                </div>
                <div class="product-card">
                    <img src="assets/MangoG.jpg" alt="Mango Graham" class="product-img">
                    <div class="product-info">
                        <div class="product-title">Mango Graham</div>
                        <div class="product-price">₱60.00</div>
                    </div>
                    <button class="add-cart-btn">&#128722;</button>
                </div>
                <div class="product-card">
                    <img src="assets/Oreo.jpg" alt="Oreo Crumble" class="product-img">
                    <div class="product-info">
                        <div class="product-title">Oreo Crumble</div>
                        <div class="product-price">₱60.00</div>
                    </div>
                    <button class="add-cart-btn">&#128722;</button>
                </div>
                <div class="product-card">
                    <img src="assets/Rockyroad.jpg" alt="Rocky Road" class="product-img">
                    <div class="product-info">
                        <div class="product-title">Rocky Road</div>
                        <div class="product-price">₱60.00</div>
                    </div>
                    <button class="add-cart-btn">&#128722;</button>
                </div>
                <div class="product-card">
                    <img src="assets/PairPuff.jpg" alt="Pair of Puff" class="product-img">
                    <div class="product-info">
                        <div class="product-title">Pair of Puff 1</div>
                        <div class="product-price">₱60.00</div>
                    </div>
                    <button class="add-cart-btn">&#128722;</button>
                </div>
                <div class="product-card">
                    <img src="assets/2Flavor.jpg" alt="2 Flavor Pack" class="product-img">
                    <div class="product-info">
                        <div class="product-title">Pair of Puff 2</div>
                        <div class="product-price">₱60.00</div>
                    </div>
                    <button class="add-cart-btn">&#128722;</button>
                </div>
            </div>
            <div class="cloud cloud-shop"></div>
        </div>
    </section>
    <section class="tab-content" id="tab-contact" style="display:none;">
        <div class="custom-contact-section">
            <h2 class="contact-title">Contact Us</h2>
            <form class="custom-contact-form">
                <input type="text" placeholder="Your Name" required class="custom-contact-input">
                <input type="email" placeholder="Your Email" required class="custom-contact-input">
                <textarea placeholder="Your Message" required class="custom-contact-input"></textarea>
                <div class="custom-contact-actions">
                    <button type="submit" class="custom-contact-submit-btn">Submit</button>
                    <span class="custom-contact-or">or message us here</span>
                    <a href="https://www.facebook.com/MallowBitesDelight" class="custom-messenger-btn"
                        title="Message us on Messenger" target="_blank">
                        <img src="assets/Messenger.png" alt="Messenger Icon" class="custom-messenger-img">
                    </a>
                </div>
            </form>
        </div>
    </section>

    <!-- Shopping Cart Sidebar -->

    <section class="tab-content" id="tab-profile" style="display:none;">
        <div class="profile-page-wrapper">
            <div class="profile-account-layout">
                <aside class="profile-account-sidebar">
                    <div class="profile-user-card">
                        <div class="profile-avatar">
                            <?php echo strtoupper(substr($name ?: ($_SESSION['username'] ?? 'G'), 0, 1)); ?>
                        </div>
                        <div class="profile-user-meta">
                            <span class="profile-greeting">Welcome back,</span>
                            <h2><?php echo htmlspecialchars($name ?: ($_SESSION['username'] ?? 'Guest')); ?></h2>
                            <div class="profile-user-email"><?php echo htmlspecialchars($email ?? ''); ?></div>
                            <div class="profile-user-tag">Premium member</div>
                            <div class="profile-user-status">Joined
                                <?php echo htmlspecialchars($joined_year); ?>
                            </div>
                        </div>
                    </div>
                    <div class="profile-sidebar-summary">
                        <div class="profile-summary-stat">
                            <span>Next reward</span>
                            <strong><?php echo isset($stamps) ? max(0, 8 - intval($stamps)) : 8; ?> stamps</strong>
                        </div>
                        <div class="profile-summary-stat">
                            <span>Discount level</span>
                            <strong><?php echo isset($discount_percent) ? intval($discount_percent) : 0; ?>%</strong>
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
                                <strong><?php echo isset($stamps) ? intval($stamps) : 0; ?></strong>
                            </div>
                            <div class="summary-card">
                                <span>Discount</span>
                                <strong><?php echo isset($discount_percent) ? intval($discount_percent) : 0; ?>%</strong>
                            </div>
                            <div class="summary-card">
                                <span>Next reward</span>
                                <strong><?php echo isset($stamps) ? max(0, 8 - intval($stamps)) : 8; ?> stamps</strong>
                            </div>
                        </div>

                        <div class="profile-panel loyalty-panel">
                            <div class="profile-panel-header">
                                <div>
                                    <h2>Loyalty card</h2>
                                    <p class="profile-panel-subtitle">Spin-style rewards with stamp tracking, just like
                                        the
                                        loyalty wheel.</p>
                                </div>
                                <button type="button" class="btn-secondary">Spin to win</button>
                            </div>

                            <div class="loyalty-card-section loyalty-card-profile">
                                <canvas id="loyalty-card-canvas" width="420" height="240"></canvas>
                            </div>

                            <div class="loyalty-note">Collect stamps to complete the card and unlock new MallowBites
                                rewards. The more you buy, the sweeter the prize.</div>
                        </div>

                        <div class="profile-panel conversation-panel" style="margin-top:24px;">
                            <div class="conversation-header">
                                <div class="conversation-header-info">
                                    <div class="conversation-avatar">A</div>
                                    <div>
                                        <div class="conversation-title">Chat with Admin</div>
                                        <div class="conversation-status">Online</div>
                                    </div>
                                </div>
                                <button type="button" class="conversation-close"
                                    onclick="closeConversationPanel()">&times;</button>
                            </div>
                            <div id="profile-conversation-messages" class="conversation-messages">
                                <div class="conversation-empty">No messages yet. Send a message below to start a
                                    conversation with admin.</div>
                            </div>
                            <form id="profile-conversation-form" class="conversation-footer">
                                <div class="conversation-input-row">
                                    <textarea name="message" placeholder="Type your message..." required
                                        class="conversation-input"></textarea>
                                    <button type="submit" class="conversation-send-btn"><span>Send</span></button>
                                </div>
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
                                    <p class="profile-panel-subtitle">Recent purchases with order codes and item
                                        details.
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
                                <h1>Profile settings</h1>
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
                                    placeholder="Contact Number"
                                    value="<?php echo htmlspecialchars($contact_number); ?>">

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
    </section>
    <aside class="cart-sidebar" id="cart" style="display:none;">
        <div class="cart-header">Shopping Cart</div>
        <div class="cart-items">
            <div class="cart-item">

            </div>
        </div>
        <div class="cart-footer">
            <button type="button" class="close-cart-btn">Close</button>
            <button type="button" class="checkout-btn"
                onclick="document.getElementById('checkout-modal').style.display='flex'">Check
                Out</button>
        </div>
    </aside>

    <!-- Checkout Modal -->
    <div class="checkout-modal" id="checkout-modal" style="display:none;">
        <div class="checkout-modal-content">
            <div class="checkout-form-section">
                <button type="button" class="back-btn"
                    onclick="document.getElementById('checkout-modal').style.display='none'">&#8592;</button>
                <button type="button" class="checkout-close-btn"
                    onclick="document.getElementById('checkout-modal').style.display='none'">&times;</button>
                <div class="checkout-header">
                    <span class="checkout-tag">Checkout</span>
                    <h2>Place Your Order</h2>
                    <p>Fill in your details and choose a payment method to complete your purchase.</p>
                </div>
                <form class="checkout-form">
                    <input type="text" name="fullname" placeholder="Fullname" required>
                    <input type="text" name="contact_number" placeholder="Phone Number" required>
                    <input type="text" name="address" placeholder="Delivery Address" required>
                    <select name="payment_method" required>
                        <option value="">Payment Method</option>
                        <option value="gcash">Gcash</option>
                        <option value="cod">Cash on Delivery</option>
                    </select>
                </form>
            </div>
            <div class="checkout-cart-section">
                <div class="checkout-cart-list" id="checkout-cart-list"></div>
                <div class="checkout-summary" id="checkout-summary"></div>
                <div class="checkout-payment-instructions" id="checkout-payment-instructions" style="display:none;">
                </div>

                <!-- GCash Payment Verification Section -->
                <div id="gcash-payment-section"
                    style="display:none; border-top: 2px solid #ff6b6b; padding-top: 20px; margin-top: 20px;">
                    <h3 style="color: #ff6b6b; margin-bottom: 15px;">GCash Payment Instructions</h3>

                    <div id="gcash-qr-container" style="text-align: center; margin: 20px 0;">
                        <p><strong>Scan this QR code to pay:</strong></p>
                        <img id="gcash-qr-image" src="" alt="GCash QR Code"
                            style="max-width: 250px; border: 1px solid #ddd; padding: 10px; border-radius: 5px;">
                        <p style="margin-top: 10px; font-size: 14px;"><strong>GCash Number:</strong> <span
                                id="gcash-number">Loading...</span></p>
                    </div>

                    <div id="receipt-upload-section" style="margin-top: 20px;">
                        <p style="font-weight: bold; margin-bottom: 10px;">After paying, upload the payment receipt:</p>
                        <div
                            style="border: 2px dashed #ff6b6b; padding: 15px; border-radius: 5px; text-align: center; background:#fff;">
                            <input type="file" id="receipt-file" accept="image/*;capture=camera"
                                style="display: block; margin: 0 auto 10px; padding: 10px;">
                            <small style="display: block; margin-bottom: 10px; color: #666;">Upload a clear photo or
                                screenshot of your GCash receipt. It should show the amount, reference number, and
                                recipient.</small>
                            <div id="receipt-preview-container"
                                style="display:none; margin-top: 15px; border: 1px solid #ddd; border-radius: 14px; overflow:hidden; background:#f7f9fc; box-shadow:0 10px 20px rgba(0,0,0,0.05);">
                                <div
                                    style="padding: 12px; border-bottom: 1px solid #e4eaf2; background:#ffffff; text-align:left; font-weight:bold; color:#333;">
                                    Receipt Preview
                                </div>
                                <img id="receipt-preview" src="" alt="Receipt Preview"
                                    style="width:100%; display:block; object-fit:contain; max-height:320px; background:#fff;">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="checkout-footer">
                    <button type="button" class="checkout-final-btn" id="checkout-final-btn">Complete Order</button>
                </div>
            </div>
        </div>
    </div>
    <!-- ...existing code... -->
    <script>
        // Wheel functionality
        const canvas = document.getElementById('wheel-canvas');
        const ctx = canvas.getContext('2d');
        const centerX = canvas.width / 2;
        const centerY = canvas.height / 2;
        const radius = 140;

        const segments = [
            { text: '1 Stamp', emoji: '⭐', color: '#ff6b6b' },
            { text: '2 Stamps', emoji: '✨', color: '#ff1493' },
            { text: '10% Off', emoji: '🎉', color: '#ff4500' },
            { text: '3 Stamps', emoji: '⭐', color: '#ff8c00' },
        ];

        function drawWheel() {
            const anglePerSegment = (2 * Math.PI) / segments.length;
            segments.forEach((segment, i) => {
                const startAngle = i * anglePerSegment;
                const endAngle = (i + 1) * anglePerSegment;

                ctx.beginPath();
                ctx.moveTo(centerX, centerY);
                ctx.arc(centerX, centerY, radius, startAngle, endAngle);
                ctx.closePath();
                ctx.fillStyle = segment.color;
                ctx.fill();
                ctx.strokeStyle = '#fff';
                ctx.lineWidth = 2;
                ctx.stroke();

                // Emoji icon
                const emojiAngle = startAngle + anglePerSegment / 2;
                const emojiX = centerX + Math.cos(emojiAngle) * (radius * 0.6);
                const emojiY = centerY + Math.sin(emojiAngle) * (radius * 0.6);
                ctx.save();
                ctx.translate(emojiX, emojiY);
                ctx.font = '24px Arial';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillText(segment.emoji, 0, 0);
                ctx.restore();

                // Text labels for prizes
                const textAngle = startAngle + anglePerSegment / 2;
                const textX = centerX + Math.cos(textAngle) * (radius * 0.75);
                const textY = centerY + Math.sin(textAngle) * (radius * 0.75);
                ctx.save();
                ctx.translate(textX, textY);
                ctx.rotate(textAngle + Math.PI / 2);
                ctx.fillStyle = '#fff';
                ctx.font = 'bold 12px Arial';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillText(segment.text, 0, 0);
                ctx.restore();
            });

            // Draw center circle with white background and "Spin" text
            ctx.beginPath();
            ctx.arc(centerX, centerY, 40, 0, 2 * Math.PI);
            ctx.fillStyle = '#000';
            ctx.fill();
            ctx.strokeStyle = '#fff';
            ctx.lineWidth = 3;
            ctx.stroke();

            // Draw "Spin" text in center
            ctx.fillStyle = '#fff';
            ctx.font = 'bold 20px Arial';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText('Spin', centerX, centerY);
        }

        drawWheel();

        // Loyalty card drawing function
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
            const gap = 17;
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

        // Modal functionality
        const modal = document.getElementById('wheel-modal');
        const closeBtn = document.querySelector('.wheel-close');
        const wheelSpunKey = 'mallowbitesWheelSpun';

        function getWheelSpun() {
            try {
                if (localStorage.getItem(wheelSpunKey) === 'true') {
                    return true;
                }
            } catch (e) {
                // Ignore storage errors
            }
            const match = document.cookie.match(new RegExp('(^| )' + wheelSpunKey + '=([^;]+)'));
            return match ? match[2] === 'true' : false;
        }

        function setWheelSpun() {
            try {
                localStorage.setItem(wheelSpunKey, 'true');
            } catch (e) {
                // Ignore storage errors
            }
            document.cookie = `${wheelSpunKey}=true; max-age=${60 * 60 * 24 * 365}; path=/`;
        }

        // Show modal on page load
        document.addEventListener('DOMContentLoaded', function () {
            if (!modal) return;
            const resultText = '<?php echo addslashes($message); ?>';
            const hasSpunServer = resultText.trim() !== '';
            const wheelSpun = getWheelSpun() || hasSpunServer;
            if (!wheelSpun) {
                modal.style.display = 'block';
            } else {
                setWheelSpun();
            }

            // Display and animate result message if it exists
            const spinResult = document.getElementById('spin-result');
            if (resultText && spinResult) {
                spinResult.textContent = resultText;
                spinResult.style.animation = 'none';
                setTimeout(() => {
                    spinResult.style.animation = 'slideInResult 0.5s ease-out';
                }, 50);
            }

            // Draw loyalty card
            const userStamps = <?php echo isset($stamps) ? intval($stamps) : 0; ?>;
            const userDiscount = <?php echo isset($discount_percent) ? intval($discount_percent) : 0; ?>;
            window.userStamps = userStamps;
            window.userDiscountPercent = userDiscount;
            window.userLoggedIn = <?php echo $user_logged_in ? 'true' : 'false'; ?>;
            drawLoyaltyCard('loyalty-card-canvas', userStamps, userDiscount);
            drawLoyaltyCard('modal-loyalty-card-canvas', userStamps, userDiscount);
        });

        closeBtn.onclick = function () {
            const resultDiv = document.getElementById('spin-result');
            if (resultDiv && resultDiv.textContent.trim() !== '') {
                setWheelSpun();
            }
            modal.style.display = 'none';
        };

        window.onclick = function (event) {
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        };

        const spinBtn = document.getElementById('spin-btn');
        let countdownSeconds = 0; // Timer disabled for debugging
        let spinCompleted = false;

        window.addEventListener('beforeunload', function () {
            if (spinCompleted) {
                setWheelSpun();
            }
        });

        function pad(value) {
            return value.toString().padStart(2, '0');
        }

        function updateSpinTimer() {
            // Timer disabled for debugging - keeping function empty
            if (!spinBtn) return;
            spinBtn.disabled = false;
            spinBtn.textContent = 'Spin the Wheel';
        }

        // Timer disabled for debugging
        // if (countdownSeconds > 0) {
        //     updateSpinTimer();
        //     setInterval(updateSpinTimer, 1000);
        // }

        // Confetti animation
        function createConfetti() {
            const confettiCanvas = document.getElementById('confetti-canvas');
            if (!confettiCanvas) return;

            const confettiCtx = confettiCanvas.getContext('2d');
            confettiCanvas.width = window.innerWidth;
            confettiCanvas.height = window.innerHeight;

            const confettis = [];
            const confettiCount = 100;

            for (let i = 0; i < confettiCount; i++) {
                confettis.push({
                    x: Math.random() * confettiCanvas.width,
                    y: -10,
                    vx: (Math.random() - 0.5) * 8,
                    vy: Math.random() * 3 + 3,
                    size: Math.random() * 6 + 2,
                    color: ['#ffd166', '#ff6b6b', '#4ecdc4', '#45b7d1', '#f9ca24', '#f0932b', '#eb4d4b'][Math.floor(Math.random() * 7)],
                    rotation: Math.random() * Math.PI * 2,
                    rotationSpeed: (Math.random() - 0.5) * 0.1
                });
            }

            function animateConfetti() {
                confettiCtx.clearRect(0, 0, confettiCanvas.width, confettiCanvas.height);

                let allFallen = true;
                confettis.forEach(confetti => {
                    confetti.y += confetti.vy;
                    confetti.x += confetti.vx;
                    confetti.vx *= 0.98;
                    confetti.vy += 0.1; // gravity
                    confetti.rotation += confetti.rotationSpeed;

                    if (confetti.y < confettiCanvas.height) {
                        allFallen = false;
                        confettiCtx.save();
                        confettiCtx.translate(confetti.x, confetti.y);
                        confettiCtx.rotate(confetti.rotation);
                        confettiCtx.fillStyle = confetti.color;
                        confettiCtx.fillRect(-confetti.size / 2, -confetti.size / 2, confetti.size, confetti.size);
                        confettiCtx.restore();
                    }
                });

                if (!allFallen) {
                    requestAnimationFrame(animateConfetti);
                } else {
                    confettiCtx.clearRect(0, 0, confettiCanvas.width, confettiCanvas.height);
                }
            }

            animateConfetti();
        }

        // Spin functionality
        document.getElementById('spin-btn').onclick = function () {
            if (this.disabled) return;

            this.disabled = true;
            this.textContent = 'Spinning...';

            const chosenIndex = Math.floor(Math.random() * segments.length);
            const chosenSegment = segments[chosenIndex];
            const anglePerSegment = 360 / segments.length;
            const targetAngle = 360 * 5 + 90 - ((chosenIndex + 0.5) * anglePerSegment);

            canvas.style.transition = 'transform 3s ease-out';
            canvas.style.transform = `rotate(${targetAngle}deg)`;

            setTimeout(() => {
                // Trigger confetti animation
                createConfetti();
                spinCompleted = true;

                const resultDiv = document.getElementById('spin-result');
                if (resultDiv) {
                    resultDiv.textContent = chosenSegment.text;
                    resultDiv.style.animation = 'none';
                    setTimeout(() => {
                        resultDiv.style.animation = 'slideInResult 0.5s ease-out';
                    }, 10);
                }

                // Submit spin result
                const form = document.createElement('form');
                form.method = 'post';
                form.style.display = 'none';
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'spin_result';
                input.value = chosenSegment.text;
                form.appendChild(input);
                document.body.appendChild(form);
                setWheelSpun();
                form.submit();
            }, 3000);
        };

        // Chat widget behavior (polling + send)
        const chatToggle = document.getElementById('chat-toggle');
        const chatPanel = document.getElementById('chat-panel');
        const chatClose = document.getElementById('chat-close');
        const chatForm = document.getElementById('chat-form');
        const chatMessages = document.getElementById('chat-messages');

        if (chatToggle && chatPanel) {
            chatToggle.addEventListener('click', () => chatPanel.classList.toggle('open'));
        }
        if (chatClose && chatPanel) {
            chatClose.addEventListener('click', () => chatPanel.classList.remove('open'));
        }

        let lastMessageId = 0;
        const displayedChatIds = new Set();
        const displayedProfileIds = new Set();

        function createMessageBubble(message, includeReply = true) {
            const bubble = document.createElement('div');
            bubble.className = 'chat-message';
            bubble.dataset.messageId = message.id;
            const when = new Date(message.created_at).toLocaleString();
            let inner = `<strong>${message.name || (message.email || 'You')} <span style="font-weight:600; font-size:0.8rem; color:#667">${when}</span></strong>`;
            inner += `<p style="margin-top:6px;white-space:pre-wrap">${message.message}</p>`;
            if (includeReply && message.admin_reply) {
                inner += `<div style="margin-top:8px; padding:10px; background:#eef8ff; border-radius:10px;"><strong>Admin Reply</strong><p style="margin:6px 0 0 0">${message.admin_reply}</p></div>`;
            }
            bubble.innerHTML = inner;
            return bubble;
        }

        function updateMessageBubble(element, message) {
            const when = new Date(message.created_at).toLocaleString();
            let inner = `<strong>${message.name || (message.email || 'You')} <span style="font-weight:600; font-size:0.8rem; color:#667">${when}</span></strong>`;
            inner += `<p style="margin-top:6px;white-space:pre-wrap">${message.message}</p>`;
            if (message.admin_reply) {
                inner += `<div style="margin-top:8px; padding:10px; background:#eef8ff; border-radius:10px;"><strong>Admin Reply</strong><p style="margin:6px 0 0 0">${message.admin_reply}</p></div>`;
            }
            element.innerHTML = inner;
        }

        function closeConversationPanel() {
            const panel = document.querySelector('.conversation-panel');
            if (panel) {
                panel.style.display = 'none';
            }
        }

        function renderMessages(messages) {
            if (!chatMessages) return;
            messages.forEach(m => {
                lastMessageId = Math.max(lastMessageId, parseInt(m.id));
                const existing = chatMessages.querySelector('[data-message-id="' + m.id + '"]');
                if (existing) {
                    if (m.admin_reply && !existing.innerHTML.includes(m.admin_reply)) {
                        updateMessageBubble(existing, m);
                    }
                    return;
                }
                const div = createMessageBubble(m, true);
                chatMessages.appendChild(div);
            });
            if (chatMessages.children.length) {
                chatMessages.scrollTop = chatMessages.scrollHeight;
            }
            renderProfileMessages(messages);
        }

        const profileConversationMessages = document.getElementById('profile-conversation-messages');
        const profileConversationForm = document.getElementById('profile-conversation-form');

        function renderProfileMessages(messages) {
            if (!profileConversationMessages) return;
            if (messages.length === 0 && profileConversationMessages.children.length === 1 && profileConversationMessages.firstChild.classList.contains('conversation-empty')) {
                return;
            }
            messages.forEach(m => {
                const existing = profileConversationMessages.querySelector('[data-message-id="' + m.id + '"]');
                if (existing) {
                    const hasReply = existing.querySelector('.conversation-bubble.admin');
                    if (m.admin_reply && !hasReply) {
                        const adminBubble = document.createElement('div');
                        adminBubble.className = 'conversation-bubble admin';
                        adminBubble.innerHTML = `<strong>Admin Reply</strong>${m.admin_reply.replace(/\n/g, '<br>')}`;
                        existing.appendChild(adminBubble);
                    }
                    return;
                }

                const messageBlock = document.createElement('div');
                messageBlock.className = 'conversation-message';
                messageBlock.dataset.messageId = m.id;

                const userBubble = document.createElement('div');
                userBubble.className = 'conversation-bubble user';
                userBubble.innerHTML = `<strong>${m.name || m.email || 'You'}</strong>${m.message.replace(/\n/g, '<br>')}`;
                messageBlock.appendChild(userBubble);

                if (m.admin_reply) {
                    const adminBubble = document.createElement('div');
                    adminBubble.className = 'conversation-bubble admin';
                    adminBubble.innerHTML = `<strong>Admin Reply</strong>${m.admin_reply.replace(/\n/g, '<br>')}`;
                    messageBlock.appendChild(adminBubble);
                }

                if (profileConversationMessages.firstChild && profileConversationMessages.firstChild.classList.contains('conversation-empty')) {
                    profileConversationMessages.innerHTML = '';
                }
                profileConversationMessages.appendChild(messageBlock);
            });
            profileConversationMessages.scrollTop = profileConversationMessages.scrollHeight;
        }

        if (profileConversationForm) {
            profileConversationForm.addEventListener('submit', function (event) {
                event.preventDefault();
                const textarea = profileConversationForm.querySelector('[name="message"]');
                if (!textarea.value.trim()) return;
                const formData = new FormData(profileConversationForm);
                formData.append('action', 'send');

                profileConversationForm.querySelector('.conversation-send-btn').disabled = true;

                fetch('chat_handler.php', {
                    method: 'POST',
                    body: formData
                })
                    .then(response => response.json())
                    .then(data => {
                        profileConversationForm.querySelector('.conversation-send-btn').disabled = false;
                        if (data.success) {
                            textarea.value = '';
                            pollMessages();
                        } else {
                            const statusMessage = document.createElement('div');
                            statusMessage.className = 'chat-message';
                            statusMessage.innerHTML = `<strong>Error</strong><p>${data.message}</p>`;
                            profileConversationMessages.appendChild(statusMessage);
                        }
                    })
                    .catch(() => {
                        profileConversationForm.querySelector('.conversation-send-btn').disabled = false;
                        const errorMessage = document.createElement('div');
                        errorMessage.className = 'chat-message';
                        errorMessage.innerHTML = '<strong>Error</strong><p>Unable to send the message right now. Please try again later.</p>';
                        profileConversationMessages.appendChild(errorMessage);
                    });
            });
        }

        function pollMessages() {
            const fd = new FormData();
            fd.append('action', 'fetch');
            fd.append('last_id', lastMessageId);
            // If user not logged in, the chat form will include name/email and server requires email to fetch.
            const emailField = chatForm.querySelector('[name="email"]');
            if (emailField && emailField.value) fd.append('email', emailField.value);

            fetch('chat_handler.php', {
                method: 'POST',
                body: fd
            })
                .then(r => r.json())
                .then(data => {
                    if (data.success && Array.isArray(data.messages) && data.messages.length) {
                        renderMessages(data.messages);
                    }
                })
                .catch(() => { /* ignore polling errors */ });
        }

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

        // default profile section
        showProfileSection('overview');

        // Start polling for new replies in real time
        setInterval(pollMessages, 2000);
        // initial fetch
        pollMessages();

        if (chatForm) {
            chatForm.addEventListener('submit', function (event) {
                event.preventDefault();
                const formData = new FormData(chatForm);
                formData.append('action', 'send');

                fetch('chat_handler.php', {
                    method: 'POST',
                    body: formData
                })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            // clear message textarea
                            chatForm.querySelector('[name="message"]').value = '';
                            // fetch latest messages immediately
                            pollMessages();
                        } else {
                            const statusMessage = document.createElement('div');
                            statusMessage.className = 'chat-message';
                            statusMessage.innerHTML = `<strong>Error</strong><p>${data.message}</p>`;
                            chatMessages.appendChild(statusMessage);
                        }
                    })
                    .catch(() => {
                        const errorMessage = document.createElement('div');
                        errorMessage.className = 'chat-message';
                        errorMessage.innerHTML = '<strong>Error</strong><p>Unable to send the message right now. Please try again later.</p>';
                        chatMessages.appendChild(errorMessage);
                    });
            });
        }
    </script>
    <script src="script.js"></script>
</body>

</html>