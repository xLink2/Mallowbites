<?php
session_start();
header('Content-Type: application/json');
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'You must be logged in to manage saved carts.']);
    exit;
}

$user_id = $_SESSION['user_id'];
action:
$action = $_GET['action'] ?? $_POST['action'] ?? '';

if ($action === 'load_cart') {
    $stmt = $conn->prepare("SELECT cart_data FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($cart_data);
    $stmt->fetch();
    $stmt->close();

    $cart = [];
    if ($cart_data) {
        $decoded = json_decode($cart_data, true);
        if (is_array($decoded)) {
            $cart = $decoded;
        }
    }

    echo json_encode(['success' => true, 'cart' => $cart]);
    exit;
}

if ($action === 'save_cart') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
        exit;
    }

    $cart = $_POST['cart'] ?? '[]';
    if (empty($cart)) {
        $cart = '[]';
    }

    // Validate JSON before saving
    $decoded = json_decode($cart, true);
    if (!is_array($decoded)) {
        echo json_encode(['success' => false, 'message' => 'Invalid cart data.']);
        exit;
    }

    $stmt = $conn->prepare("UPDATE users SET cart_data = ? WHERE id = ?");
    $stmt->bind_param("si", $cart, $user_id);
    $success = $stmt->execute();
    $stmt->close();

    if (!$success) {
        echo json_encode(['success' => false, 'message' => 'Failed to save cart.']);
        exit;
    }

    echo json_encode(['success' => true, 'cart' => $decoded]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action.']);
exit;
