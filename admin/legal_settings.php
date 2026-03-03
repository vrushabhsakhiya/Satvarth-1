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
    $privacy_policy = $_POST['privacy_policy'] ?? '';
    $terms_and_conditions = $_POST['terms_and_conditions'] ?? '';

    $stmt = $pdo->prepare("UPDATE settings SET privacy_policy = ?, terms_and_conditions = ? WHERE id = 1");
    $stmt->execute([$privacy_policy, $terms_and_conditions]);

    header("Location: legal_settings.php?msg=Updated");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Legal Content Settings - Admin</title>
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
                <a href="settings.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top me-1">General Settings</a>
                <a href="branches.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top me-1">Manage Branches</a>
                <a href="update_sitemap.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top me-1">SEO & Sitemap</a>
                <a href="legal_settings.php" class="text-decoration-none px-4 py-2 bg-dark text-white border border-bottom-0 border-dark rounded-top me-1 fw-bold" style="opacity: 1;">Legal Content</a>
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
                    <div class="alert alert-success">
                        Legal settings <?= htmlspecialchars($_GET['msg']) ?> successfully!
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="row">
                        <div class="col-lg-9">
                            <div class="settings-section">
                                <div class="d-flex justify-content-between align-items-center mb-4">
                                    <h4 class="mb-0 text-info"><i class="fas fa-file-contract me-2"></i>Legal Compliance Content</h4>
                                    <button type="submit" class="btn btn-primary px-5 fw-bold">
                                        <i class="fas fa-save me-2"></i> Save Changes
                                    </button>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 border-end border-dark">
                                        <div class="mb-3">
                                            <label for="privacy_policy" class="fw-bold mb-2">Privacy Policy Body Content</label>
                                            <textarea id="privacy_policy" name="privacy_policy" class="form-control" rows="20" style="background: #1a1a1a; color: #fff; font-family: monospace;"><?= htmlspecialchars($settings['privacy_policy'] ?? '') ?></textarea>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="terms_and_conditions" class="fw-bold mb-2">Terms and Conditions Body Content</label>
                                            <textarea id="terms_and_conditions" name="terms_and_conditions" class="form-control" rows="20" style="background: #1a1a1a; color: #fff; font-family: monospace;"><?= htmlspecialchars($settings['terms_and_conditions'] ?? '') ?></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Premium Helper Guide -->
                        <div class="col-lg-3">
                            <div class="settings-section h-100">
                                <h5 class="text-warning mb-3"><i class="fas fa-lightbulb me-2"></i> Admin Note</h5>
                                <p class="small text-muted mb-4">You can use standard <b>HTML tags</b> to format your legal documents. The website will automatically render these styles.</p>
                                
                                <h6 class="text-white mb-2 small fw-bold text-uppercase">Suggested Tags:</h6>
                                <ul class="list-unstyled mb-0">
                                    <li class="mb-3">
                                        <code class="text-info d-block mb-1">&lt;h3&gt;...&lt;/h3&gt;</code>
                                        <span class="small text-muted">Main Headings</span>
                                    </li>
                                    <li class="mb-3">
                                        <code class="text-info d-block mb-1">&lt;h4&gt;...&lt;/h4&gt;</code>
                                        <span class="small text-muted">Sub-headings</span>
                                    </li>
                                    <li class="mb-3">
                                        <code class="text-info d-block mb-1">&lt;p&gt;...&lt;/p&gt;</code>
                                        <span class="small text-muted">Normal Paragraphs</span>
                                    </li>
                                    <li class="mb-3">
                                        <code class="text-info d-block mb-1">&lt;b&gt;...&lt;/b&gt;</code>
                                        <span class="small text-muted"><b>Bold Text</b></span>
                                    </li>
                                    <li class="mb-3">
                                        <code class="text-info d-block mb-1">&lt;u&gt;...&lt;/u&gt;</code>
                                        <span class="small text-muted"><u>Underline</u></span>
                                    </li>
                                    <li class="mb-3">
                                        <code class="text-info d-block mb-1">&lt;ul&gt;&lt;li&gt;...&lt;/li&gt;&lt;/ul&gt;</code>
                                        <span class="small text-muted">Bulleted Lists</span>
                                    </li>
                                    <li>
                                        <code class="text-info d-block mb-1">&lt;br&gt;</code>
                                        <span class="small text-muted">Single Line Break</span>
                                    </li>
                                </ul>
                                
                                <div class="mt-4 p-2 rounded bg-dark border border-secondary">
                                    <p class="mb-0 x-small text-warning" style="font-size: 0.75rem;">
                                        <i class="fas fa-info-circle me-1"></i> Tip: Use headings to make your policy easy for AdSense reviewers to read!
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
