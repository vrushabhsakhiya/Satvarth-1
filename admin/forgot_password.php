<?php
require_once 'config.php'; // NOSONAR
$msg = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    // Auto-correct common typo 'gamil.com'
    if (strpos(strtolower($email), '@gamil.com') !== false) {
        $email = str_ireplace('@gamil.com', '@gmail.com', $email);
    }

    if (!empty($email)) {
        // Validate email format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        } else {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user) {
                // Generate token
                $token = bin2hex(random_bytes(32));
                // Set expiry to 1 hour
                $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));

                $stmt = $pdo->prepare("UPDATE users SET reset_token = ?, reset_expiry = ? WHERE id = ?");
                $stmt->execute([$token, $expiry, $user['id']]);

                $reset_link = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/reset_password.php?token=" . $token;

                // Send email
                $subject = "Password Reset - Satvarth Admin";
                $message = "You have requested a password reset.\r\n\r\nClick the link below to reset your password (valid for 10 minutes):\r\n" . $reset_link . "\r\n\r\nIf you did not request this, please ignore this email.";
                
                // Professional headers for better deliverability to Gmail
                $headers = "From: no-reply@satvarth.com\r\n" .
                    "Reply-To: no-reply@satvarth.com\r\n" .
                    "X-Mailer: PHP/" . phpversion() . "\r\n" .
                    "Content-Type: text/plain; charset=UTF-8\r\n";

                // Send via SMTP using SimpleMailer (same as contact form & welcome email)
                $mail_sent = false;
                try {
                    $stmt_s = $pdo->query(SQL_SETTINGS_BY_ID);
                    $conf = $stmt_s->fetch(PDO::FETCH_ASSOC);
                    
                    $mailer = new SimpleMailer([
                        'host' => $conf['smtp_host'] ?? '',
                        'port' => $conf['smtp_port'] ?? 587,
                        'user' => $conf['smtp_user'] ?? '',
                        'pass' => $conf['smtp_pass'] ?? '',
                        'encryption' => $conf['smtp_encryption'] ?? 'tls',
                        'from_email' => $conf['email_address'] ?? 'no-reply@satvarth.com',
                        'from_name' => 'Satvarth Admin'
                    ]);
                    
                    $mail_sent = $mailer->send($email, $subject, $message);
                } catch (Exception $e) {
                    // Fallback to PHP mail()
                    $mail_sent = @mail($email, $subject, $message, $headers);
                }

                if ($mail_sent) {
                    logActivity("Password Reset Requested", "Token generated and email sent to: $email");
                    $msg = "A reset link has been sent to your email inbox. Please check your email (including spam folder).";
                } else {
                    // Log for debugging
                    $log_entry = "--- PASSWORD RESET EMAIL AT " . date('Y-m-d H:i:s') . " ---\n";
                    $log_entry .= "To: $email\nSubject: $subject\n$message\n--------------------------------------------\n\n";
                    file_put_contents(__DIR__ . '/simulated_emails.log', $log_entry, FILE_APPEND);
                    
                    logActivity("Password Reset Requested", "Token generated but email delivery failed for: $email");
                    $msg = "A reset link has been generated. If the email doesn't arrive, check spam folder or contact the administrator.";
                }
            } else {
                // User explicitly wants to show email not found
                $error = "Email not found in our records. Please check and try again.";
            }
        }
    } else {
        $error = "Please enter your email address.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Forgot Password - Admin</title>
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

        .alert {
            border-radius: 6px;
            font-size: 0.9rem;
        }
    </style>
</head>

<body>
    <div class="login-box">
        <div class="text-center mb-4">
            <img src="../images/logo6.svg" alt="Logo" class="img-fluid mb-3" style="max-height: 50px;">
            <h3>Reset Password</h3>
            <p class="text-muted small">Enter your Gmail address to receive a reset link.</p>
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

        <form method="POST">
            <div class="mb-3">
                <label for="email" class="form-label small text-muted">Gmail Address</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="yourname@gmail.com" required
                    autofocus>
            </div>
            <button type="submit" class="btn btn-primary w-100">Send Reset Link</button>
            <div class="text-center mt-3">
                <a href="login.php" class="text-decoration-none small" style="color: #77BEFF;">Back to Login</a>
            </div>
        </form>
    </div>
</body>

</html>
