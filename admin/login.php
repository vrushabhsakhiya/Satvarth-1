<?php
require_once 'config.php'; // NOSONAR
require_once 'JWTHelper.php'; // NOSONAR
if (isLoggedIn()) {
    header("Location: index.php");
    exit;
}

$error = '';

// Brute force protection setup
if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
}
if (!isset($_SESSION['last_login_attempt'])) {
    $_SESSION['last_login_attempt'] = time();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Cross-Site Request Forgery (CSRF) Protection
    $submitted_csrf = $_POST['csrf_token'] ?? '';
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $submitted_csrf)) {
        die("Security error: Invalid CSRF token.");
    }

    $email = trim($_POST['email'] ?? '');
    // Auto-correct common typo 'gamil.com'
    if (strpos(strtolower($email), '@gamil.com') !== false) {
        $email = str_ireplace('@gamil.com', '@gmail.com', $email);
    }
    $password = $_POST['password'] ?? '';

    // 2. Database-based Brute Force Protection
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? OR username = ?");
    $stmt->execute([$email, $email]);
    $user = $stmt->fetch();

    if ($user) {
        // Check if account is locked
        if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
            $diff = strtotime($user['locked_until']) - time();
            $error = "Account is locked due to multiple failed attempts. Please try again in " . ceil($diff / 60) . " minutes.";
        }
    } else {
        // Delay response slightly to prevent timing attacks
        usleep(50000);
        $error = "Invalid email or password!";
    }

    if (empty($error)) {
        if ($user && password_verify($password, $user['password'])) {
            // SUCCESSFUL PASSWORD VERIFICATION
            
            // Generate 6-digit 2FA Code
            $two_fa_code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $two_fa_expiry = date('Y-m-d H:i:s', strtotime('+2 minutes'));
            
            // Save to DB
            $stmt = $pdo->prepare("UPDATE users SET failed_attempts = 0, locked_until = NULL, two_fa_code = ?, two_fa_expiry = ? WHERE id = ?");
            $stmt->execute([$two_fa_code, $two_fa_expiry, $user['id']]);
            
            // Send Code via Email
            send2FACode($user['email'], $two_fa_code);
            
            // Set session for 2FA verification page
            $_SESSION['admin_2fa_pending'] = true;
            $_SESSION['admin_2fa_user_id'] = $user['id'];
            $_SESSION['admin_2fa_email'] = $user['email'];
            
            header("Location: two_fa.php");
            exit;
        } else {
            // FAILED PASSWORD
            logActivity("Failed Login Attempt", "Email: $email");
            
            if ($user) {
                $new_attempts = ($user['failed_attempts'] ?? 0) + 1;
                $lock_until = null;
                
                if ($new_attempts >= 5) {
                    $lock_until = date('Y-m-d H:i:s', strtotime('+15 minutes'));
                    $error = "Too many failed attempts. Your account has been locked for 15 minutes.";
                } else {
                    $error = "Invalid email or password! Attempts remaining: " . (5 - $new_attempts);
                }
                
                $stmt = $pdo->prepare("UPDATE users SET failed_attempts = ?, locked_until = ? WHERE id = ?");
                $stmt->execute([$new_attempts, $lock_until, $user['id']]);
            } else {
                $error = "Invalid email or password!";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Admin Login</title>
    <!-- Use basic Bootstrap 5 for quick decent styling -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@300;400;500;600;700&family=Russo+One&display=swap"
        rel="stylesheet">
    <style>
        body {
            font-family: 'Jost', sans-serif;
            background: #040404;
            color: #e0e0e0;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
        }

        h1,
        h2,
        h3,
        h4,
        h5,
        h6 {
            font-family: 'Russo One', sans-serif;
            color: #ffffff;
            letter-spacing: 0.5px;
        }

        .login-box {
            width: 380px;
            background: #0a0a0a;
            padding: 40px 30px;
            border-radius: 10px;
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.8);
            border: 1px solid #1f1f1f;
        }

        .form-control {
            background-color: #141414 !important;
            border: 1px solid #333 !important;
            color: #ffffff !important;
            padding: 12px;
        }

        .form-control:focus {
            background-color: #1a1a1a !important;
            border-color: #0d6efd !important;
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25) !important;
            color: #ffffff !important;
        }

        label {
            color: #b0b0b0;
            font-weight: 500;
            margin-bottom: 6px;
        }

        .btn-primary {
            padding: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 10px;
        }

        .alert-danger {
            background-color: rgba(220, 53, 69, 0.15);
            color: #ff6b7e;
            border: 1px solid rgba(220, 53, 69, 0.3);
            border-radius: 6px;
        }
    </style>
</head>

<body>
    <div class="login-box">
        <div class="text-center mb-4">
            <img src="../images/logo6.svg" alt="Satvarth Logo" class="img-fluid mb-3" style="max-height: 60px;">
            <h3>Admin Login</h3>
        </div>
        <?php if ($error): ?>
            <div class="alert alert-danger p-2">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
            <div class="mb-3">
                <label for="email"> Email Address</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="example@gmail.com" required
                    autofocus>
            </div>
            <div class="mb-3">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Login</button>
            <div class="text-center mt-3">
                <a href="forgot_password.php" class="text-decoration-none small" style="color: #77BEFF;">Forgot
                    Password?</a>
            </div>
        </form>
    </div>
</body>

</html>
