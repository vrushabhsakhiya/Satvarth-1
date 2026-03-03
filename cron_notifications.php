<?php
require_once 'admin/config.php'; // NOSONAR
require_once 'admin/SimpleMailer.php'; // NOSONAR

// This script processes the email queue for notifications scheduled 6+ hours ago.
// In a real server, this would run via a cron job every hour.

try {
    // 1. Get SMTP Settings
    $stmt_smtp = $pdo->query("SELECT * FROM settings WHERE id = 1");
    $smtp = $stmt_smtp->fetch(PDO::FETCH_ASSOC);

    if (empty($smtp['smtp_host']) || empty($smtp['smtp_user'])) {
        die("SMTP not configured. Skipping notifications.");
    }

    $mailer = new SimpleMailer([
        'host' => $smtp['smtp_host'],
        'port' => $smtp['smtp_port'],
        'user' => $smtp['smtp_user'],
        'pass' => $smtp['smtp_pass'],
        'encryption' => $smtp['smtp_encryption'],
        'from_name' => 'Satvarth Updates'
    ]);

    // 2. Find pending items that are ready to be sent (scheduled_at <= now)
    $stmt = $pdo->prepare("SELECT * FROM email_queue WHERE status = 'pending' AND scheduled_at <= CURRENT_TIMESTAMP");
    $stmt->execute();
    $jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($jobs) === 0) {
        echo "No pending notifications ready to send.\n";
        exit;
    }

    // 3. Get all active subscribers
    $subscribers = $pdo->query("SELECT email FROM subscribers WHERE status = 'active'")->fetchAll(PDO::FETCH_COLUMN);
    
    if (count($subscribers) === 0) {
        echo "No active subscribers found.\n";
        exit;
    }

    foreach ($jobs as $job) {
        $subject = "";
        $message = "";
        $item_url = "";

        if ($job['item_type'] === 'blog') {
            $stmt_item = $pdo->prepare("SELECT title, subtitle, slug FROM blogs WHERE id = ?");
            $stmt_item->execute([$job['item_id']]);
            $item = $stmt_item->fetch(PDO::FETCH_ASSOC);
            if (!$item) {
                continue;
            }

            $subject = "New Blog Post: " . $item['title'];
            $item_url = "https://satvarth.com/blog/post/" . ($item['slug'] ?: $job['item_id']);
            $message = "
                <h2>" . htmlspecialchars($item['title']) . "</h2>
                <p><i>" . htmlspecialchars($item['subtitle']) . "</i></p>
                <p>We've just published a new article that we think you'll find valuable.</p>
                <a href='$item_url' style='display:inline-block; padding:10px 20px; background:#0dcaf0; color:#fff; text-decoration:none; border-radius:5px;'>Read Full Blog</a>
            ";
        } elseif ($job['item_type'] === 'service') {
            $stmt_item = $pdo->prepare("SELECT title, short_description, slug FROM services WHERE id = ?");
            $stmt_item->execute([$job['item_id']]);
            $item = $stmt_item->fetch(PDO::FETCH_ASSOC);
            if (!$item) {
                continue;
            }

            $subject = "New Service Launched: " . $item['title'];
            $item_url = "https://satvarth.com/service/" . ($item['slug'] ?: $job['item_id']);
            $message = "
                <h2>" . htmlspecialchars($item['title']) . "</h2>
                <p>" . htmlspecialchars($item['short_description']) . "</p>
                <p>We have expanded our capabilities! Check out our new service offering.</p>
                <a href='$item_url' style='display:inline-block; padding:10px 20px; background:#198754; color:#fff; text-decoration:none; border-radius:5px;'>View Service Details</a>
            ";
        }

        // Wrap message in professional template
        $full_body = "
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; color: #333;'>
                <div style='background: #000; padding: 20px; text-align: center; border-radius: 8px 8px 0 0;'>
                    <img src='https://satvarth.com/images/logo6.svg' alt='Satvarth' style='height: 40px;'>
                </div>
                <div style='padding: 20px; border: 1px solid #eee; border-top: none;'>
                    $message
                    <br><br>
                    <hr style='border: 0; border-top: 1px solid #eee;'>
                    <p style='font-size: 12px; color: #777;'>
                        This is a 6-hour delayed update to ensure you receive only the most polished content from Satvarth Solutions.<br>
                        <a href='https://satvarth.com/unsubscribe'>Unsubscribe</a> | <a href='https://satvarth.com/contact-us'>Support</a>
                    </p>
                </div>
            </div>
        ";

        // Send to all subscribers
        $errors = 0;
        foreach ($subscribers as $to) {
            if (!$mailer->send($to, $subject, $full_body, true)) {
                $errors++;
            }
        }

        // Mark as sent
        $pdo->prepare("UPDATE email_queue SET status = 'sent' WHERE id = ?")->execute([$job['id']]);
        echo "Processed job ID " . $job['id'] . " ($errors errors for " . count($subscribers) . " recipients)\n";
    }

} catch (Exception $e) {
    echo "Cron Error: " . $e->getMessage() . "\n";
}

