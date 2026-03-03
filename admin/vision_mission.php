<?php
require_once 'config.php'; // NOSONAR
requireSuperAdmin();

$msg = '';
$upload_dir = '../images/about/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vision_title = $_POST['vision_title'];
    $vision_content = $_POST['vision_content'];
    $mission_title = $_POST['mission_title'];
    $mission_content = $_POST['mission_content'];

    try {
        // Handle Vision Image
        $vision_img_sql = "";
        if (!empty($_FILES['vision_image']['name'])) {
            $filename = time() . '_vision_' . $_FILES['vision_image']['name'];
            $dest = $upload_dir . $filename;
            if (move_uploaded_file($_FILES['vision_image']['tmp_name'], $dest)) {
                optimizeImage($dest, $dest);
                $final_path = 'images/about/' . $filename;
                $vision_img_sql = ", image = '$final_path'";
            }
        }

        // Handle Mission Image
        $mission_img_sql = "";
        if (!empty($_FILES['mission_image']['name'])) {
            $filename = time() . '_mission_' . $_FILES['mission_image']['name'];
            $dest = $upload_dir . $filename;
            if (move_uploaded_file($_FILES['mission_image']['tmp_name'], $dest)) {
                optimizeImage($dest, $dest);
                $final_path = 'images/about/' . $filename;
                $mission_img_sql = ", image = '$final_path'";
            }
        }

        $pdo->exec("UPDATE vision_mission SET title = " . $pdo->quote($vision_title) . ", content = " . $pdo->quote($vision_content) . " $vision_img_sql WHERE type = 'vision'");
        $pdo->exec("UPDATE vision_mission SET title = " . $pdo->quote($mission_title) . ", content = " . $pdo->quote($mission_content) . " $mission_img_sql WHERE type = 'mission'");

        logActivity("Update Vision/Mission", "Updated company vision and mission statements and images.");
        $msg = "Vision and Mission updated successfully.";
    } catch (Exception $e) {
        $msg = "Error: " . $e->getMessage();
    }
}

$stmt = $pdo->query("SELECT * FROM vision_mission");
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);
$vision = [];
$mission = [];
foreach ($data as $item) {
    if ($item['type'] === 'vision') {
        $vision = $item;
    }
    if ($item['type'] === 'mission') {
        $mission = $item;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Manage Vision & Mission - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
                <a href="legal_settings.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top me-1">Legal Content</a>
                <?php endif; ?>
                <?php if(hasPermission('manage_faqs') || isManager() || isSuperAdmin()): ?>
                <a href="faqs.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top me-1">Manage FAQs</a>
                <?php endif; ?>
                <?php if(isSuperAdmin()): ?>
                <a href="vision_mission.php" class="text-decoration-none px-4 py-2 bg-dark text-white border border-bottom-0 border-dark rounded-top fw-bold" style="opacity: 1;">Vision & Mission</a>
                <?php endif; ?>
            </div>
            
            <div class="px-4 pb-4">
            <?php if ($msg): ?>
                <div class="alert alert-info">
                    <?= $msg ?>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <div class="row">
                    <!-- Our Vision -->
                    <div class="col-md-6 mb-4">
                        <div class="card p-4 shadow-sm border-0"
                            style="background: #0a0a0a; border-left: 4px solid #0d6efd !important;">
                            <h4 class="mb-3 text-primary"><i class="fas fa-lightbulb me-2"></i> Our Vision</h4>
                            <div class="mb-3">
                                <label for="vision_title" class="form-label text-muted">Section Title</label>
                                <input type="text" id="vision_title" name="vision_title" class="form-control" required
                                    value="<?= htmlspecialchars($vision['title'] ?? 'Our Vision') ?>">
                            </div>
                            <div class="mb-3">
                                <label for="vision_content" class="form-label text-muted">Vision Statement</label>
                                <textarea id="vision_content" name="vision_content" class="form-control" rows="6"
                                    required><?= htmlspecialchars($vision['content'] ?? '') ?></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="vision_image" class="form-label text-muted">Vision Image</label>
                                <input type="file" id="vision_image" name="vision_image" class="form-control mb-2">
                                <?php if (!empty($vision['image'])): ?>
                                    <img src="../<?= $vision['image'] ?>" class="img-thumbnail" style="max-height: 100px;" alt="Vision">
                                <?php else: ?>
                                    <small class="text-muted">Displaying default: images/about/about-07.jpg</small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Our Mission -->
                    <div class="col-md-6 mb-4">
                        <div class="card p-4 shadow-sm border-0"
                            style="background: #0a0a0a; border-left: 4px solid #198754 !important;">
                            <h4 class="mb-3 text-success"><i class="fas fa-bullseye me-2"></i> Our Mission</h4>
                            <div class="mb-3">
                                <label for="mission_title" class="form-label text-muted">Section Title</label>
                                <input type="text" id="mission_title" name="mission_title" class="form-control" required
                                    value="<?= htmlspecialchars($mission['title'] ?? 'Our Mission') ?>">
                            </div>
                            <div class="mb-3">
                                <label for="mission_content" class="form-label text-muted">Mission Statement</label>
                                <textarea id="mission_content" name="mission_content" class="form-control" rows="6"
                                    required><?= htmlspecialchars($mission['content'] ?? '') ?></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="mission_image" class="form-label text-muted">Mission Image</label>
                                <input type="file" id="mission_image" name="mission_image" class="form-control mb-2">
                                <?php if (!empty($mission['image'])): ?>
                                    <img src="../<?= $mission['image'] ?>" class="img-thumbnail" style="max-height: 100px;" alt="Mission">
                                <?php else: ?>
                                    <small class="text-muted">Displaying default: images/about/about-01.jpg</small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary btn-lg px-5 shadow">
                            <i class="fas fa-save me-2"></i> Update Vision & Mission
                        </button>
                    </div>
                </div>
            </form>
            </div>
        </div>
    </div>
</body>

</html>
