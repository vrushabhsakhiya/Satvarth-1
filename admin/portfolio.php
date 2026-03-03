<?php
require_once 'config.php'; // NOSONAR
requireLogin();

if (!hasPermission('manage_portfolio')) {
    header("Location: unauthorized.php");
    exit;
}

define('IMAGE_PREFIX', 'images/');
define('PORTFOLIO_DIR', 'portfolio/');

$upload_dir = '../' . IMAGE_PREFIX . PORTFOLIO_DIR;
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Handle Delete
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("SELECT image FROM case_studies WHERE id = ?");
    $stmt->execute([(int) $_GET['delete']]);
    $cs = $stmt->fetch();

    $stmt = $pdo->prepare("DELETE FROM case_studies WHERE id = ?");
    $stmt->execute([(int) $_GET['delete']]);
    logActivity("Delete Project", "Deleted project ID: " . $_GET['delete']);
    header("Location: portfolio.php?msg=Deleted");
    exit;
}

// Handle Insert/Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'];
    $category = $_POST['category'];
    $description = $_POST['description'];
    $link = $_POST['link'];
    $challenge = $_POST['challenge'] ?? '';
    $solution = $_POST['solution'] ?? '';
    $technologies = $_POST['technologies'] ?? '';
    $project_date = $_POST['project_date'] ?? '';
    $client_name = $_POST['client_name'] ?? '';
    $is_product = isset($_POST['is_product']) ? 1 : 0;

    $image_path = $_POST['existing_image'] ?? '';

    // Handle image removal
    if (isset($_POST['remove_image']) && $_POST['remove_image'] == '1') {
        if ($image_path && file_exists('../' . $image_path) && strpos($image_path, IMAGE_PREFIX) === 0) {
            unlink('../' . $image_path);
        }
        $image_path = '';
    }

    // Handle image upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $temp_name = $_FILES['image']['tmp_name'];
        $new_name = uniqid('port_') . '.webp';

        if (optimizeImage($temp_name, $upload_dir . $new_name)) {
            if ($image_path && file_exists('../' . $image_path) && strpos($image_path, IMAGE_PREFIX) === 0) {
                unlink('../' . $image_path);
            }
            $image_path = IMAGE_PREFIX . PORTFOLIO_DIR . $new_name;
        } else {
            $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $new_name = uniqid('port_') . '.' . $ext;
            if (move_uploaded_file($temp_name, $upload_dir . $new_name)) {
                if ($image_path && file_exists('../' . $image_path) && strpos($image_path, IMAGE_PREFIX) === 0) {
                    unlink('../' . $image_path);
                }
                $image_path = IMAGE_PREFIX . PORTFOLIO_DIR . $new_name;
            }
        }
    }

    if (!empty($_POST['id'])) {
        $stmt = $pdo->prepare("UPDATE case_studies SET title=?, category=?, description=?, link=?, image=?, challenge=?, solution=?, technologies=?, project_date=?, client_name=?, is_product=? WHERE id=?");
        $stmt->execute([$title, $category, $description, $link, $image_path, $challenge, $solution, $technologies, $project_date, $client_name, $is_product, $_POST['id']]);
        logActivity("Update Project", "Updated project: " . $title);
        header("Location: portfolio.php?msg=Updated");
    } else {
        $stmt = $pdo->prepare("INSERT INTO case_studies (title, category, description, link, image, challenge, solution, technologies, project_date, client_name, is_product) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$title, $category, $description, $link, $image_path, $challenge, $solution, $technologies, $project_date, $client_name, $is_product]);
        logActivity("Create Project", "Created new project: " . $title);
        header("Location: portfolio.php?msg=Added");
    }
    exit;
}

$search = $_GET['search'] ?? '';
if (!empty($search)) {
    $stmt = $pdo->prepare("SELECT * FROM case_studies WHERE title LIKE ? OR category LIKE ? OR description LIKE ? ORDER BY id DESC");
    $stmt->execute(['%' . $search . '%', '%' . $search . '%', '%' . $search . '%']);
    $case_studies = $stmt->fetchAll();
} else {
    $case_studies = $pdo->query("SELECT * FROM case_studies ORDER BY id DESC")->fetchAll();
}
$edit_cs = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM case_studies WHERE id = ?");
    $stmt->execute([(int) $_GET['edit']]);
    $edit_cs = $stmt->fetch();
}

