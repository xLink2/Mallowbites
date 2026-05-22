<?php
session_start();
header('Content-Type: application/json');
include 'config.php';

// Accept action: send (default), fetch, reply
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$action = trim($_POST['action'] ?? 'send');
$user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : null;
$admin_id = isset($_SESSION['admin_id']) ? intval($_SESSION['admin_id']) : null;

if ($action === 'send') {
    $message = trim($_POST['message'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if (empty($message)) {
        echo json_encode(['success' => false, 'message' => 'Please enter a message before sending.']);
        exit;
    }

    if (!$user_id) {
        if (empty($name) || empty($email)) {
            echo json_encode(['success' => false, 'message' => 'Please provide your name and email.']);
            exit;
        }
    }

    $stmt = $conn->prepare("INSERT INTO chat_messages (user_id, name, email, message, status) VALUES (?, ?, ?, ?, 'new')");
    $stmt->bind_param("isss", $user_id, $name, $email, $message);
    if (!$stmt->execute()) {
        echo json_encode(['success' => false, 'message' => 'Failed to send message: ' . $stmt->error]);
        exit;
    }

    echo json_encode(['success' => true, 'message' => 'Your message has been sent. The admin will reply soon.']);
    exit;
}

if ($action === 'fetch') {
    // Optional filter params: last_id, email (for guests)
    $last_id = intval($_POST['last_id'] ?? 0);
    $email = trim($_POST['email'] ?? '');

    if ($user_id) {
        $stmt = $conn->prepare("SELECT cm.id, cm.user_id, COALESCE(NULLIF(cm.name, ''), u.name, u.username, cm.email) AS display_name, cm.name, cm.email, cm.message, cm.admin_reply, cm.status, cm.created_at FROM chat_messages cm LEFT JOIN users u ON cm.user_id = u.id WHERE cm.user_id = ? ORDER BY cm.id ASC");
        $stmt->bind_param("i", $user_id);
    } else if (!empty($email)) {
        $stmt = $conn->prepare("SELECT cm.id, cm.user_id, COALESCE(NULLIF(cm.name, ''), u.name, u.username, cm.email) AS display_name, cm.name, cm.email, cm.message, cm.admin_reply, cm.status, cm.created_at FROM chat_messages cm LEFT JOIN users u ON cm.user_id = u.id WHERE cm.email = ? ORDER BY cm.id ASC");
        $stmt->bind_param("s", $email);
    } else {
        echo json_encode(['success' => false, 'message' => 'Not authenticated.']);
        exit;
    }

    if (!$stmt->execute()) {
        echo json_encode(['success' => false, 'message' => 'Failed to fetch messages: ' . $stmt->error]);
        exit;
    }
    $res = $stmt->get_result();
    $messages = [];
    while ($row = $res->fetch_assoc()) {
        $messages[] = $row;
    }
    echo json_encode(['success' => true, 'messages' => $messages]);
    exit;
}

if ($action === 'fetch_all') {
    // Admin-only: fetch all messages (useful for admin dashboard)
    if (!$admin_id && !$user_id) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
        exit;
    }
    $admin_check_id = $admin_id ?: $user_id;
    $stmt = $conn->prepare("SELECT is_admin FROM users WHERE id = ?");
    $stmt->bind_param("i", $admin_check_id);
    $stmt->execute();
    $stmt->bind_result($is_admin);
    $stmt->fetch();
    $stmt->close();
    if (!$is_admin) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
        exit;
    }

    $last_id = intval($_POST['last_id'] ?? 0);
    $stmt = $conn->prepare("SELECT cm.id, cm.user_id, COALESCE(NULLIF(cm.name, ''), u.name, u.username, cm.email) AS display_name, cm.name, cm.email, cm.message, cm.admin_reply, cm.status, cm.created_at FROM chat_messages cm LEFT JOIN users u ON cm.user_id = u.id WHERE cm.id > ? ORDER BY cm.id ASC LIMIT 500");
    $stmt->bind_param("i", $last_id);
    if (!$stmt->execute()) {
        echo json_encode(['success' => false, 'message' => 'Failed to fetch messages: ' . $stmt->error]);
        exit;
    }
    $res = $stmt->get_result();
    $messages = [];
    while ($row = $res->fetch_assoc()) {
        $messages[] = $row;
    }
    echo json_encode(['success' => true, 'messages' => $messages]);
    exit;
}

if ($action === 'reply') {
    // Admin replies to a message
    // Verify admin status
    if (!$admin_id && !$user_id) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
        exit;
    }
    $admin_check_id = $admin_id ?: $user_id;
    $stmt = $conn->prepare("SELECT is_admin FROM users WHERE id = ?");
    $stmt->bind_param("i", $admin_check_id);
    $stmt->execute();
    $stmt->bind_result($is_admin);
    $stmt->fetch();
    $stmt->close();
    if (!$is_admin) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
        exit;
    }

    $message_id = intval($_POST['message_id'] ?? 0);
    $reply = trim($_POST['reply'] ?? '');
    if ($message_id <= 0 || $reply === '') {
        echo json_encode(['success' => false, 'message' => 'Missing parameters.']);
        exit;
    }

    $stmt = $conn->prepare("UPDATE chat_messages SET admin_reply = ?, status = 'replied' WHERE id = ?");
    $stmt->bind_param("si", $reply, $message_id);
    if (!$stmt->execute()) {
        echo json_encode(['success' => false, 'message' => 'Failed to save reply: ' . $stmt->error]);
        exit;
    }

    echo json_encode(['success' => true, 'message' => 'Reply sent.']);
    exit;
}

// Unknown action
echo json_encode(['success' => false, 'message' => 'Unknown action.']);
exit;
?>