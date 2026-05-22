<?php
session_start();
include 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin-login.php");
    exit;
}

$message = '';
$success = false;

// Get current admin info
$stmt = $conn->prepare("SELECT is_admin FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['admin_id']);
$stmt->execute();
$stmt->bind_result($is_admin);
$stmt->fetch();
$stmt->close();

// Handle admin promotion
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['promote_user'])) {
    if ($is_admin) {
        $username = trim($_POST['username'] ?? '');

        if (!empty($username)) {
            $stmt = $conn->prepare("UPDATE users SET is_admin = 1 WHERE username = ?");
            $stmt->bind_param("s", $username);

            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    $message = "User '$username' has been promoted to admin.";
                    $success = true;
                } else {
                    $message = "User '$username' not found.";
                }
            } else {
                $message = "Error updating user: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $message = "Please enter a username.";
        }
    } else {
        $message = "You don't have permission to promote users.";
    }
}

// Fetch all users
$query = "SELECT id, username, email, is_admin, name, created_at FROM users ORDER BY created_at DESC";
$result = $conn->query($query);
$users = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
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
    <title>Admin Setup - MallowBites</title>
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

        .container {
            max-width: 1000px;
            margin: 0 auto;
        }

        .header {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .title {
            font-size: 2rem;
            font-weight: 900;
            color: #0a2a47;
        }

        .nav-buttons {
            display: flex;
            gap: 15px;
        }

        .btn {
            padding: 10px 20px;
            border-radius: 10px;
            border: none;
            cursor: pointer;
            font-size: 1rem;
            transition: all 0.3s ease;
            text-decoration: none;
            color: white;
        }

        .btn-primary {
            background: #667eea;
        }

        .btn-primary:hover {
            background: #764ba2;
        }

        .btn-secondary {
            background: #2bb6e6;
        }

        .btn-danger {
            background: #e74c3c;
        }

        .btn-danger:hover {
            background: #c0392b;
        }

        .message {
            background: #d1ecf1;
            border-left: 4px solid #0c5460;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            color: #0c5460;
        }

        .message.success {
            background: #d1e7dd;
            border-left-color: #0f5132;
            color: #0f5132;
        }

        .message.error {
            background: #f8d7da;
            border-left-color: #842029;
            color: #842029;
        }

        .card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }

        .card-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: #0a2a47;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-title i {
            color: #667eea;
        }

        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #0a2a47;
        }

        input[type="text"],
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #ecf0f1;
            border-radius: 10px;
            font-size: 1rem;
            outline: none;
            transition: border-color 0.3s ease;
        }

        input[type="text"]:focus,
        input[type="email"]:focus,
        input[type="password"]:focus {
            border-color: #667eea;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .btn-submit {
            background: #667eea;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            transition: background 0.3s ease;
            width: 100%;
        }

        .btn-submit:hover {
            background: #764ba2;
        }

        .users-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .users-table thead {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .users-table th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
        }

        .users-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #ecf0f1;
        }

        .users-table tbody tr:hover {
            background-color: #f8f9fa;
        }

        .admin-badge {
            display: inline-block;
            background: #d1ecf1;
            color: #0c5460;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .user-badge {
            display: inline-block;
            background: #fff3cd;
            color: #856404;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .no-data {
            text-align: center;
            padding: 40px;
            color: #7f8c8d;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid;
        }

        .alert-warning {
            background: #fff3cd;
            border-left-color: #f39c12;
            color: #856404;
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .users-table {
                font-size: 0.9rem;
            }

            .users-table th,
            .users-table td {
                padding: 10px;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1 class="title">Admin Setup</h1>
            <div class="nav-buttons">
                <?php if ($is_admin): ?>
                    <a href="admin.php" class="btn btn-primary">
                        <i class="fas fa-chart-line"></i> Dashboard
                    </a>
                <?php endif; ?>
                <a href="profile.php" class="btn btn-secondary">
                    <i class="fas fa-user"></i> Profile
                </a>
                <a href="logout.php" class="btn btn-danger">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>

        <!-- Message -->
        <?php if (!empty($message)): ?>
            <div class="message <?php echo $success ? 'success' : 'error'; ?>">
                <i class="fas fa-<?php echo $success ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- Promote User Section -->
        <?php if ($is_admin): ?>
            <div class="card">
                <h2 class="card-title">
                    <i class="fas fa-crown"></i>
                    Promote User to Admin
                </h2>

                <form method="POST">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" placeholder="Enter username to promote" required>
                    </div>

                    <button type="submit" name="promote_user" value="1" class="btn-submit">
                        <i class="fas fa-arrow-up"></i> Promote to Admin
                    </button>
                </form>
            </div>
        <?php else: ?>
            <div class="card alert alert-warning">
                <strong>Note:</strong> You are not an administrator. Only administrators can access admin features.
            </div>
        <?php endif; ?>

        <!-- Users List -->
        <div class="card">
            <h2 class="card-title">
                <i class="fas fa-users"></i>
                All Users
            </h2>

            <?php if (count($users) > 0): ?>
                <table class="users-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Name</th>
                            <th>Role</th>
                            <th>Joined</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td>#<?php echo $user['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($user['username']); ?></strong></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><?php echo htmlspecialchars($user['name'] ?? 'N/A'); ?></td>
                                <td>
                                    <?php if ($user['is_admin']): ?>
                                        <span class="admin-badge">
                                            <i class="fas fa-crown"></i> Admin
                                        </span>
                                    <?php else: ?>
                                        <span class="user-badge">User</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data">
                    <i class="fas fa-inbox"></i>
                    <p>No users found</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>

</html>