<?php
session_start();
include 'config.php';

if (isset($_SESSION['admin_id'])) {
    header("Location: login.php?admin_active=1");
    exit;
}

$message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username_or_email = trim($_POST['username_or_email']);
    $password = $_POST['password'];

    if (empty($username_or_email) || empty($password)) {
        $message = "All fields are required.";
    } else {
        $stmt = $conn->prepare("SELECT id, username, email, password, is_admin FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username_or_email, $username_or_email);
        $stmt->execute();
        $stmt->store_result();
        $stmt->bind_result($id, $username, $email, $hashed_password, $is_admin);

        if ($stmt->num_rows > 0) {
            $stmt->fetch();
            if (password_verify($password, $hashed_password)) {
                if ($is_admin) {
                    $_SESSION['admin_id'] = $id;
                    $_SESSION['admin_username'] = $username;
                    $_SESSION['admin_is_admin'] = 1;
                    header("Location: login.php?admin_active=1");
                    exit;
                } else {
                    $message = "This login page is for admin accounts only. Please use the regular user login.";
                }
            } else {
                $message = "Invalid password.";
            }
        } else {
            $message = "User not found.";
        }
        $stmt->close();
    }
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - MallowBites</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body.login-bg {
            background: #f7f7f7;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-container {
            background: #fff;
            border-radius: 24px;
            box-shadow: 0 8px 32px rgba(30, 127, 199, 0.13);
            padding: 48px 36px 36px 36px;
            max-width: 400px;
            width: 100%;
            text-align: center;
        }

        .login-title {
            font-size: 2rem;
            font-weight: 900;
            color: #0a2a47;
            margin-bottom: 18px;
        }

        .login-input {
            width: 100%;
            padding: 14px 18px;
            border-radius: 16px;
            border: 1.5px solid #7fd3f7;
            margin-bottom: 18px;
            font-size: 1.1rem;
            outline: none;
        }

        .login-btn {
            background: #2bb6e6;
            color: #fff;
            font-weight: 700;
            font-size: 1.2rem;
            border: none;
            border-radius: 20px;
            padding: 12px 32px;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.10);
            transition: background 0.2s, color 0.2s;
        }

        .login-btn:hover {
            background: #0a2a47;
            color: #fff;
        }

        .login-link {
            display: block;
            margin-top: 18px;
            color: #2bb6e6;
            text-decoration: none;
            font-weight: 700;
        }

        .login-link:hover {
            text-decoration: underline;
        }

        .message {
            color: red;
            margin-bottom: 18px;
        }
    </style>
</head>

<body class="login-bg">
    <div class="login-container">
        <div class="login-title">Admin Login</div>
        <?php if ($message): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>
        <form method="post">
            <input type="text" name="username_or_email" class="login-input" placeholder="Username or Email" required>
            <input type="password" name="password" class="login-input" placeholder="Password" required>
            <button type="submit" class="login-btn">Login</button>
        </form>
        <a href="login.php" class="login-link">User login</a>
    </div>
</body>

</html>