$stmt_cats = $pdo->query("SELECT name FROM industries ORDER BY name ASC");
$categories = $stmt_cats->fetchAll(PDO::FETCH_COLUMN);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Adding New Project's - Admin</title>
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
                <a href="industries.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top me-1">Industries</a>
                <?php endif; ?>
                <?php if(hasPermission('manage_portfolio')): ?>
                <a href="portfolio.php" class="text-decoration-none px-4 py-2 bg-dark text-white border border-bottom-0 border-dark rounded-top fw-bold" style="opacity: 1;">Projects</a>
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
                                <?= $edit_cs ? 'Edit Project' : 'Add New Project' ?>
                            </h5>
                            <form method="POST" enctype="multipart/form-data">
                                <?php if ($edit_cs): ?>
                                    <input type="hidden" name="id" value="<?= $edit_cs['id'] ?>">
                                    <input type="hidden" name="existing_image" value="<?= $edit_cs['image'] ?>">
                                <?php endif; ?>
                                <div class="mb-3">
                                    <label for="category">Project Category</label>
                                    <select id="category" name="category" class="form-control" required>
                                        <option value="">Select Category...</option>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?= htmlspecialchars($cat) ?>" <?= ($edit_cs && $edit_cs['category'] === $cat) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($cat) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="title">Project Name</label>
                                    <input type="text" id="title" name="title" class="form-control" required
                                        value="<?= htmlspecialchars($edit_cs['title'] ?? '') ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="description">Project Description</label>
                                    <textarea id="description" name="description" class="form-control" rows="3"
                                        required><?= htmlspecialchars($edit_cs['description'] ?? '') ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="challenge">Project Challenge</label>
                                    <textarea id="challenge" name="challenge" class="form-control"
                                        rows="3"><?= htmlspecialchars($edit_cs['challenge'] ?? '') ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="solution">Project Solution</label>
                                    <textarea id="solution" name="solution" class="form-control"
                                        rows="3"><?= htmlspecialchars($edit_cs['solution'] ?? '') ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="technologies">Technologies (Comma separated)</label>
                                    <input type="text" id="technologies" name="technologies" class="form-control"
                                        value="<?= htmlspecialchars($edit_cs['technologies'] ?? '') ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="link">Project Link</label>
                                    <input type="text" id="link" name="link" class="form-control"
                                        value="<?= htmlspecialchars($edit_cs['link'] ?? '#') ?>">
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="project_date">Project Date</label>
                                        <input type="date" id="project_date" name="project_date" class="form-control"
                                            value="<?= (isset($edit_cs['project_date']) && !empty($edit_cs['project_date'])) ? date('Y-m-d', strtotime($edit_cs['project_date'])) : '' ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="client_name">Client Name</label>
                                        <input type="text" id="client_name" name="client_name" class="form-control"
                                            placeholder="e.g. ABC Corp"
                                            value="<?= htmlspecialchars($edit_cs['client_name'] ?? '') ?>">
                                    </div>
                                </div>
                                <div class="mb-3 form-check">
                                    <input class="form-check-input" type="checkbox" name="is_product" value="1"
                                        id="isProductCheck" <?= ($edit_cs && isset($edit_cs['is_product']) && $edit_cs['is_product']) ? 'checked' : '' ?>>
                                    <label class="form-check-label fw-bold text-success" for="isProductCheck">
                                        Also feature this project publicly as a "Product" (e.g. on the Services page)
                                    </label>
                                </div>
                                <div class="mb-3">
                                    <label for="image">Project Image</label>
                                    <input type="file" id="image" name="image" class="form-control" accept="image/*">
                                    <?php if ($edit_cs && !empty($edit_cs['image'])): ?>
                                            <img src="../<?= htmlspecialchars($edit_cs['image']) ?>" width="80"
                                                class="rounded me-3" alt="Project Preview">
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
                                    <?= $edit_cs ? 'Update Project' : 'Add Project' ?>
                                </button>
                                <?php if ($edit_cs): ?>
                                    <a href="portfolio.php" class="btn btn-secondary w-100 mt-2">Cancel Edit</a>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>

                    <div class="col-md-8 order-md-1">
                        <div class="card p-3 shadow-sm" style="max-height: 800px; overflow-y: auto;">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="mb-0">Existing Projects</h5>
                                <form class="d-flex" method="GET" style="max-width: 300px;">
                                    <input class="form-control form-control-sm me-2" type="search" name="search"
                                        placeholder="Search projects..." value="<?= htmlspecialchars($search) ?>">
                                    <button class="btn btn-sm btn-outline-primary" type="submit">Search</button>
                                </form>
                            </div>
                            <table class="table table-striped table-hover mt-3">
                                <thead>
                                    <tr>
                                        <th>Image</th>
                                        <th>Category</th>
                                        <th>Project Name</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($case_studies as $cs): ?>
                                        <tr>
                                            <td>
                                                <?php if (!empty($cs['image'])): ?>
                                                    <img src="../<?= htmlspecialchars($cs['image']) ?>"
                                                        style="width: 50px; height: 75px; object-fit: cover; border-radius: 5px;" alt="Project Thumbnail">
                                                <?php else: ?>
                                                    <div
                                                        style="width:50px; height:75px; background:#ddd; border-radius:5px; display:inline-block;">
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="align-middle fw-bold">
                                                <?= htmlspecialchars($cs['category']) ?>
                                            </td>
                                            <td class="align-middle">
                                                <?= htmlspecialchars($cs['title']) ?>
                                            </td>
                                            <td class="align-middle">
                                                <div class="d-flex gap-2">
                                                    <a href="?edit=<?= $cs['id'] ?>"
                                                        class="btn btn-sm btn-info text-white"><i
                                                            class="fas fa-edit"></i></a>
                                                    <a href="?delete=<?= $cs['id'] ?>" class="btn btn-sm btn-danger"
                                                        onclick="return confirm('Note: Deleting this removes the project/case study. Proceed?')"><i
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
