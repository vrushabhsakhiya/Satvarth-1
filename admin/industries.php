<?php
require_once 'config.php'; // NOSONAR
requireManager();

define('IMAGE_PREFIX', 'images/');
define('INDUSTRIES_DIR', 'industries/');

$upload_dir = '../' . IMAGE_PREFIX . INDUSTRIES_DIR;
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];

    // First, get the name of the industry to find related projects
    $stmt = $pdo->prepare("SELECT name FROM industries WHERE id = ?");
    $stmt->execute([$id]);
    $industry_name = $stmt->fetchColumn();

    if ($industry_name) {
        // 1. Delete matching projects and their images
        $stmt_p = $pdo->prepare("SELECT image FROM case_studies WHERE category = ?");
        $stmt_p->execute([$industry_name]);
        $project_images = $stmt_p->fetchAll(PDO::FETCH_COLUMN);
        foreach ($project_images as $img) {
            if ($img && file_exists('../' . $img) && strpos($img, IMAGE_PREFIX) === 0) {
                unlink('../' . $img);
            }
        }
        $pdo->prepare("DELETE FROM case_studies WHERE category = ?")->execute([$industry_name]);

        // 2. Clean up Blogs
        $pdo->prepare("UPDATE blogs SET category = 'General' WHERE category = ?")->execute([$industry_name]);

        // 3. Delete industry banner image
        $stmt_i = $pdo->prepare("SELECT banner_image FROM industries WHERE id = ?");
        $stmt_i->execute([$id]);
        $banner = $stmt_i->fetchColumn();
        if ($banner && file_exists('../' . $banner) && strpos($banner, IMAGE_PREFIX) === 0) {
            unlink('../' . $banner);
        }

        // 4. Try to delete matching static page (legacy cleanup)
        // e.g. "Health Care" -> "healthcare.php"
        $file_slug = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $industry_name));
        $static_page = '../' . $file_slug . '.php';
        if (file_exists($static_page) && !in_array($file_slug, ['index', 'contact', 'about', 'portfolio', 'blog', 'service'])) {
            unlink($static_page);
        }

        // 5. Delete the industry itself
        $stmt = $pdo->prepare("DELETE FROM industries WHERE id = ?");
        $stmt->execute([$id]);

        logActivity("Delete Industry", "Deleted industry ($industry_name), associated projects, related blogs, and potential static files.");
        header("Location: industries.php?msg=Deleted");
    } else {
        header("Location: industries.php?error=NotFound");
    }
    exit;
}

// Handle Insert/Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $desc = $_POST['description'] ?? '';
    $id = $_POST['id'] ?? null;
    $image_path = $_POST['existing_image'] ?? '';

    // Handle image removal
    if (isset($_POST['remove_image']) && $_POST['remove_image'] == '1') {
        if ($image_path && file_exists('../' . $image_path) && strpos($image_path, IMAGE_PREFIX) === 0) {
            unlink('../' . $image_path);
        }
        $image_path = '';
    }

    if (isset($_FILES['banner_image']) && $_FILES['banner_image']['error'] == 0) {
        $temp_name = $_FILES['banner_image']['tmp_name'];
        $new_name = uniqid('ind_') . '.webp';

        if (optimizeImage($temp_name, $upload_dir . $new_name)) {
            if ($image_path && file_exists('../' . $image_path) && strpos($image_path, IMAGE_PREFIX) === 0) {
                unlink('../' . $image_path);
            }
            $image_path = IMAGE_PREFIX . INDUSTRIES_DIR . $new_name;
        } else {
            $ext = pathinfo($_FILES['banner_image']['name'], PATHINFO_EXTENSION);
            $new_name = uniqid('ind_') . '.' . $ext;
            if (move_uploaded_file($temp_name, $upload_dir . $new_name)) {
                if ($image_path && file_exists('../' . $image_path) && strpos($image_path, IMAGE_PREFIX) === 0) {
                    unlink('../' . $image_path);
                }
                $image_path = IMAGE_PREFIX . INDUSTRIES_DIR . $new_name;
            }
        }
    }

    if ($id) {
        // Fetch old name to sync projects/blogs
        $stmt_old = $pdo->prepare("SELECT name FROM industries WHERE id = ?");
        $stmt_old->execute([$id]);
        $old_name = $stmt_old->fetchColumn();

        $stmt = $pdo->prepare("UPDATE industries SET name=?, description=?, banner_image=? WHERE id=?");
        $stmt->execute([$name, $desc, $image_path, $id]);

        // Sync name changes across other tables
        if ($old_name && $old_name !== $name) {
            $pdo->prepare("UPDATE case_studies SET category = ? WHERE category = ?")->execute([$name, $old_name]);
            $pdo->prepare("UPDATE blogs SET category = ? WHERE category = ?")->execute([$name, $old_name]);
        }

        logActivity("Update Industry", "Updated industry: " . $name);
        header("Location: industries.php?msg=Updated");
    } else {
        $stmt = $pdo->prepare("INSERT INTO industries (name, description, banner_image) VALUES (?, ?, ?)");
        $stmt->execute([$name, $desc, $image_path]);
        logActivity("Create Industry", "Created new industry: " . $name);
        header("Location: industries.php?msg=Added");
    }
    exit;
}

