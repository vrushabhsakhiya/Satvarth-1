<?php
require_once 'config.php'; // NOSONAR
requireLogin();

if (!hasPermission('manage_settings')) {
    header("Location: unauthorized.php");
    exit;
}

// Fetch current settings
$stmt = $pdo->query("SELECT * FROM settings WHERE id = 1");
$settings = $stmt->fetch(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Collect all POST variables
    $fields = [
        'sidebar_title',
        'sidebar_description',
        'facebook_link',
        'instagram_link',
        'twitter_link',
        'google_link',
        'phone_number',
        'email_address',
        'sidebar_footer_text',
        'address',
        'whatsapp_number',
        'expert_developers',
        'projects_completed',
        'happy_customers',
        'maintenance_mode',
        'smtp_host',
        'smtp_port',
        'smtp_user',
        'smtp_pass',
        'smtp_encryption',
        'maintenance_end'
    ];

    // Construct business hours from select inputs
    $bh_day_start = $_POST['bh_day_start'] ?? 'Mon';
    $bh_day_end = $_POST['bh_day_end'] ?? 'Fri';
    $bh_open_h = $_POST['bh_open_h'] ?? '';
    $bh_open_ampm = $_POST['bh_open_ampm'] ?? '';
    $bh_close_h = $_POST['bh_close_h'] ?? '';
    $bh_close_ampm = $_POST['bh_close_ampm'] ?? '';

    $business_hours = "$bh_day_start - $bh_day_end $bh_open_h $bh_open_ampm - $bh_close_h $bh_close_ampm";
    if ($bh_day_start === 'Everyday') {
        $business_hours = "Everyday $bh_open_h $bh_open_ampm - $bh_close_h $bh_close_ampm";
    }
    $_POST['business_hours'] = trim($business_hours);

    $fields[] = 'business_hours';
    $_POST['maintenance_mode'] = isset($_POST['maintenance_mode']) ? 1 : 0;

    $updateData = [];
    foreach ($fields as $field) {
        $updateData[$field] = $_POST[$field] ?? '';
    }

    // Update db
    // Dynamic SQL Builder
    $sets = [];
    foreach ($fields as $field) {
        $sets[] = "$field = :$field";
    }
    $sql = "UPDATE settings SET " . implode(", ", $sets) . " WHERE id = 1";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($updateData);

    // If test email was requested
    if (isset($_POST['send_test'])) {
        $test_to = $_POST['test_recipient'] ?? $_POST['email_address'];
        try {
            $mailer = new SimpleMailer([
                'host' => $_POST['smtp_host'],
                'port' => $_POST['smtp_port'],
                'user' => $_POST['smtp_user'],
                'pass' => $_POST['smtp_pass'],
                'encryption' => $_POST['smtp_encryption'],
                'from_email' => $_POST['smtp_user'],
                'from_name' => 'Satvarth Test'
            ]);
            $sent = $mailer->send($test_to, "SMTP Test - Satvarth", "This is a test email to verify your SMTP settings are working correctly.");
            if ($sent) {
                header("Location: settings.php?msg=settings_updated_and_test_email_sent");
            } else {
                header("Location: settings.php?msg=settings_updated_but_test_failed");
            }
        } catch (Exception $e) {
            header("Location: settings.php?msg=error_" . urlencode($e->getMessage()));
        }
        exit;
    }

    header("Location: settings.php?msg=Updated");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Global Settings - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .settings-section {
            background-color: #0f0f0f !important;
            border: 1px solid #1f1f1f !important;
            color: #e0e0e0 !important;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.5) !important;
            padding: 30px;
            border-radius: 12px;
            margin-bottom: 30px;
        }
        
        /* Custom Switch Styling for Dark Mode */
        .form-switch .form-check-input {
            width: 3.5rem !important;
            height: 1.75rem !important;
            background-color: #333 !important;
            border-color: #444 !important;
            cursor: pointer;
            transition: background-position .15s ease-in-out, background-color .15s ease-in-out, border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }
        .form-switch .form-check-input:checked {
            background-color: #0dcaf0 !important;
            border-color: #0dcaf0 !important;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='-4 -4 8 8'%3e%3ccircle r='3' fill='%23fff'/%3e%3c/svg%3e") !important;
        }
        .form-switch .form-check-input:focus {
            box-shadow: 0 0 0 0.25rem rgba(13, 202, 240, 0.25) !important;
            border-color: #0dcaf0 !important;
        }
        .form-check-label {
            cursor: pointer;
            padding-left: 10px;
            font-size: 1.1rem;
            user-select: none;
        }
    </style>
</head>

<body>
    <div class="d-flex">
        <?php include_once 'sidebar.php'; // NOSONAR ?>

        <div class="flex-grow-1 bg-light">
            <style>
                .nav-tab-custom { opacity: 0.6; transition: opacity 0.3s; }
                .nav-tab-custom:hover, .nav-tab-custom:focus { opacity: 1; }
            </style>
            <!-- Top Navbar -->
            <nav class="navbar px-4 pt-4 pb-0"
                style="background: #0a0a0a; border-bottom: none; height: 100px; display: flex; align-items: center;">
                <h2 class="mb-0 fs-4 text-white w-100" style="letter-spacing: 0.5px;">
                    <i class="fas fa-cog me-2" style="color: #0dcaf0;"></i> Global Settings
                </h2>
            </nav>
            
            <div class="bg-black border-bottom border-dark px-4 pt-2 mb-4 d-flex" style="background: #0a0a0a !important;">
                <?php if(hasPermission('manage_settings')): ?>
                <a href="settings.php" class="text-decoration-none px-4 py-2 bg-dark text-white border border-bottom-0 border-dark rounded-top me-1 fw-bold" style="opacity: 1;">General Settings</a>
                <a href="branches.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top me-1">Manage Branches</a>
                <a href="update_sitemap.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top me-1">SEO & Sitemap</a>
                <a href="legal_settings.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top me-1">Legal Content</a>
<?php endif; ?>
                <?php if(hasPermission('manage_faqs') || isManager() || isSuperAdmin()): ?>
                <a href="faqs.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top me-1">Manage FAQs</a>
                <?php endif; ?>
                <?php if(isSuperAdmin()): ?>
                <a href="vision_mission.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top">Vision & Mission</a>
                <?php endif; ?>
            </div>
            <div class="px-4 pb-4">

                <?php if (isset($_GET['msg'])): ?>
                    <?php
                    $msg = $_GET['msg'];
                    $alertClass = 'alert-success';
                    $displayText = 'Settings updated successfully!';
                    
                    if ($msg === 'settings_updated_and_test_email_sent') {
                        $displayText = '<i class="fas fa-check-circle me-2"></i>Settings saved and test email sent successfully! Please check your inbox.';
                    } elseif ($msg === 'settings_updated_but_test_failed') {
                        $alertClass = 'alert-warning';
                        $displayText = '<i class="fas fa-exclamation-triangle me-2"></i>Settings saved, but the <strong>test email failed to send</strong>. Check your SMTP credentials or App Password.';
                    } elseif (strpos($msg, 'error_') === 0) {
                        $alertClass = 'alert-danger';
                        $displayText = '<i class="fas fa-times-circle me-2"></i><strong>Error:</strong> ' . htmlspecialchars(urldecode(substr($msg, 6)));
                    } elseif ($msg === 'Updated') {
                        $displayText = 'Settings updated successfully!';
                    } else {
                        $displayText = htmlspecialchars($msg);
                    }
                    ?>
                    <div class="alert <?= $alertClass ?> alert-dismissible fade show shadow-sm border-0 mb-4 py-3">
                        <?= $displayText ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="row">
                        <!-- Sidebar Settings -->
                        <div class="col-md-6">
                            <div class="settings-section">
                                <h4 class="mb-3 text-primary"><i class="fas fa-list me-2"></i>Sidebar Panel Content</h4>
                                <div class="mb-3">
                                    <label for="sidebar_title">Sidebar Title (Header)</label>
                                    <input type="text" id="sidebar_title" name="sidebar_title" class="form-control"
                                        value="<?= htmlspecialchars($settings['sidebar_title'] ?? '') ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="sidebar_description">Sidebar Description (About)</label>
                                    <textarea id="sidebar_description" name="sidebar_description" class="form-control"
                                        rows="4"><?= htmlspecialchars($settings['sidebar_description'] ?? '') ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="sidebar_footer_text">Sidebar Bottom Text (Collaboration)</label>
                                    <input type="text" id="sidebar_footer_text" name="sidebar_footer_text" class="form-control"
                                        value="<?= htmlspecialchars($settings['sidebar_footer_text'] ?? '') ?>">
                                </div>
                            </div>
                        </div>

                        <!-- Contact Settings -->
                        <div class="col-md-6">
                            <div class="settings-section">
                                <h4 class="mb-3 text-success"><i class="fas fa-address-book me-2"></i>Contact Details
                                </h4>
                                <div class="mb-3">
                                    <label for="phone_number">Primary Phone Number</label>
                                    <input type="text" id="phone_number" name="phone_number" class="form-control"
                                        value="<?= htmlspecialchars($settings['phone_number'] ?? '') ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="email_address">Primary Email Address</label>
                                    <input type="email" id="email_address" name="email_address" class="form-control"
                                        value="<?= htmlspecialchars($settings['email_address'] ?? '') ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="address">Physical Address</label>
                                    <textarea id="address" name="address" class="form-control"
                                        rows="2"><?= htmlspecialchars($settings['address'] ?? '') ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="bh_day_start">Business Hours</label>
                                    <?php
                                    // Parse existing business hours (Example format: "Mon - Fri 9:00 AM - 6:00 PM")
                                    $existing_bh = $settings['business_hours'] ?? '';
                                    $bh_day_start = 'Mon';
                                    $bh_day_end = 'Fri';
                                    $bh_open_h = '9:00';
                                    $bh_open_ampm = 'AM';
                                    $bh_close_h = '6:00';
                                    $bh_close_ampm = 'PM';
                                    $days_of_week = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

                                    if (!empty($existing_bh) && preg_match('/^([a-z]+)\s*-\s*([a-z]+)\s+([\d:]+)\s+(AM|PM)\s+-\s+([\d:]+)\s+(AM|PM)$/i', $existing_bh, $matches)) {
                                        $bh_day_start = trim($matches[1]);
                                        $bh_day_end = trim($matches[2]);
                                        $bh_open_h = trim($matches[3]);
                                        $bh_open_ampm = strtoupper(trim($matches[4]));
                                        $bh_close_h = trim($matches[5]);
                                        $bh_close_ampm = strtoupper(trim($matches[6]));
                                    } elseif (!empty($existing_bh) && preg_match('/^([a-z]+)\s+([\d:]+)\s+(AM|PM)\s+-\s+([\d:]+)\s+(AM|PM)$/i', $existing_bh, $matches)) {
                                        // e.g. "Everyday 9:00 AM - 6:00 PM"
                                        $bh_day_start = trim($matches[1]);
                                        $bh_day_end = trim($matches[1]);
                                        $bh_open_h = trim($matches[2]);
                                        $bh_open_ampm = strtoupper(trim($matches[3]));
                                        $bh_close_h = trim($matches[4]);
                                        $bh_close_ampm = strtoupper(trim($matches[5]));
                                    }
                                    ?>
                                    <div class="row g-2 align-items-center mb-2">
                                        <div class="col-6 col-md-5">
                                            <select id="bh_day_start" name="bh_day_start" class="form-select">
                                                <?php foreach ($days_of_week as $day): ?>
                                                <option value="<?= $day ?>" <?= $bh_day_start === $day ? 'selected' : '' ?>><?= $day ?></option>
                                                <?php endforeach; ?>
                                                <option value="Everyday" <?= $bh_day_start === 'Everyday' ? 'selected' : '' ?>>Everyday</option>
                                            </select>
                                        </div>
                                        <div class="col-12 col-md-2 text-center">
                                            <span>to</span>
                                        </div>
                                        <div class="col-6 col-md-5">
                                            <select id="bh_day_end" name="bh_day_end" class="form-select">
                                                <?php foreach ($days_of_week as $day): ?>
                                                <option value="<?= $day ?>" <?= $bh_day_end === $day ? 'selected' : '' ?>><?= $day ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="row g-2 align-items-center">
                                        <div class="col-6 col-md-3">
                                            <select name="bh_open_h" class="form-select">
                                                <?php for ($i = 1; $i <= 12; $i++): ?>
                                                    <option value="<?= $i ?>:00" <?= $bh_open_h === "$i:00" ? 'selected' : '' ?>>
                                                        <?= $i ?>:00
                                                    </option>
                                                    <option value="<?= $i ?>:30" <?= $bh_open_h === "$i:30" ? 'selected' : '' ?>>
                                                        <?= $i ?>:30
                                                    </option>
                                                <?php endfor; ?>
                                            </select>
                                        </div>
                                        <div class="col-6 col-md-2">
                                            <select name="bh_open_ampm" class="form-select">
                                                <option value="AM" <?= $bh_open_ampm === 'AM' ? 'selected' : '' ?>>AM
                                                </option>
                                                <option value="PM" <?= $bh_open_ampm === 'PM' ? 'selected' : '' ?>>PM
                                                </option>
                                            </select>
                                        </div>
                                        <div class="col-12 col-md-1 text-center">
                                            <span>to</span>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <select name="bh_close_h" class="form-select">
                                                <?php for ($i = 1; $i <= 12; $i++): ?>
                                                    <option value="<?= $i ?>:00" <?= $bh_close_h === "$i:00" ? 'selected' : '' ?>>
                                                        <?= $i ?>:00
                                                    </option>
                                                    <option value="<?= $i ?>:30" <?= $bh_close_h === "$i:30" ? 'selected' : '' ?>>
                                                        <?= $i ?>:30
                                                    </option>
                                                <?php endfor; ?>
                                            </select>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <select name="bh_close_ampm" class="form-select">
                                                <option value="AM" <?= $bh_close_ampm === 'AM' ? 'selected' : '' ?>>AM
                                                </option>
                                                <option value="PM" <?= $bh_close_ampm === 'PM' ? 'selected' : '' ?>>PM
                                                </option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Social Settings -->
                        <div class="col-md-6">
                            <div class="settings-section">
                                <h4 class="mb-3 text-info"><i class="fas fa-share-alt me-2"></i>Social Media Links</h4>
                                <div class="mb-3">
                                    <label for="facebook_link"><i class="fab fa-facebook-f me-1"></i> Facebook URL</label>
                                    <input type="text" id="facebook_link" name="facebook_link" class="form-control"
                                        value="<?= htmlspecialchars($settings['facebook_link'] ?? '') ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="instagram_link"><i class="fab fa-instagram me-1"></i> Instagram URL</label>
                                    <input type="text" id="instagram_link" name="instagram_link" class="form-control"
                                        value="<?= htmlspecialchars($settings['instagram_link'] ?? '') ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="twitter_link"><i class="fab fa-twitter me-1"></i> Twitter (X) URL</label>
                                    <input type="text" id="twitter_link" name="twitter_link" class="form-control"
                                        value="<?= htmlspecialchars($settings['twitter_link'] ?? '') ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="google_link"><i class="fab fa-google me-1"></i> Google URL</label>
                                    <input type="text" id="google_link" name="google_link" class="form-control"
                                        value="<?= htmlspecialchars($settings['google_link'] ?? '') ?>">
                                </div>
                            </div>
                        </div>

                        <!-- Real SMTP Settings -->
                        <div class="col-md-6">
                            <div class="settings-section">
                                <h4 class="mb-3 text-info"><i class="fas fa-envelope-open-text me-2"></i>SMTP Mail Settings (Real Emails)</h4>
                                <p class="text-muted small mb-3">Configure your SMTP server to send real emails to Outlook/Gmail.</p>
                                <div class="mb-3">
                                    <label for="smtp_host">SMTP Host</label>
                                    <input type="text" id="smtp_host" name="smtp_host" class="form-control" placeholder="e.g. smtp.gmail.com"
                                        value="<?= htmlspecialchars($settings['smtp_host'] ?? '') ?>">
                                </div>
                                <div class="row g-2">
                                    <div class="col-md-8">
                                        <div class="mb-3">
                                            <label for="smtp_port">SMTP Port</label>
                                            <input type="number" id="smtp_port" name="smtp_port" class="form-control" placeholder="587"
                                                value="<?= htmlspecialchars($settings['smtp_port'] ?? '587') ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label for="smtp_encryption">Encryption</label>
                                            <select id="smtp_encryption" name="smtp_encryption" class="form-select">
                                                <option value="tls" <?= ($settings['smtp_encryption'] ?? 'tls') == 'tls' ? 'selected' : '' ?>>TLS</option>
                                                <option value="ssl" <?= ($settings['smtp_encryption'] ?? '') == 'ssl' ? 'selected' : '' ?>>SSL</option>
                                                <option value="none" <?= ($settings['smtp_encryption'] ?? '') == 'none' ? 'selected' : '' ?>>None</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="smtp_user">SMTP Username (Email)</label>
                                    <input type="text" id="smtp_user" name="smtp_user" class="form-control"
                                        value="<?= htmlspecialchars($settings['smtp_user'] ?? '') ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="smtp_pass">SMTP Password / App Password</label>
                                    <div class="input-group">
                                        <input type="password" id="smtp_pass" name="smtp_pass" class="form-control"
                                            value="<?= htmlspecialchars($settings['smtp_pass'] ?? '') ?>">
                                        <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('smtp_pass')">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                <button type="button" class="btn btn-outline-info w-100 mt-2" data-bs-toggle="modal" data-bs-target="#smtpGuideModal">
                                    <i class="fas fa-info-circle me-2"></i> How to Setup SMTP?
                                </button>

                                <hr class="border-secondary opacity-50 my-4">
                                <h6 class="text-white mb-2"><i class="fas fa-vial me-2"></i>Verify Connection</h6>
                                <div class="input-group">
                                    <input type="email" name="test_recipient" class="form-control" placeholder="Test email to..." value="<?= htmlspecialchars($settings['email_address'] ?? '') ?>">
                                    <button type="submit" name="send_test" class="btn btn-info px-4">
                                        <i class="fas fa-paper-plane me-2"></i>Send Test
                                    </button>
                                </div>
                                <small class="text-muted mt-2 d-block">This will save your current settings and attempt to send a test email.</small>
                            </div>
                        </div>

                        <!-- Counter Settings -->
                        <div class="col-md-6">
                            <div class="settings-section">
                                <h4 class="mb-3 text-danger"><i class="fas fa-chart-line me-2"></i>Homepage Counters</h4>
                                <div class="mb-3">
                                    <label for="expert_developers">Expert Developers (e.g. 16+)</label>
                                    <input type="text" id="expert_developers" name="expert_developers" class="form-control"
                                        value="<?= htmlspecialchars($settings['expert_developers'] ?? '16') ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="projects_completed">Projects Completed (e.g. 300+)</label>
                                    <input type="text" id="projects_completed" name="projects_completed" class="form-control"
                                        value="<?= htmlspecialchars($settings['projects_completed'] ?? '300') ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="happy_customers">Happy Customers (e.g. 100+)</label>
                                    <input type="text" id="happy_customers" name="happy_customers" class="form-control"
                                        value="<?= htmlspecialchars($settings['happy_customers'] ?? '100') ?>">
                                </div>
                            </div>
                        </div>

                        <!-- App Settings -->
                        <div class="col-md-6">
                            <div class="settings-section">
                                <h4 class="mb-3 text-warning"><i class="fab fa-whatsapp me-2"></i>WhatsApp Integration
                                </h4>
                                <div class="mb-3">
                                    <label for="whatsapp_number">WhatsApp Number (Include country code, no +, e.g. 919999999999)</label>
                                    <input type="text" id="whatsapp_number" name="whatsapp_number" class="form-control"
                                        value="<?= htmlspecialchars($settings['whatsapp_number'] ?? '') ?>">
                                </div>

                                <hr class="mt-4 mb-4">
                                
                                <h4 class="mb-3 text-secondary"><i class="fas fa-tools me-2"></i>Site Status</h4>
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" id="maintenance_mode" name="maintenance_mode" value="1" <?= ($settings['maintenance_mode'] ?? 0) ? 'checked' : '' ?>>
                                    <label class="form-check-label text-white" for="maintenance_mode">Enable Maintenance Mode</label>
                                    <div class="small text-muted">When enabled, visitors will see a Coming Soon page. Admins can still access the site.</div>
                                </div>
                                <div class="mb-3">
                                    <label for="maintenance_end" class="small fw-bold">Coming Soon Timer (End Date)</label>
                                    <input type="datetime-local" id="maintenance_end" name="maintenance_end" class="form-control"
                                        value="<?= htmlspecialchars($settings['maintenance_end'] ?? '') ?>">
                                    <div class="small text-muted mt-1">Set when the site will be back. A countdown timer will show on the Coming Soon page.</div>
                                </div>

                                <?php if(isSuperAdmin()): ?>
                                <hr class="mt-4 mb-4">
                                <h4 class="mb-3 text-warning"><i class="fas fa-database me-2"></i>Data Security</h4>
                                <a href="backup.php" class="btn btn-outline-warning w-100 py-2">
                                    <i class="fas fa-download me-2"></i> Manage Database Backups
                                </a>
                                <?php endif; ?>

                                <hr class="mt-4 mb-4">

                                <button type="submit" class="btn btn-primary w-100 py-3 mt-4"
                                    style="font-size: 1.1rem; font-weight: bold;">
                                    <i class="fas fa-save me-2"></i> Save All Global Settings
                                </button>
                            </div>
                        </div>



                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- SMTP Setup Guide Modal -->
    <div class="modal fade" id="smtpGuideModal" tabindex="-1" aria-labelledby="smtpGuideModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content" style="background: #0f0f0f; border: 1px solid #333; color: #e0e0e0;">
                <div class="modal-header border-bottom border-dark" style="background: #151515;">
                    <h5 class="modal-title text-info" id="smtpGuideModalLabel">
                        <i class="fas fa-envelope-open-text me-2"></i> SMTP Configuration Guide
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-4">
                        <div class="col-md-6 border-end border-dark">
                            <h6 class="fw-bold mb-3" style="color: #4285F4;">
                                <i class="fab fa-google me-2"></i> Gmail Setup
                            </h6>
                            <ol class="small text-muted" style="line-height: 1.6;">
                                <li>Enable <b class="text-white">2-Step Verification</b> in Google.</li>
                                <li>Search for <b class="text-white">"App Passwords"</b> in settings.</li>
                                <li>Create a new password for <b class="text-white">"Mail"</b>.</li>
                                <li>Copy the <b class="text-info">16-character code</b> to the Password field.</li>
                            </ol>
                            <div class="mt-3 p-3 rounded" style="background: #1a1a1a; border: 1px solid #222;">
                                <table class="table table-sm table-borderless mb-0 small text-white">
                                    <tr><th scope="row" class="text-muted">Host</th><td>smtp.gmail.com</td></tr>
                                    <tr><th scope="row" class="text-muted">Port</th><td>587</td></tr>
                                    <tr><th scope="row" class="text-muted">Encryption</th><td>TLS</td></tr>
                                </table>
                            </div>
                        </div>
                        <div class="col-md-6 ps-md-4">
                            <h6 class="fw-bold mb-3" style="color: #0078d4;">
                                <i class="fab fa-microsoft me-2"></i> Outlook / Office 365
                            </h6>
                            <ol class="small text-muted" style="line-height: 1.6;">
                                <li>Use your regular login or an <b class="text-white">App Password</b>.</li>
                                <li>Ensure <b class="text-white">Authenticated SMTP</b> is active in Admin.</li>
                                <li>Try <b class="text-white">STARTTLS</b> if TLS fails.</li>
                            </ol>
                            <div class="mt-3 p-3 rounded" style="background: #1a1a1a; border: 1px solid #222;">
                                <table class="table table-sm table-borderless mb-0 small text-white">
                                    <tr><th scope="row" class="text-muted">Host</th><td>smtp.office365.com</td></tr>
                                    <tr><th scope="row" class="text-muted">Port</th><td>587</td></tr>
                                    <tr><th scope="row" class="text-muted">Encryption</th><td>TLS</td></tr>
                                </table>
                            </div>
                        </div>
                    </div>

                    <hr class="border-dark opacity-100">

                    <!-- Technical Knowledge Base -->
                    <div class="row mt-4">
                        <div class="col-12 mb-3">
                            <h6 class="text-warning fw-bold"><i class="fas fa-microchip me-2"></i> Technical Knowledge Base</h6>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 rounded h-100" style="background: #151515; border: 1px solid #222;">
                                <div class="text-info small fw-bold mb-2">SMTP HOST</div>
                                <p class="x-small text-muted mb-0">The address of the mail server (the "Post Office"). It tells the website exactly where to send the data.</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 rounded h-100" style="background: #151515; border: 1px solid #222;">
                                <div class="text-info small fw-bold mb-2">COMMON PORTS</div>
                                <ul class="list-unstyled x-small text-muted mb-0">
                                    <li class="mb-1"><b class="text-white">587:</b> Modern & Secure (Standard).</li>
                                    <li class="mb-1"><b class="text-white">465:</b> Legacy SSL (Old).</li>
                                    <li><b class="text-white">25:</b> Basic/Internal (Not secure).</li>
                                </ul>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 rounded h-100" style="background: #151515; border: 1px solid #222;">
                                <div class="text-info small fw-bold mb-2">ENCRYPTION</div>
                                <ul class="list-unstyled x-small text-muted mb-0">
                                    <li class="mb-1"><b class="text-white">TLS:</b> Strong, modern security.</li>
                                    <li><b class="text-white">SSL:</b> Older encryption method.</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top border-dark" style="background: #151515;">
                    <button type="button" class="btn btn-outline-secondary px-4" data-bs-dismiss="modal">Close Guide</button>
                    <a href="https://support.google.com/mail/answer/185833" target="_blank" class="btn btn-outline-info px-4">
                        <i class="fas fa-external-link-alt me-1"></i> More Info
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const icon = event.currentTarget.querySelector('i');
            if (field.type === "password") {
                field.type = "text";
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                field.type = "password";
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
    </script>
</body>

</html>
