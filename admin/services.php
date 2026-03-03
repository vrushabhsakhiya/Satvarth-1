<?php
require_once 'config.php'; // NOSONAR
requireManager();

define('SERVICE_IMG_PATH', 'images/services/');
$upload_dir = '../' . SERVICE_IMG_PATH;
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Handle Delete
if (isset($_GET['delete'])) {
    $stmt_img = $pdo->prepare("SELECT image FROM services WHERE id = ?");
    $stmt_img->execute([(int)$_GET['delete']]);
    $img_to_del = $stmt_img->fetchColumn();
    if ($img_to_del && file_exists('../' . $img_to_del)) {
        unlink('../' . $img_to_del);
    }

    $stmt = $pdo->prepare("DELETE FROM services WHERE id = ?");
    $stmt->execute([(int) $_GET['delete']]);
    logActivity("Delete Service", "Deleted service ID: " . $_GET['delete']);
    header("Location: services.php?msg=Deleted");
    exit;
}

// Handle Insert/Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'];
    $desc = $_POST['description'];
    $short_desc = $_POST['short_description'] ?? '';
    $features = $_POST['features'] ?? '';
    $icon = $_POST['icon'];

    $image_path = $_POST['existing_image'] ?? '';

    // Handle image removal
    if (isset($_POST['remove_image']) && $_POST['remove_image'] == '1') {
        if ($image_path && file_exists('../' . $image_path)) {
            unlink('../' . $image_path);
        }
        $image_path = '';
    }

    // Handle image upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $temp_name = $_FILES['image']['tmp_name'];
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $new_name = uniqid('svc_') . '.webp';

        if (optimizeImage($temp_name, $upload_dir . $new_name)) {
            if ($image_path && file_exists('../' . $image_path)) {
                unlink('../' . $image_path);
            }
            $image_path = SERVICE_IMG_PATH . $new_name;
        } else {
            $new_name = uniqid('svc_') . '.' . $ext;
            if (move_uploaded_file($temp_name, $upload_dir . $new_name)) {
                if ($image_path && file_exists('../' . $image_path)) {
                    unlink('../' . $image_path);
                }
                $image_path = SERVICE_IMG_PATH . $new_name;
            }
        }
    }

    if (!empty($_POST['id'])) {
        $stmt = $pdo->prepare("UPDATE services SET title=?, description=?, short_description=?, features=?, icon=?, image=? WHERE id=?");
        $stmt->execute([$title, $desc, $short_desc, $features, $icon, $image_path, $_POST['id']]);
        
        // Reset 6-hour notification timer on update
        $pdo->prepare("DELETE FROM email_queue WHERE item_type = 'service' AND item_id = ? AND status = 'pending'")->execute([$_POST['id']]);
        $scheduled_at = date('Y-m-d H:i:s', strtotime('+6 hours'));
        $pdo->prepare("INSERT INTO email_queue (item_type, item_id, scheduled_at) VALUES ('service', ?, ?)")->execute([$_POST['id'], $scheduled_at]);

        logActivity("Update Service", "Updated service title: " . $title);
        header("Location: services.php?msg=Updated");
    } else {
        $stmt = $pdo->prepare("INSERT INTO services (title, description, short_description, features, icon, image) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$title, $desc, $short_desc, $features, $icon, $image_path]);
        $service_id = $pdo->lastInsertId();

        // Queue notification with 6-hour delay
        $scheduled_at = date('Y-m-d H:i:s', strtotime('+6 hours'));
        $pdo->prepare("INSERT INTO email_queue (item_type, item_id, scheduled_at) VALUES ('service', ?, ?)")->execute([$service_id, $scheduled_at]);

        logActivity("Create Service", "Created new service titled: " . $title);
        header("Location: services.php?msg=Added");
    }
    exit;
}

