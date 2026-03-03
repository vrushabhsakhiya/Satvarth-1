<?php
require_once 'config.php'; // NOSONAR
$token = $_GET['token'] ?? '';
$error = '';
$msg = '';

if (empty($token)) {
    die("Invalid or missing token.");
}

// Find user with this token
$stmt = $pdo->prepare("SELECT * FROM users WHERE reset_token = ? AND reset_expiry > CURRENT_TIMESTAMP");
$stmt->execute([$token]);
$user = $stmt->fetch();

if (!$user) {
    $error = "The password reset link is invalid or has expired.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user) {
    $email = trim($_POST['email'] ?? $user['email']);
    
    // Auto-correct common typo 'gamil.com'
    if (strpos(strtolower($email), '@gamil.com') !== false) {
        $email = str_ireplace('@gamil.com', '@gmail.com', $email);
    }
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    if (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid Gmail address.";
    } else {
        // Check if new email is taken by someone else
        $email_check = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $email_check->execute([$email, $user['id']]);
        if ($email_check->fetch()) {
            $error = "This email is already registered to another account.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("UPDATE users SET password = ?, email = ?, reset_token = NULL, reset_expiry = NULL, force_password_change = 0 WHERE id = ?");
            $stmt->execute([$hashed_password, $email, $user['id']]);

            logActivity("Password Reset Successful", "Password and Email updated for user ID: " . $user['id']);
            $msg = "Your credentials have been updated successfully. <br>Login with: <strong>$email</strong> <br><a href='login.php' class='text-info'>Login here</a>";
            $user = null; // Prevent showing the form again
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Reset Password - Admin</title>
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

        .login-box {
            width: 400px;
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

        .btn-primary {
            padding: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 10px;
            background: #0d6efd;
            border: none;
        }

        h3 {
            font-family: 'Russo One', sans-serif;
            color: #ffffff;
            margin-bottom: 20px;
        }
    </style>
</head>

<body>
    <div class="login-box">
        <div class="text-center mb-4">
            <img src="../images/logo6.svg" alt="Logo" class="img-fluid mb-3" style="max-height: 50px;">
            <h3>Create New Password</h3>
        </div>

        <?php if ($msg): ?>
            <div class="alert alert-success">
                <?= $msg ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($user): ?>
            <form method="POST">

                <div class="mb-3">
                    <label for="password" class="form-label small text-muted">New Password</label>
                    <input type="password" id="password" name="password" class="form-control" required autofocus>
                </div>
                <div class="mb-3">
                    <label for="confirm_password" class="form-label small text-muted">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Reset Password</button>
            </form>
        <?php endif; ?>
    </div>
</body>

</html>
