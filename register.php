<?php
session_start();
include 'config.php';

if (isset($_SESSION['user_id'])) {
    header("Location: profile.php");
    exit;
}

$message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validation
    if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        $message = "All fields are required.";
    } elseif ($password !== $confirm_password) {
        $message = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $message = "Password must be at least 6 characters.";
    } else {
        // Check if username or email exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $message = "Username or email already exists.";
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Insert user
            $stmt = $conn->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $username, $email, $hashed_password);

            if ($stmt->execute()) {
                $message = "Registration successful! <a href='login.php'>Login here</a>";
            } else {
                $message = "Error: " . $stmt->error;
            }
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
    <title>Create Account - MallowBites</title>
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
        <div class="login-title">Create Your Account</div>
        <div id="form-message" class="message"><?php echo $message; ?></div>
        <form id="register-form" method="post">
            <input type="text" name="username" class="login-input" placeholder="Username"
                value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required>
            <input type="email" name="email" class="login-input" placeholder="Email"
                value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
            <input type="password" name="password" id="password" class="login-input" placeholder="Password" required>
            <input type="password" name="confirm_password" id="confirm_password" class="login-input"
                placeholder="Confirm Password" required>
            <button type="submit" class="login-btn">Register</button>
        </form>
        <a href="login.php" class="login-link">Already have an account? Sign in</a>
    </div>
    <script>
        const form = document.getElementById('register-form');
        const password = document.getElementById('password');
        const confirmPassword = document.getElementById('confirm_password');
        const formMessage = document.getElementById('form-message');

        function updateMessage(text) {
            formMessage.textContent = text;
            formMessage.style.display = text ? 'block' : 'none';
        }

        function checkPasswordMatch() {
            if (password.value && confirmPassword.value && password.value !== confirmPassword.value) {
                updateMessage('Passwords do not match.');
                return false;
            }
            if (formMessage.textContent === 'Passwords do not match.') {
                updateMessage('');
            }
            return true;
        }

        password.addEventListener('input', checkPasswordMatch);
        confirmPassword.addEventListener('input', checkPasswordMatch);

        form.addEventListener('submit', function (event) {
            if (!checkPasswordMatch()) {
                event.preventDefault();
                confirmPassword.focus();
            }
        });
    </script>
</body>

</html>