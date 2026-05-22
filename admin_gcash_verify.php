<?php
session_start();
include 'config.php';
header('Content-Type: application/json');

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$stmt = $conn->prepare("SELECT is_admin FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['admin_id']);
$stmt->execute();
$stmt->bind_result($is_admin);
if (!$stmt->fetch() || !$is_admin) {
    echo json_encode(['success' => false, 'message' => 'Not authorized']);
    exit;
}
$stmt->close();

$action = $_GET['action'] ?? '';

if ($action === 'get_pending') {
    // Get all GCash payments pending verification
    $stmt = $conn->prepare("
        SELECT o.id, o.user_id, o.fullname, o.contact_number, o.address, 
               o.total, o.created_at, o.gcash_receipt_path, u.email
        FROM orders o
        JOIN users u ON o.user_id = u.id
        WHERE o.payment_method = 'gcash' AND o.payment_verified = 0 
        ORDER BY o.created_at DESC
    ");
    $stmt->execute();
    $result = $stmt->get_result();

    $pending = [];
    while ($row = $result->fetch_assoc()) {
        $pending[] = $row;
    }
    $stmt->close();

    echo json_encode([
        'success' => true,
        'count' => count($pending),
        'payments' => $pending
    ]);
    exit;
}

if ($action === 'verify') {
    // Verify a GCash payment
    if (!isset($_POST['order_id']) || !isset($_POST['verified']) || !isset($_POST['notes'])) {
        echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
        exit;
    }

    $order_id = intval($_POST['order_id']);
    $verified = intval($_POST['verified']);
    $notes = trim($_POST['notes'] ?? '');

    // Validate
    if ($verified !== 0 && $verified !== 1) {
        echo json_encode(['success' => false, 'message' => 'Invalid verification status']);
        exit;
    }

    // Update order
    $status = $verified === 1 ? 'processing' : 'cancelled';
    $stmt = $conn->prepare("
        UPDATE orders 
        SET payment_verified = ?, verification_notes = ?, verified_at = NOW(), status = ? 
        WHERE id = ? AND payment_method = 'gcash'
    ");
    $stmt->bind_param("issi", $verified, $notes, $status, $order_id);

    if (!$stmt->execute()) {
        echo json_encode(['success' => false, 'message' => 'Update failed: ' . $stmt->error]);
        $stmt->close();
        exit;
    }
    $stmt->close();

    // Get order details for email
    $stmt = $conn->prepare("
        SELECT o.id, o.fullname, u.email, o.total, o.status
        FROM orders o
        JOIN users u ON o.user_id = u.id
        WHERE o.id = ?
    ");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $order = $result->fetch_assoc();
    $stmt->close();

    if ($order) {
        // Send verification email
        $to = $order['email'];
        $subject = $verified === 1
            ? "Payment Verified - Order #" . $order_id . " - MallowBites"
            : "Payment Rejected - Order #" . $order_id . " - MallowBites";

        $message = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 5px; }
                .header { background-color: " . ($verified === 1 ? "#27ae60" : "#e74c3c") . "; color: white; padding: 20px; text-align: center; border-radius: 5px 5px 0 0; }
                .content { padding: 20px; }
                .status { background-color: " . ($verified === 1 ? "#d5f4e6" : "#fadbd8") . "; padding: 15px; border-radius: 5px; margin: 15px 0; }
                .footer { background-color: #f0f0f0; padding: 15px; text-align: center; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class=\"container\">
                <div class=\"header\">
                    <h1>" . ($verified === 1 ? "Payment Verified!" : "Payment Rejected") . "</h1>
                </div>
                <div class=\"content\">
                    <p>Hi " . htmlspecialchars($order['fullname']) . ",</p>
                    <div class=\"status\">
                        <strong>Order #" . $order_id . "</strong><br>
                        Amount: ₱" . number_format($order['total'], 2) . "<br>";

        if ($verified === 1) {
            $message .= "Your GCash payment has been verified and your order is being processed.";
        } else {
            $message .= "Your GCash payment could not be verified. Reason: " . htmlspecialchars($notes) . "<br>
                        Your order has been cancelled. Please contact us if you have any questions.";
        }

        $message .= "
                    </div>
                    <p>Thank you for ordering from MallowBites!</p>
                </div>
                <div class=\"footer\">
                    <p>&copy; 2026 MallowBites. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ";

        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type: text/html; charset=UTF-8\r\n";
        $headers .= "From: admin@mallowbites.com\r\n";

        @mail($to, $subject, $message, $headers);
    }

    echo json_encode([
        'success' => true,
        'message' => $verified === 1 ? 'Payment verified successfully' : 'Payment rejected successfully'
    ]);
    exit;
}

$conn->close();
echo json_encode(['success' => false, 'message' => 'Invalid action']);
?>