<?php
require_once 'admin/config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit;
}

$email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['status' => 'error', 'message' => 'Please provide a valid email address.']);
    exit;
}

try {
    // Check if already exists
    $stmt = $pdo->prepare("SELECT id FROM subscribers WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        echo json_encode(['status' => 'success', 'message' => 'You are already subscribed!']);
        exit;
    }

    // Insert new subscriber
    $stmt = $pdo->prepare("INSERT INTO subscribers (email) VALUES (?)");
    $stmt->execute([$email]);

    // Send a welcome email if SMTP is configured
    try {
        require_once 'admin/SimpleMailer.php';
        $stmt_smtp = $pdo->query("SELECT smtp_host, smtp_port, smtp_user, smtp_pass, smtp_encryption FROM settings WHERE id = 1");
        $smtp = $stmt_smtp->fetch(PDO::FETCH_ASSOC);

        if (!empty($smtp['smtp_host']) && !empty($smtp['smtp_user'])) {
            $mailer = new SimpleMailer([
                'host' => $smtp['smtp_host'],
                'port' => $smtp['smtp_port'],
                'user' => $smtp['smtp_user'],
                'pass' => $smtp['smtp_pass'],
                'encryption' => $smtp['smtp_encryption'],
                'from_name' => 'Satvarth Solutions'
            ]);

            $message = "
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;'>
                    <h2 style='color: #0dcaf0;'>Welcome to Satvarth!</h2>
                    <p>Hello,</p>
                    <p>Thank you for subscribing to our newsletter! You will now be the first to know about our latest blog posts, new services, and tech updates.</p>
                    <p>We promise to only send you high-value content (and we'll wait 6 hours after any update to make sure it's perfect!)</p>
                    <hr style='border: 0; border-top: 1px solid #eee;'>
                    <p style='font-size: 12px; color: #777;'>You received this because you signed up on <a href='https://satvarth.com'>satvarth.com</a>. If you wish to unsubscribe, please contact us.</p>
                </div>
            ";

            $mailer->send($email, "Welcome to Satvarth Newsletter!", $message, true);
        }
    } catch (Exception $e) {
        // Log smtp error but don't stop the subscription success
        error_log("Welcome Email Error: " . $e->getMessage());
    }

    echo json_encode(['status' => 'success', 'message' => 'Thank you for subscribing! Check your inbox for a welcome message.']);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error. Please try again later.']);
}
?>
