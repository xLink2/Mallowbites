<?php
session_start();
include 'config.php';
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'You must be logged in.']);
    exit;
}

$action = $_GET['action'] ?? '';

// Get GCash settings (QR code and number)
function getGCashSettings($conn)
{
    $stmt = $conn->prepare("SELECT gcash_number, qr_code_path FROM gcash_settings LIMIT 1");
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();

    if ($result->num_rows > 0) {
        return $result->fetch_assoc();
    }

    // Return default if not set
    return [
        'gcash_number' => '0917-123-4567',
        'qr_code_path' => 'assets/Qrcode.jpg' // Default QR code path
    ];
}

if ($action === 'get_qr') {
    // Return QR code info for GCash payment
    $settings = getGCashSettings($conn);
    echo json_encode([
        'success' => true,
        'gcash_number' => $settings['gcash_number'],
        'qr_code_path' => $settings['qr_code_path']
    ]);
    exit;
}

if ($action === 'upload_receipt') {
    // Handle payment receipt upload
    if (!isset($_FILES['receipt_image']) || !isset($_POST['order_id'])) {
        echo json_encode(['success' => false, 'message' => 'Missing receipt image or order ID.']);
        exit;
    }

    $order_id = intval($_POST['order_id']);
    $user_id = $_SESSION['user_id'];

    // Verify order belongs to user
    $stmt = $conn->prepare("SELECT id FROM orders WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $order_id, $user_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        $stmt->close();
        echo json_encode(['success' => false, 'message' => 'Order not found.']);
        exit;
    }
    $stmt->close();

    // Create upload directory if it doesn't exist
    $upload_dir = 'assets/customers/gcash_receipts/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    $file = $_FILES['receipt_image'];
    $file_name = $file['name'];
    $file_tmp = $file['tmp_name'];
    $file_error = $file['error'];
    $file_size = $file['size'];

    // Validate file
    if ($file_error !== UPLOAD_ERR_OK) {
        echo json_encode(['success' => false, 'message' => 'File upload error.']);
        exit;
    }

    // Check file size (max 5MB)
    if ($file_size > 5 * 1024 * 1024) {
        echo json_encode(['success' => false, 'message' => 'File size exceeds 5MB limit.']);
        exit;
    }

    // Check file type (only images)
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $file_type = mime_content_type($file_tmp);
    if (!in_array($file_type, $allowed_types)) {
        echo json_encode(['success' => false, 'message' => 'Only image files are allowed.']);
        exit;
    }

    // Generate unique filename
    $file_ext = pathinfo($file_name, PATHINFO_EXTENSION);
    $new_file_name = 'receipt_' . $order_id . '_' . time() . '.' . $file_ext;
    $file_path = $upload_dir . $new_file_name;

    // Move file
    if (!move_uploaded_file($file_tmp, $file_path)) {
        echo json_encode(['success' => false, 'message' => 'Failed to save file.']);
        exit;
    }

    // Update order with receipt path
    $stmt = $conn->prepare("UPDATE orders SET gcash_receipt_path = ? WHERE id = ?");
    $stmt->bind_param("si", $file_path, $order_id);

    if (!$stmt->execute()) {
        // Delete file if database update fails
        unlink($file_path);
        $stmt->close();
        echo json_encode(['success' => false, 'message' => 'Failed to save receipt information.']);
        exit;
    }
    $stmt->close();

    echo json_encode([
        'success' => true,
        'message' => 'Receipt uploaded successfully. Please wait for admin verification.',
        'receipt_path' => $file_path
    ]);
    exit;
}

$conn->close();
echo json_encode(['success' => false, 'message' => 'Invalid action.']);
?>