$search = $_GET['search'] ?? '';
if (!empty($search)) {
    $stmt = $pdo->prepare("SELECT * FROM services WHERE title LIKE ? OR description LIKE ? ORDER BY id DESC");
    $stmt->execute(['%' . $search . '%', '%' . $search . '%']);
    $services = $stmt->fetchAll();
} else {
    $services = $pdo->query("SELECT * FROM services ORDER BY id DESC")->fetchAll();
}
$edit_service = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM services WHERE id = ?");
    $stmt->execute([(int) $_GET['edit']]);
    $edit_service = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Manage Services - Admin</title>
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
                    <i class="fas fa-briefcase me-2" style="color: #0dcaf0;"></i> Manage Business
                </h2>
            </nav>
            
            <div class="bg-black border-bottom border-dark px-4 pt-2 mb-4 d-flex" style="background: #0a0a0a !important;">
                <?php if(hasPermission('manage_settings')): ?>
                <a href="services.php" class="text-decoration-none px-4 py-2 bg-dark text-white border border-bottom-0 border-dark rounded-top me-1 fw-bold" style="opacity: 1;">Services</a>
                <a href="industries.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top me-1">Industries</a>
                <?php endif; ?>
                <?php if(hasPermission('manage_portfolio')): ?>
                <a href="portfolio.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top">Projects</a>
                <?php endif; ?>
            </div>
            
            <div class="px-4 pb-4">

                <?php if (isset($_GET['msg'])): ?>
                    <div class="alert alert-success">
                        <?= htmlspecialchars($_GET['msg']) ?> successfully!
                    </div>
                <?php endif; ?>

                <div class="row">
                    <!-- Form -->
                    <div class="col-md-4 order-md-2 mb-4 mb-md-0">
                        <div class="card p-3 shadow-sm">
                            <h5>
                                <?= $edit_service ? 'Edit Service' : 'Add New Service' ?>
                            </h5>
                            <form method="POST" enctype="multipart/form-data">
                                <?php if ($edit_service): ?>
                                    <input type="hidden" name="id" value="<?= $edit_service['id'] ?>">
                                    <input type="hidden" name="existing_image" value="<?= $edit_service['image'] ?>">
                                <?php endif; ?>
                                <div class="mb-3">
                                    <label for="svc_title">Title</label>
                                    <input type="text" id="svc_title" name="title" class="form-control" required
                                        value="<?= htmlspecialchars($edit_service['title'] ?? '') ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="svc_short_desc">Short Description</label>
                                    <textarea id="svc_short_desc" name="short_description" class="form-control"
                                        rows="2"><?= htmlspecialchars($edit_service['short_description'] ?? '') ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="svc_features">Highlights / Features (One per line for correct display)</label>
                                    <textarea id="svc_features" name="features" class="form-control" rows="3"
                                        placeholder="Feature 1&#10;Feature 2&#10;Feature 3"><?= htmlspecialchars($edit_service['features'] ?? '') ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="svc_description">Full Description</label>
                                    <textarea id="svc_description" name="description" class="form-control" rows="6"
                                        required><?= htmlspecialchars($edit_service['description'] ?? '') ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="image">Service Image (Optional - For Detail Page)</label>
                                    <?php if (!empty($edit_service['image'])): ?>
                                        <div class="mb-2">
                                            <img src="../<?= htmlspecialchars($edit_service['image']) ?>" alt="Service Preview" class="img-thumbnail" style="max-height: 100px;">
                                            <div class="form-check mt-1">
                                                <input class="form-check-input" type="checkbox" name="remove_image" value="1" id="remove_image">
                                                <label class="form-check-label text-danger" for="remove_image">Remove Image</label>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                    <input type="file" id="image" name="image" class="form-control" accept="image/*">
                                </div>
                                <div class="mb-3">
                                    <label for="svc_icon">Icon Category</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light" id="icon-preview">
                                            <i class="fas <?= htmlspecialchars($edit_service['icon'] ?? 'fa-circle') ?>"></i>
                                        </span>
                                        <select id="svc_icon" name="icon" class="form-select" required onchange="document.getElementById('icon-preview').innerHTML = '<i class=\'fas ' + this.value + '\'></i>'">
                                            <option value="">-- Select an Icon --</option>
                                            <?php
                                            $icon_list = [
                                                'fa-cloud' => 'Cloud',
                                                'fa-mobile-alt' => 'Mobile',
                                                'fa-laptop' => 'Laptop',
                                                'fa-laptop-code' => 'Web App / Software',
                                                'fa-globe' => 'Website / Web',
                                                'fa-network-wired' => 'ERP / Systems',
                                                'fa-server' => 'SaaS / Server',
                                                'fa-code-branch' => 'API / Integration',
                                                'fa-apple' => 'iOS / Apple',
                                                'fa-android' => 'Android',
                                                'fa-database' => 'Database',
                                                'fa-shopping-cart' => 'E-Commerce',
                                                'fa-cubes' => '3D Website',
                                                'fa-tools' => 'Maintenance',
                                                'fa-headset' => 'Support',
                                                'fa-paint-brush' => 'UI / UX Design',
                                                'fa-shield-alt' => 'Security',
                                                'fa-robot' => 'AI / Machine Learning'
                                            ];
                                            foreach ($icon_list as $cls => $label) {
                                                $selected = (($edit_service['icon'] ?? '') == $cls) ? 'selected' : '';
                                                echo "<option value=\"$cls\" $selected>$label</option>";
                                            }
                                            ?>
                                        </select>
                                    </div>
                                    <small class="text-muted mt-1 d-block">
                                        Selected icon will be automatically displayed on the website.
                                    </small>
                                </div>
                                <button type="submit" class="btn btn-primary w-100">
                                    <?= $edit_service ? 'Update Service' : 'Add Service' ?>
                                </button>
                                <?php if ($edit_service): ?>
                                    <a href="services.php" class="btn btn-secondary w-100 mt-2">Cancel Edit</a>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>

                    <!-- Table -->
                    <div class="col-md-8 order-md-1">
                        <div class="card p-3 shadow-sm">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="mb-0">Existing Services</h5>
                                <form class="d-flex" method="GET" style="max-width: 300px;">
                                    <input class="form-control form-control-sm me-2" type="search" name="search"
                                        placeholder="Search services..." value="<?= htmlspecialchars($search) ?>">
                                    <button class="btn btn-sm btn-outline-primary" type="submit">Search</button>
                                </form>
                            </div>
                            <table class="table table-striped table-hover mt-3">
                                <thead>
                                    <tr>
                                        <th>Icon</th>
                                        <th>Image</th>
                                        <th>Title</th>
                                        <th>Description</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($services as $svc): ?>
                                        <tr>
                                            <td><i class="fas <?= htmlspecialchars($svc['icon']) ?> fs-4" style="color:#0dcaf0;"></i></td>
                                            <td>
                                                <?php if(!empty($svc['image'])): ?>
                                                    <img src="../<?= htmlspecialchars($svc['image']) ?>" alt="" style="height: 40px; width: 40px; object-fit: cover; border-radius: 4px;">
                                                <?php else: ?>
                                                    <span class="text-muted small">No Img</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong><?= htmlspecialchars($svc['title']) ?></strong>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars(substr($svc['description'], 0, 50)) ?>...
                                            </td>
                                            <td>
                                                <div class="d-flex gap-2">
                                                    <a href="?edit=<?= $svc['id'] ?>" class="btn btn-sm btn-info text-white" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="?delete=<?= $svc['id'] ?>" class="btn btn-sm btn-danger"
                                                        onclick="return confirm('Are you sure?')" title="Delete">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div>
        </div>

    </div>
    </div>
</body>

</html>
