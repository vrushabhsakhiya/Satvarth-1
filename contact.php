<?php
/**
 * Dynamic Contact Form Handler
 *
 * This script handles contact form submissions with PHPMailer integration
 * and fallback to PHP mail() function.
 */

// Load configuration
require_once 'email-config.php'; // NOSONAR

define('JSON_CONTENT', 'Content-Type: application/json');
define('DATE_FORMAT', 'Y-m-d H:i:s');
require_once 'admin/config.php'; // NOSONAR

// Enable error reporting based on debug mode
if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Start session for CSRF protection
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Response array
$response = array('success' => false, 'message' => '');

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF Token validation
    if (ENABLE_CSRF_PROTECTION && (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token'])) {
        $response['message'] = 'Invalid security token. Please refresh the page and try again.';
        header(JSON_CONTENT);
        echo json_encode($response);
        exit;
    }

    // Rate limiting (basic implementation)
    if (ENABLE_RATE_LIMITING) {
        $user_ip = $_SERVER['REMOTE_ADDR'];
        if (!in_array($user_ip, RATE_LIMIT_IP_WHITELIST)) {
            $rate_limit_file = 'rate_limit_' . md5($user_ip) . '.txt';
            $current_time = time();
            $submissions = array();

            if (file_exists($rate_limit_file)) {
                $submissions = json_decode(file_get_contents($rate_limit_file), true) ?: array();
            }

            // Remove submissions older than 1 hour
            $submissions = array_filter($submissions, function ($timestamp) use ($current_time) {
                return ($current_time - $timestamp) < 3600;
            });

            if (count($submissions) >= MAX_SUBMISSIONS_PER_HOUR) {
                $response['message'] = 'Too many submissions. Please try again later.';
                header(JSON_CONTENT);
                echo json_encode($response);
                exit;
            }

            $submissions[] = $current_time;
            file_put_contents($rate_limit_file, json_encode($submissions));
        }
    }

    // Sanitize and validate input
    $name = trim(htmlspecialchars($_POST['name'] ?? '', ENT_QUOTES, 'UTF-8'));
    $email = trim(filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL) ?? '');
    $phone = trim(htmlspecialchars($_POST['phone'] ?? '', ENT_QUOTES, 'UTF-8'));
    $subject = trim(htmlspecialchars($_POST['subject'] ?? '', ENT_QUOTES, 'UTF-8'));
    $service = trim(htmlspecialchars($_POST['service'] ?? '', ENT_QUOTES, 'UTF-8'));
    $message = trim(htmlspecialchars($_POST['message'] ?? '', ENT_QUOTES, 'UTF-8'));

    // Validation
    $errors = array();

    if (empty($name) || strlen($name) < MIN_NAME_LENGTH) {
        $errors[] = 'Name is required and must be at least ' . MIN_NAME_LENGTH . ' characters long.';
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email address is required.';
    }
    if (empty($message) || strlen($message) < MIN_MESSAGE_LENGTH) {
        $errors[] = 'Message is required and must be at least ' . MIN_MESSAGE_LENGTH . ' characters long.';
    }
    if (strlen($message) > MAX_MESSAGE_LENGTH) {
        $errors[] = 'Message is too long. Maximum ' . MAX_MESSAGE_LENGTH . ' characters allowed.';
    }

    // If there are validation errors
    if (!empty($errors)) {
        $response['message'] = implode(' ', $errors);
        header(JSON_CONTENT);
        echo json_encode($response);
        exit;
    }

    // Save to Database
    $dbSaved = false;
    try {
        $stmt_inquiry = $pdo->prepare("INSERT INTO inquiries (name, email, phone, subject, service, message) VALUES (?, ?, ?, ?, ?, ?)");
        $dbSaved = $stmt_inquiry->execute([$name, $email, $phone, $subject, $service, $message]);
    } catch (Exception $e) {
        // Log error but continue with email
        error_log("Database Error (Inquiry Save): " . $e->getMessage());
    }

    // Use SimpleMailer with DB settings
    $emailSent = false;
    try {
        $stmt_s = $pdo->query("SELECT * FROM settings WHERE id = 1");
        $conf = $stmt_s->fetch(PDO::FETCH_ASSOC);

        $mailer = new SimpleMailer([
            'host' => $conf['smtp_host'] ?? SMTP_HOST,
            'port' => $conf['smtp_port'] ?? SMTP_PORT,
            'user' => $conf['smtp_user'] ?? SMTP_USERNAME,
            'pass' => $conf['smtp_pass'] ?? SMTP_PASSWORD,
            'encryption' => $conf['smtp_encryption'] ?? SMTP_ENCRYPTION,
            'from_email' => SMTP_USERNAME,
            'from_name' => $name
        ]);

        if (!empty($subject)) {
            $subject_suffix = $subject;
        } else {
            $subject_suffix = 'New Inquiry' . (!empty($service) ? " for $service" : "");
        }
        $emailSent = $mailer->send(
            $conf['email_address'] ?? RECIPIENT_EMAIL,
            FORM_SUBJECT_PREFIX . $subject_suffix,
            "Name: $name\nEmail: $email\nPhone: $phone\nService: $service\n\n$message",
            true
        );
    } catch (Exception $e) {
        $errorMessage = $e->getMessage();
        error_log("Mailer Error: " . $errorMessage);
    }

    // Fallback if SimpleMailer failed
    if (!$emailSent) {
        $to = RECIPIENT_EMAIL;
        if (!empty($subject)) {
            $subject_suffix = $subject;
        } else {
            $subject_suffix = 'New Inquiry' . (!empty($service) ? " for $service" : "");
        }
        $email_subject = FORM_SUBJECT_PREFIX . $subject_suffix;
        $headers = "From: " . $email . "\r\n" . "Reply-To: " . $email;
        $email_body = "Name: $name\nEmail: $email\nPhone: $phone\nService: $service\n\n$message";
        $emailSent = @mail($to, $email_subject, $email_body, $headers);
    }

    // Send response - Success if DB saved OR Email sent
    if ($dbSaved || $emailSent) {
        $response['success'] = true;
        $response['message'] = 'Thank you! Your message has been received. Our team will contact you soon.';
    } else {
        $response['message'] = 'Sorry, there was an error processing your request. Please try again later.';
    }

} else {
    $response['message'] = 'Invalid request method.';
}

// Return JSON response
header(JSON_CONTENT);
echo json_encode($response);
