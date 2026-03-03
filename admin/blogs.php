<?php
require_once 'config.php'; // NOSONAR
requireLogin();

define('UNAUTHORIZED_URL', 'Location: unauthorized.php');
define('BLOG_IMG_PATH', 'images/blog/');

if (!hasPermission('manage_blogs')) {
    header(UNAUTHORIZED_URL);
    exit;
}

$upload_dir = '../' . BLOG_IMG_PATH;
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Handle Delete
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("SELECT author, image FROM blogs WHERE id = ?");
    $stmt->execute([(int) $_GET['delete']]);
    $blog = $stmt->fetch();

    if (!$blog || (!isSuperAdmin() && !isManager() && $blog['author'] !== $_SESSION['admin_username'])) {
        header(UNAUTHORIZED_URL);
        exit;
    }

    if ($blog['image'] && file_exists('../' . $blog['image']) && strpos($blog['image'], BLOG_IMG_PATH) === 0) {
        // try to delete
    }

    $stmt = $pdo->prepare("DELETE FROM blogs WHERE id = ?");
    $stmt->execute([(int) $_GET['delete']]);
    logActivity("Delete Blog", "Deleted blog ID: " . $_GET['delete']);
    header("Location: blogs.php?msg=Deleted");
    exit;
}

// Handle Insert/Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'];
    // Force logger identity if not admin
    $author = (isSuperAdmin() || isManager()) ? $_POST['author'] : $_SESSION['admin_username'];
    $category = $_POST['category'] ?? 'General';
    $created_at = !empty($_POST['created_at']) ? $_POST['created_at'] : date(DATE_FORMAT_FULL);
    $subtitle = $_POST['subtitle'] ?? '';
    $content = $_POST['content'];

    $image_path = $_POST['existing_image'] ?? '';

    define('IMG_PATH', 'images/');

    // Handle image removal
    if (isset($_POST['remove_image']) && $_POST['remove_image'] == '1') {
        if ($image_path && file_exists('../' . $image_path) && strpos($image_path, IMG_PATH) === 0) {
            unlink('../' . $image_path);
        }
        $image_path = '';
    }

    // Handle image upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $temp_name = $_FILES['image']['tmp_name'];
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $new_name = uniqid('blog_') . '.webp'; // Standardize to WebP

        if (optimizeImage($temp_name, $upload_dir . $new_name)) {
            if ($image_path && file_exists('../' . $image_path) && strpos($image_path, IMG_PATH) === 0) {
                unlink('../' . $image_path);
            }
            $image_path = BLOG_IMG_PATH . $new_name;
        } else {
            $new_name = uniqid('blog_') . '.' . $ext;
            if (move_uploaded_file($temp_name, $upload_dir . $new_name)) {
                if ($image_path && file_exists('../' . $image_path) && strpos($image_path, IMG_PATH) === 0) {
                    unlink('../' . $image_path);
                }
                $image_path = BLOG_IMG_PATH . $new_name;
            }
        }
    }

    if (!empty($_POST['id'])) {
        $stmt_check = $pdo->prepare("SELECT author FROM blogs WHERE id = ?");
        $stmt_check->execute([$_POST['id']]);
        $check_blog = $stmt_check->fetch();

        if (!$check_blog || (!isSuperAdmin() && !isManager() && $check_blog['author'] !== $_SESSION['admin_username'])) {
            header(UNAUTHORIZED_URL);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE blogs SET title=?, author=?, category=?, created_at=?, content=?, image=?, subtitle=? WHERE id=?");
        $stmt->execute([$title, $author, $category, $created_at, $content, $image_path, $subtitle, $_POST['id']]);
        
        // Reset 6-hour notification timer on update
        $pdo->prepare("DELETE FROM email_queue WHERE item_type = 'blog' AND item_id = ? AND status = 'pending'")->execute([$_POST['id']]);
        $scheduled_at = date(DATE_FORMAT_FULL, strtotime('+6 hours'));
        $pdo->prepare("INSERT INTO email_queue (item_type, item_id, scheduled_at) VALUES ('blog', ?, ?)")->execute([$_POST['id'], $scheduled_at]);

        logActivity("Update Blog", "Updated blog title: " . $title);
        header("Location: blogs.php?msg=Updated");
    } else {
        $random_likes = rand(300, 400);
        $stmt = $pdo->prepare("INSERT INTO blogs (title, author, category, created_at, content, image, subtitle, likes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$title, $author, $category, $created_at, $content, $image_path, $subtitle, $random_likes]);
        $blog_id = $pdo->lastInsertId();

        // Queue notification with 6-hour delay
        $scheduled_at = date('Y-m-d H:i:s', strtotime('+6 hours'));
        $pdo->prepare("INSERT INTO email_queue (item_type, item_id, scheduled_at) VALUES ('blog', ?, ?)")->execute([$blog_id, $scheduled_at]);

        logActivity("Create Blog", "Created new blog titled: " . $title);
        header("Location: blogs.php?msg=Added");
    }
    exit;
}

$search = $_GET['search'] ?? '';
$where_clause = '';
$params = [];

if (!empty($search)) {
    $where_clause = "WHERE (title LIKE ? OR author LIKE ? OR category LIKE ?)";
    $params = array_fill(0, 3, '%' . $search . '%');
}

if (!isSuperAdmin() && !isManager()) {
    $where_clause .= ($where_clause ? " AND " : "WHERE ") . "author = ?";
    $params[] = $_SESSION['admin_username'];
}

$stmt = $pdo->prepare("SELECT * FROM blogs " . ($where_clause ?: "") . " ORDER BY id DESC");
$stmt->execute($params);
$blogs = $stmt->fetchAll();

$edit_b = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM blogs WHERE id = ?");
    $stmt->execute([(int) $_GET['edit']]);
    $edit_b = $stmt->fetch();

    if ($edit_b && !isSuperAdmin() && !isManager() && $edit_b['author'] !== $_SESSION['admin_username']) {
        header(UNAUTHORIZED_URL);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Manage Blogs - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        .nav-tab-custom { opacity: 0.6; transition: opacity 0.3s; }
        .nav-tab-custom:hover, .nav-tab-custom:focus { opacity: 1; }
    </style>
</head>

<body>
    <div class="d-flex">
        <?php include_once 'sidebar.php'; // NOSONAR ?>

        <div class="flex-grow-1 bg-light">
            <!-- Top Navbar -->
            <nav class="navbar px-4 pt-4 pb-0"
                style="background: #0a0a0a; border-bottom: none; height: 100px; display: flex; align-items: center;">
                <h2 class="mb-0 fs-4 text-white" style="letter-spacing: 0.5px;">
                    <i class="fas fa-blog me-2" style="color: #198754;"></i> Manage Blogs
                </h2>
                <div class="ms-auto">
                    <!-- Blank area as requested -->
                </div>
            </nav>

            <div class="bg-black border-bottom border-dark px-4 pt-2 mb-4 d-flex" style="background: #0a0a0a !important;">
                <a href="blogs.php" class="text-decoration-none px-4 py-2 bg-dark text-white border border-bottom-0 border-dark rounded-top me-1 fw-bold" style="opacity: 1;">Blogs</a>
                <a href="blog_categories.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top me-1">Categories</a>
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
                                <?= $edit_b ? 'Edit Blog' : 'Add New Blog' ?>
                            </h5>
                            <form method="POST" enctype="multipart/form-data">
                                <?php if ($edit_b): ?>
                                    <input type="hidden" name="id" value="<?= $edit_b['id'] ?>">
                                    <input type="hidden" name="existing_image" value="<?= $edit_b['image'] ?>">
                                <?php endif; ?>
                                <div class="mb-3">
                                    <label for="title">Title</label>
                                    <input type="text" id="title" name="title" class="form-control" required
                                        value="<?= $edit_b['title'] ?? '' ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="subtitle">Subtitle</label>
                                    <input type="text" id="subtitle" name="subtitle" class="form-control"
                                        value="<?= $edit_b['subtitle'] ?? '' ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="author">Author</label>
                                    <input type="text" id="author" name="author" class="form-control" required
                                        value="<?= $edit_b['author'] ?? $_SESSION['admin_username'] ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="category">Category</label>
                                    <select id="category" name="category" class="form-select" required>
                                        <option value="">-- Select Category --</option>
                                        <?php
                                        $cats = $pdo->query("SELECT name FROM blog_categories ORDER BY name ASC")->fetchAll(PDO::FETCH_COLUMN);
                                        foreach ($cats as $cat) {
                                            $selected = (($edit_b['category'] ?? '') == $cat) ? 'selected' : '';
                                            echo "<option value=\"" . htmlspecialchars($cat) . "\" $selected>" . htmlspecialchars($cat) . "</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="created_at">Creation Date & Time</label>
                                    <input type="datetime-local" id="created_at" name="created_at" class="form-control"
                                        value="<?= $edit_b ? date('Y-m-d\TH:i', strtotime($edit_b['created_at'])) : date('Y-m-d\TH:i') ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="content">Content</label>
                                    <textarea id="content" name="content" class="form-control" rows="8"
                                        required><?= $edit_b['content'] ?? '' ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="image">Upload Image</label>
                                    <input type="file" id="image" name="image" class="form-control" accept="image/*">
                                    <?php if ($edit_b && $edit_b['image']): ?>
                                        <div class="mt-2 d-flex align-items-center">
                                            <img src="../<?= $edit_b['image'] ?>" width="100" class="rounded me-3" alt="Blog cover">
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
                                    <?= $edit_b ? 'Update Blog' : 'Add Blog' ?>
                                </button>
                                <?php if ($edit_b): ?>
                                    <a href="blogs.php" class="btn btn-secondary w-100 mt-2">Cancel Edit</a>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>

                    <div class="col-md-8 order-md-1">
                        <div class="card p-3 shadow-sm overflow-auto" style="max-height: 800px;">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="mb-0">Existing Blogs</h5>
                                <form class="d-flex" method="GET" style="max-width: 300px;">
                                    <input class="form-control form-control-sm me-2" type="search" name="search"
                                        placeholder="Search blog..." value="<?= htmlspecialchars($search) ?>">
                                    <button class="btn btn-sm btn-outline-primary" type="submit">Search</button>
                                </form>
                            </div>
                            <table class="table table-striped table-hover mt-3">
                                <thead>
                                    <tr>
                                        <th>Image</th>
                                        <th>Title</th>
                                        <th>Likes / Views</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($blogs as $b): ?>
                                        <tr>
                                            <td>
                                                <?php if ($b['image']): ?>
                                                    <img src="../<?= $b['image'] ?>"
                                                        style="width: 50px; height: 50px; object-fit: cover;" alt="<?= htmlspecialchars($b['title']) ?>">
                                                <?php else: ?>
                                                    <div style="width:50px; height:50px; background:#ddd;"></div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="align-middle"><strong>
                                                    <?= htmlspecialchars($b['title']) ?>
                                                </strong><br><small>
                                                    <?= htmlspecialchars($b['author']) ?>
                                                </small></td>
                                            <td class="align-middle">
                                                <?= $b['likes'] ?> Likes
                                            </td>
                                            <td class="align-middle">
                                                <?php if (isSuperAdmin() || isManager() || $_SESSION['admin_username'] === $b['author']): ?>
                                                    <div class="d-flex gap-2">
                                                        <a href="blog_subtopics.php?blog_id=<?= $b['id'] ?>" class="btn btn-sm btn-success" title="Manage Subtopics"><i class="fas fa-layer-group"></i></a>
                                                        <a href="?edit=<?= $b['id'] ?>" class="btn btn-sm btn-info text-white"><i class="fas fa-edit"></i></a>
                                                        <a href="?delete=<?= $b['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')"><i class="fas fa-trash"></i></a>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="text-muted"><i class="fas fa-ban"></i> No Access</span>
                                                <?php endif; ?>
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
</body>

</html>
