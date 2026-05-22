<?php
session_start();
include 'config.php';
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'You must be logged in to checkout.']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Validate POST data
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$fullname = trim($_POST['fullname'] ?? '');
$contact_number = trim($_POST['contact_number'] ?? '');
$address = trim($_POST['address'] ?? '');
$payment_method = trim($_POST['payment_method'] ?? '');
$cart = $_POST['cart'] ?? '[]';
$subtotal = floatval($_POST['subtotal'] ?? 0);
$discount_amount = floatval($_POST['discount_amount'] ?? 0);
$total = floatval($_POST['total'] ?? 0);

// Validate required fields
if (empty($fullname) || empty($contact_number) || empty($address) || empty($payment_method)) {
    echo json_encode(['success' => false, 'message' => 'All fields are required.']);
    exit;
}

if (empty($cart) || $cart === '[]') {
    echo json_encode(['success' => false, 'message' => 'Cart is empty.']);
    exit;
}

// Get user email
$stmt = $conn->prepare("SELECT email, name FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($user_email, $user_name);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'User not found.']);
    exit;
}
$stmt->close();

// Insert order into database
$stmt = $conn->prepare("INSERT INTO orders (user_id, fullname, contact_number, address, payment_method, cart_items, subtotal, discount_amount, total) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("isssssddd", $user_id, $fullname, $contact_number, $address, $payment_method, $cart, $subtotal, $discount_amount, $total);

if (!$stmt->execute()) {
    echo json_encode(['success' => false, 'message' => 'Failed to place order: ' . $stmt->error]);
    exit;
}

$order_id = $stmt->insert_id;
$stmt->close();

// Clear any saved cart for the logged in user
$stmt = $conn->prepare("UPDATE users SET cart_data = '[]' WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->close();

// Clear discount from loyalty if it was used
if ($discount_amount > 0) {
    $stmt = $conn->prepare("UPDATE loyalty SET discount_percent = 0 WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->close();
}

// Send confirmation email
$to = $user_email;
$subject = "Order Confirmation - MallowBites";

// Parse cart items
$cart_items = json_decode($cart, true);
$cart_html = '<ul>';
if (is_array($cart_items)) {
    foreach ($cart_items as $item) {
        $item_price = floatval(str_replace(['₱', ','], '', $item['price'])) * intval($item['qty']);
        $cart_html .= '<li>' . htmlspecialchars($item['title']) . ' x' . intval($item['qty']) . ' - ₱' . number_format($item_price, 2) . '</li>';
    }
}
$cart_html .= '</ul>';

$message = "
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 5px; }
        .header { background-color: #ff6b6b; color: white; padding: 20px; text-align: center; border-radius: 5px 5px 0 0; }
        .content { padding: 20px; }
        .order-details { background-color: #f9f9f9; padding: 15px; border-radius: 5px; margin: 15px 0; }
        .total { font-size: 18px; font-weight: bold; color: #ff6b6b; }
        .footer { background-color: #f0f0f0; padding: 15px; text-align: center; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th, td { text-align: left; padding: 8px; border-bottom: 1px solid #ddd; }
        th { background-color: #f9f9f9; font-weight: bold; }
    </style>
</head>
<body>
    <div class=\"container\">
        <div class=\"header\">
            <h1>Order Confirmation</h1>
        </div>
        <div class=\"content\">
            <p>Hi " . htmlspecialchars($fullname) . ",</p>
            <p>Thank you for your order at <strong>MallowBites</strong>! Your order has been successfully placed.</p>
            
            <div class=\"order-details\">
                <h3>Order Details</h3>
                <p><strong>Order ID:</strong> #" . $order_id . "</p>
                <p><strong>Order Date:</strong> " . date('Y-m-d H:i:s') . "</p>
                <p><strong>Payment Method:</strong> " . htmlspecialchars(ucfirst($payment_method)) . "</p>
            </div>
            
            " . ($payment_method === 'gcash' ? "<div class=\"order-details\"><h3>GCash Instructions</h3><p>Please submit your payment to <strong>0917-123-4567</strong> via GCash and keep the screenshot for confirmation.</p></div>" : "") . "
            
            <h3>Items Ordered:</h3>
            " . $cart_html . "
            
            <table>
                <tr>
                    <td><strong>Subtotal:</strong></td>
                    <td>₱" . number_format($subtotal, 2) . "</td>
                </tr>";

if ($discount_amount > 0) {
    $message .= "<tr style='color: green;'>
                    <td><strong>Discount:</strong></td>
                    <td>-₱" . number_format($discount_amount, 2) . "</td>
                </tr>";
}

$message .= "
                <tr>
                    <td class='total'><strong>Total:</strong></td>
                    <td class='total'><strong>₱" . number_format($total, 2) . "</strong></td>
                </tr>
            </table>
            
            <div class=\"order-details\">
                <h3>Delivery Address</h3>
                <p>" . htmlspecialchars($address) . "</p>
                <p>Contact: " . htmlspecialchars($contact_number) . "</p>
            </div>
            
            <p>We will notify you once your order is shipped. Thank you for supporting MallowBites!</p>
        </div>
        <div class=\"footer\">
            <p>&copy; 2026 MallowBites. All rights reserved.</p>
            <p>If you have any questions, please contact us at support@mallowbites.com</p>
        </div>
    </div>
</body>
</html>
";

// Send email
$headers = "MIME-Version: 1.0\r\n";
$headers .= "Content-type: text/html; charset=UTF-8\r\n";
$headers .= "From: noreply@mallowbites.com\r\n";

$email_sent = @mail($to, $subject, $message, $headers);

$conn->close();

// Return response
if ($email_sent) {
    echo json_encode([
        'success' => true,
        'message' => 'Order placed successfully and confirmation email sent.',
        'order_id' => $order_id
    ]);
} else {
    // Order was saved but email failed (still return success as order is placed)
    echo json_encode([
        'success' => true,
        'message' => 'Order placed successfully. Confirmation email could not be sent at this moment.',
        'order_id' => $order_id
    ]);
}
?>