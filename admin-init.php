<?php
session_start();
include 'config.php';

$message = '';
$success = false;

// Check if this is the initial setup
$stmt = $conn->prepare("SELECT COUNT(*) as admin_count FROM users WHERE is_admin = 1");
$stmt->execute();
$stmt->bind_result($admin_count);
$stmt->fetch();
$stmt->close();

$has_admin = $admin_count > 0;

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['setup_admin'])) {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $name = trim($_POST['name'] ?? '');

    // Validation
    if (empty($username) || empty($password) || empty($email) || empty($name)) {
        $message = "All fields are required.";
    } else if (strlen($password) < 6) {
        $message = "Password must be at least 6 characters long.";
    } else {
        // Check if user exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $message = "Username or email already exists.";
        } else {
            $stmt->close();

            // Create new admin user
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $is_admin = 1;

            $stmt = $conn->prepare("INSERT INTO users (username, email, password, name, is_admin) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssi", $username, $email, $hashed_password, $name, $is_admin);

            if ($stmt->execute()) {
                $user_id = $stmt->insert_id;
                $stmt->close();

                // Create loyalty record
                $stmt = $conn->prepare("INSERT INTO loyalty (user_id, stamps, discount_percent) VALUES (?, 0, 0)");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $stmt->close();

                $message = "Admin account created successfully! You can now login.";
                $success = true;
                $has_admin = true;
            } else {
                $message = "Error creating admin account: " . $stmt->error;
            }
        }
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
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .setup-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            padding: 40px;
            max-width: 500px;
            width: 100%;
        }

        .setup-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .setup-icon {
            font-size: 3rem;
            color: #667eea;
            margin-bottom: 15px;
        }

        .setup-title {
            font-size: 2rem;
            font-weight: 900;
            color: #0a2a47;
            margin-bottom: 10px;
        }

        .setup-subtitle {
            color: #7f8c8d;
            font-size: 0.95rem;
        }

        .message {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .message.success {
            background: #d1e7dd;
            color: #0f5132;
            border-left: 4px solid #0f5132;
        }

        .message.error {
            background: #f8d7da;
            color: #842029;
            border-left: 4px solid #842029;
        }

        .message i {
            font-size: 1.2rem;
        }

        .already-setup {
            text-align: center;
            padding: 20px;
            background: #d1ecf1;
            border-radius: 10px;
            color: #0c5460;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #0a2a47;
            font-size: 0.95rem;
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
            font-family: 'Roboto', sans-serif;
        }

        input[type="text"]:focus,
        input[type="email"]:focus,
        input[type="password"]:focus {
            border-color: #667eea;
            background: #f8f9fa;
        }

        .btn-submit {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-submit:active {
            transform: translateY(0);
        }

        .info-box {
            background: #ecf0f1;
            padding: 15px;
            border-radius: 10px;
            margin-top: 20px;
            color: #34495e;
            font-size: 0.9rem;
            line-height: 1.6;
        }

        .info-box strong {
            color: #0a2a47;
        }

        .login-link {
            text-align: center;
            margin-top: 20px;
            color: #7f8c8d;
            font-size: 0.95rem;
        }

        .login-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }

        .login-link a:hover {
            color: #764ba2;
        }

        @media (max-width: 600px) {
            .setup-container {
                padding: 30px 20px;
            }

            .setup-title {
                font-size: 1.5rem;
            }
        }
    </style>
</head>

<body>
    <div class="setup-container">
        <!-- Header -->
        <div class="setup-header">
            <div class="setup-icon">
                <i class="fas fa-crown"></i>
            </div>
            <h1 class="setup-title">Admin Setup</h1>
            <p class="setup-subtitle">
                <?php echo $has_admin ? "Admin account already created" : "Create your admin account"; ?>
            </p>
        </div>

        <!-- Messages -->
        <?php if (!empty($message)): ?>
            <div class="message <?php echo $success ? 'success' : 'error'; ?>">
                <i class="fas fa-<?php echo $success ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- Setup Form or Completed Message -->
        <?php if (!$has_admin || (!$success && $_SERVER["REQUEST_METHOD"] != "POST")): ?>
            <?php if (!$has_admin): ?>
                <form method="POST">
                    <div class="form-group">
                        <label for="name">
                            <i class="fas fa-user"></i> Full Name
                        </label>
                        <input type="text" id="name" name="name" placeholder="Enter your full name" required>
                    </div>

                    <div class="form-group">
                        <label for="username">
                            <i class="fas fa-user-circle"></i> Username
                        </label>
                        <input type="text" id="username" name="username" placeholder="Create a unique username" required>
                    </div>

                    <div class="form-group">
                        <label for="email">
                            <i class="fas fa-envelope"></i> Email
                        </label>
                        <input type="email" id="email" name="email" placeholder="Enter your email address" required>
                    </div>

                    <div class="form-group">
                        <label for="password">
                            <i class="fas fa-lock"></i> Password
                        </label>
                        <input type="password" id="password" name="password" placeholder="Minimum 6 characters" required
                            minlength="6">
                    </div>

                    <button type="submit" name="setup_admin" value="1" class="btn-submit">
                        <i class="fas fa-check"></i> Create Admin Account
                    </button>

                    <div class="info-box">
                        <strong><i class="fas fa-info-circle"></i> Note:</strong> This will create your administrator account
                        with full access to the admin panel.
                    </div>
                </form>
            <?php else: ?>
                <div class="already-setup">
                    <i class="fas fa-check-circle" style="font-size: 2rem; margin-bottom: 10px; display: block;"></i>
                    <p><strong>Setup Complete!</strong></p>
                    <p style="margin-top: 10px; font-size: 0.9rem;">An admin account has already been created. You can now login
                        and access the admin panel.</p>
                </div>

                <div class="login-link">
                    <a href="login.php">
                        <i class="fas fa-arrow-right"></i> Go to Login
                    </a>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- Success Screen -->
        <?php if ($success): ?>
            <div class="info-box">
                <strong><i class="fas fa-check-circle"></i> Success!</strong>
                <p style="margin-top: 10px;">Your admin account has been created successfully.</p>
                <p style="margin-top: 8px; font-size: 0.9rem;">Username:
                    <strong><?php echo htmlspecialchars($_POST['username']); ?></strong></p>
                <p style="margin-top: 8px; font-size: 0.9rem;">You can now login and access the admin panel.</p>
            </div>

            <div class="login-link" style="margin-top: 30px;">
                <a href="login.php">
                    <i class="fas fa-sign-in-alt"></i> Login Now
                </a>
            </div>
        <?php endif; ?>

        <!-- Additional Info -->
        <?php if (!$has_admin && !$success): ?>
            <div class="info-box">
                <strong><i class="fas fa-lightbulb"></i> Admin Features:</strong>
                <ul style="list-style: none; margin-top: 10px;">
                    <li><i class="fas fa-check" style="color: #27ae60; margin-right: 5px;"></i> View all customer orders
                    </li>
                    <li><i class="fas fa-check" style="color: #27ae60; margin-right: 5px;"></i> Manage order status</li>
                    <li><i class="fas fa-check" style="color: #27ae60; margin-right: 5px;"></i> Track transactions</li>
                    <li><i class="fas fa-check" style="color: #27ae60; margin-right: 5px;"></i> Monitor customer discounts
                    </li>
                    <li><i class="fas fa-check" style="color: #27ae60; margin-right: 5px;"></i> View business analytics</li>
                </ul>
            </div>
        <?php endif; ?>
    </div>
</body>

</html>