$search = $_GET['search'] ?? '';
if (!empty($search)) {
    $stmt = $pdo->prepare("SELECT * FROM industries WHERE name LIKE ? OR description LIKE ? ORDER BY id DESC");
    $stmt->execute(['%' . $search . '%', '%' . $search . '%']);
    $industries = $stmt->fetchAll();
} else {
    $industries = $pdo->query("SELECT * FROM industries ORDER BY id DESC")->fetchAll();
}
$edit_ind = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM industries WHERE id = ?");
    $stmt->execute([(int) $_GET['edit']]);
    $edit_ind = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Manage Industries - Admin</title>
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
                <a href="services.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top me-1">Services</a>
                <a href="industries.php" class="text-decoration-none px-4 py-2 bg-dark text-white border border-bottom-0 border-dark rounded-top me-1 fw-bold" style="opacity: 1;">Industries</a>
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
                    <div class="col-md-4 order-md-2 mb-4 mb-md-0">
                        <div class="card p-3 shadow-sm">
                            <h5>
                                <?= $edit_ind ? 'Edit Industry' : 'Add New Industry' ?>
                            </h5>
                            <form method="POST" enctype="multipart/form-data">
                                <?php if ($edit_ind): ?>
                                    <input type="hidden" name="id" value="<?= $edit_ind['id'] ?>">
                                    <input type="hidden" name="existing_image" value="<?= $edit_ind['banner_image'] ?>">
                                <?php endif; ?>
                                <div class="mb-3">
                                    <label for="lbl_name">Industry Name (e.g. Healthcare)</label>
                                    <input type="text"  id="lbl_name" name="name" class="form-control" required
                                        value="<?= htmlspecialchars($edit_ind['name'] ?? '') ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="lbl_description">Description (Optional intro for industry page)</label>
                                    <textarea  id="lbl_description" name="description" class="form-control"
                                        rows="3"><?= htmlspecialchars($edit_ind['description'] ?? '') ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="lbl_banner_image">Banner Image (Optional overrides default banner)</label>
                                    <input type="file"  id="lbl_banner_image" name="banner_image" class="form-control" accept="image/*">
                                    <?php if ($edit_ind && !empty($edit_ind['banner_image'])): ?>
                                        <div class="mt-2 d-flex align-items-center">
                                            <img alt="Industry Banner" src="../<?= htmlspecialchars($edit_ind['banner_image']) ?>" width="80"
                                                class="rounded me-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="remove_image"
                                                    value="1" id="removeImageCheck">
                                                <label class="form-check-label text-danger" for="removeImageCheck">
                                                    Remove Current Image
                                                </label>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <button type="submit" class="btn btn-primary w-100">
                                    <?= $edit_ind ? 'Update Industry' : 'Create Industry' ?>
                                </button>
                                <?php if ($edit_ind): ?>
                                    <a href="industries.php" class="btn btn-secondary w-100 mt-2">Cancel</a>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>

                    <div class="col-md-8 order-md-1">
                        <div class="card p-3 shadow-sm" style="max-height: 800px; overflow-y: auto;">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="mb-0">Existing Industries</h5>
                                <form class="d-flex" method="GET" style="max-width: 300px;">
                                    <input class="form-control form-control-sm me-2" type="search" name="search"
                                        placeholder="Search industries..." value="<?= htmlspecialchars($search) ?>">
                                    <button class="btn btn-sm btn-outline-primary" type="submit">Search</button>
                                </form>
                            </div>
                            <table class="table table-striped table-hover mt-3">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Description</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($industries as $ind): ?>
                                        <tr>
                                            <td class="align-middle fw-bold">
                                                <?= htmlspecialchars($ind['name']) ?>
                                            </td>
                                            <td class="align-middle">
                                                <?= htmlspecialchars(substr($ind['description'], 0, 50)) ?>...
                                            </td>
                                            <td class="align-middle">
                                                <div class="d-flex gap-2">
                                                    <a href="?edit=<?= $ind['id'] ?>"
                                                        class="btn btn-sm btn-info text-white"><i
                                                            class="fas fa-edit"></i></a>
                                                    <a href="?delete=<?= $ind['id'] ?>" class="btn btn-sm btn-danger"
                                                        onclick="return confirm('WARNING: This will permanently DELETE this industry, ALL associated Projects/Case Studies, and their images. This action cannot be undone. Proceed?')"><i
                                                            class="fas fa-trash"></i></a>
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
