<?php
require_once 'config.php'; // NOSONAR
require_once 'JWTHelper.php'; // NOSONAR

// Check if 2FA is actually pending
if (!isset($_SESSION['admin_2fa_pending']) || $_SESSION['admin_2fa_pending'] !== true) {
    header("Location: login.php");
    exit;
}

$error = '';
$user_id = $_SESSION['admin_2fa_user_id'];
$email = $_SESSION['admin_2fa_email'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF Protection
    $submitted_csrf = $_POST['csrf_token'] ?? '';
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $submitted_csrf)) {
        die("Security error: Invalid CSRF token.");
    }

    // HANDLE RESEND REQUEST
    if (isset($_POST['resend'])) {
        // Rate limit resend (e.g. every 30 seconds)
        if (isset($_SESSION['last_2fa_resend']) && (time() - $_SESSION['last_2fa_resend'] < 30)) {
            $error = "Please wait before requesting another code.";
        } else {
            $new_code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $new_expiry = date('Y-m-d H:i:s', strtotime('+2 minutes'));
            
            $stmt = $pdo->prepare("UPDATE users SET two_fa_code = ?, two_fa_expiry = ? WHERE id = ?");
            if ($stmt->execute([$new_code, $new_expiry, $user_id])) {
                send2FACode($email, $new_code);
                $_SESSION['last_2fa_resend'] = time();
                $msg = "A new code has been sent to your email.";
            } else {
                $error = "Failed to regenerate code. Please try again.";
            }
        }
    } else {
        // HANDLE VERIFICATION
        $code = trim($_POST['code'] ?? '');

        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();

        if ($user && $user['locked_until'] && strtotime($user['locked_until']) > time()) {
            $error = "Account is locked due to multiple failed attempts. Please try again later.";
        } elseif ($user && $user['two_fa_code'] === $code && strtotime($user['two_fa_expiry']) > time()) {
            // SUCCESS: Verify 2FA
            unset($_SESSION['admin_2fa_pending']);
            unset($_SESSION['admin_2fa_user_id']);
            unset($_SESSION['admin_2fa_email']);
            unset($_SESSION['last_2fa_resend']);

            // Finalize login
            session_regenerate_id(true);
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_username'] = $user['username'];
            $_SESSION['admin_email'] = $user['email'];
            $_SESSION['admin_id'] = $user['id'];
            $_SESSION['admin_role'] = $user['role'] ?? 'manager';

            // Clear 2FA from DB and reset failed attempts
            $stmt = $pdo->prepare("UPDATE users SET two_fa_code = NULL, two_fa_expiry = NULL, failed_attempts = 0 WHERE id = ?");
            $stmt->execute([$user['id']]);

            // Generate JWT Token
            $jwt_payload = [
                'user_id' => $user['id'],
                'username' => $user['username'],
                'role' => $_SESSION['admin_role'],
                'exp' => time() + (60 * 60) // 1 hour expiration per user request
            ];
            $_SESSION['admin_jwt'] = JWTHelper::encode($jwt_payload);

            sendLoginNotification($user['email'], $user['username']);

            if (isset($user['force_password_change']) && $user['force_password_change'] == 1) {
                $_SESSION['force_change'] = true;
                header("Location: profile.php?msg=first_login");
            } else {
                header("Location: index.php");
            }
            exit;
        } else {
            logActivity("Failed 2FA Attempt", "User ID: $user_id");
            if ($user && strtotime($user['two_fa_expiry']) < time()) {
                $error = "Verification code expired. Please request a new one.";
            } elseif ($user) {
                $new_attempts = ($user['failed_attempts'] ?? 0) + 1;
                $lock_until = null;
                
                if ($new_attempts >= 3) {
                    $lock_until = date('Y-m-d H:i:s', strtotime('+3 hours'));
                    $error = "Too many failed attempts. Your account has been locked for 3 hours.";
                    
                    $stmt = $pdo->prepare("UPDATE users SET failed_attempts = ?, locked_until = ?, two_fa_code = NULL, two_fa_expiry = NULL WHERE id = ?");
                    $stmt->execute([$new_attempts, $lock_until, $user['id']]);
                    
                    // Boot them to login
                    unset($_SESSION['admin_2fa_pending'], $_SESSION['admin_2fa_user_id'], $_SESSION['admin_2fa_email'], $_SESSION['last_2fa_resend']);
                } else {
                    $error = "Invalid verification code! Attempts remaining: " . (3 - $new_attempts);
                    $stmt = $pdo->prepare("UPDATE users SET failed_attempts = ? WHERE id = ?");
                    $stmt->execute([$new_attempts, $user['id']]);
                }
            } else {
                $error = "Invalid or expired verification code.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>2FA Verification - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@300;400;500;600;700&family=Russo+One&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Jost', sans-serif; background: #040404; color: #e0e0e0; display: flex; align-items: center; justify-content: center; height: 100vh; }
        .login-box { width: 400px; background: #0a0a0a; padding: 40px 30px; border-radius: 10px; box-shadow: 0 4px 30px rgba(0,0,0,0.8); border: 1px solid #1f1f1f; }
        .form-control { background-color: #141414 !important; border: 1px solid #333 !important; color: #ffffff !important; padding: 12px; text-align: center; letter-spacing: 5px; font-size: 1.5rem; font-weight: bold; }
        .btn-primary { padding: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; margin-top: 10px; }
        h3 { font-family: 'Russo One', sans-serif; color: #ffffff; margin-bottom: 20px; }
        .resend-btn { background: none; border: none; color: #77BEFF; font-size: 0.85rem; padding: 0; text-decoration: underline; cursor: pointer; }
        .resend-btn:hover { color: #ffffff; }
    </style>
</head>
<body>
    <div class="login-box text-center">
        <img src="../images/logo6.svg" alt="Logo" class="img-fluid mb-3" style="max-height: 50px;">
        <h3>Verify Identity</h3>
        <p class="text-muted small">We've sent a 6-digit code to:<br><strong><?= htmlspecialchars($email) ?></strong></p>
        <p class="text-warning x-small">Note: This code will expire in <strong>2 minutes</strong>.</p>

        <?php if (isset($msg)): ?>
            <div class="alert alert-success p-2 small"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>

        <?php if (isset($error) && $error): ?>
            <div class="alert alert-danger p-2 small"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
            <div class="mb-4">
                <input type="text" name="code" class="form-control" placeholder="000000" maxlength="6" required autofocus autocomplete="off">
            </div>
            <button type="submit" class="btn btn-primary w-100">Verify & Login</button>
        </form>

        <form method="POST" class="mt-4">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
            <p class="text-muted small">Didn't receive code?
                <button type="submit" name="resend" class="resend-btn">Resend New Code</button>
            </p>
        </form>

        <div class="mt-2">
            <a href="logout.php" class="text-decoration-none small" style="color: #77BEFF;">Cancel & Go Back</a>
        </div>
    </div>
</body>
</html>
