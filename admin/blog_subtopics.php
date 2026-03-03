<?php
require_once 'config.php'; // NOSONAR
requireLogin();

if (!hasPermission('manage_blogs')) {
    header('Location: unauthorized.php');
    exit;
}

$blog_id = isset($_GET['blog_id']) ? (int)$_GET['blog_id'] : 0;
if ($blog_id <= 0) {
    header('Location: blogs.php');
    exit;
}

// Fetch blog details
$stmt = $pdo->prepare("SELECT title FROM blogs WHERE id = ?");
$stmt->execute([$blog_id]);
$blog = $stmt->fetch();

if (!$blog) {
    header('Location: blogs.php');
    exit;
}

$upload_dir = '../images/blog/subtopics/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Handle Delete
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("SELECT image FROM blog_subtopics WHERE id = ?");
    $stmt->execute([(int)$_GET['delete']]);
    $sub = $stmt->fetch();
    if ($sub && $sub['image'] && file_exists('../' . $sub['image'])) {
        unlink('../' . $sub['image']);
    }
    $stmt = $pdo->prepare("DELETE FROM blog_subtopics WHERE id = ?");
    $stmt->execute([(int)$_GET['delete']]);
    logActivity("Delete Blog Subtopic", "Deleted subtopic ID: " . $_GET['delete']);
    header("Location: blog_subtopics.php?blog_id=$blog_id&msg=Deleted");
    exit;
}

// Handle Insert/Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'];
    $subtitle = $_POST['subtitle'] ?? '';
    $content = $_POST['content'];
    $content_below = $_POST['content_below'] ?? '';
    $alignment = $_POST['image_alignment'] ?? 'right';
    $sort_order = (int)($_POST['sort_order'] ?? 0);
    $subtopic_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    $image_path = $_POST['existing_image'] ?? '';

    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $temp_name = $_FILES['image']['tmp_name'];
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $new_name = uniqid('sub_') . '.webp';

        if (optimizeImage($temp_name, $upload_dir . $new_name)) {
            if ($image_path && file_exists('../' . $image_path)) {
                unlink('../' . $image_path);
            }
            $image_path = 'images/blog/subtopics/' . $new_name;
        } else {
            $new_name = uniqid('sub_') . '.' . $ext;
            if (move_uploaded_file($temp_name, $upload_dir . $new_name)) {
                if ($image_path && file_exists('../' . $image_path)) {
                    unlink('../' . $image_path);
                }
                $image_path = 'images/blog/subtopics/' . $new_name;
            }
        }
    }

    if ($subtopic_id > 0) {
        $stmt = $pdo->prepare("UPDATE blog_subtopics SET title=?, subtitle=?, content=?, content_below=?, image=?, image_alignment=?, sort_order=? WHERE id=?");
        $stmt->execute([$title, $subtitle, $content, $content_below, $image_path, $alignment, $sort_order, $subtopic_id]);
        logActivity("Update Blog Subtopic", "Updated subtopic: $title");
        $msg = "Updated";
    } else {
        $stmt = $pdo->prepare("INSERT INTO blog_subtopics (blog_id, title, subtitle, content, content_below, image, image_alignment, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$blog_id, $title, $subtitle, $content, $content_below, $image_path, $alignment, $sort_order]);
        logActivity("Create Blog Subtopic", "Created subtopic: $title");
        $msg = "Added";
    }
    header("Location: blog_subtopics.php?blog_id=$blog_id&msg=$msg");
    exit;
}

// Fetch existing subtopics
$stmt = $pdo->prepare("SELECT * FROM blog_subtopics WHERE blog_id = ? ORDER BY sort_order ASC, id ASC");
$stmt->execute([$blog_id]);
$subtopics = $stmt->fetchAll();

$edit_s = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM blog_subtopics WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit_s = $stmt->fetch();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Subtopics - <?= htmlspecialchars($blog['title']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .subtopic-card {
            background: #111;
            border: 1px solid #222;
            border-left: 5px solid #198754;
            color: #eee;
        }
        .card { background: #111; border: 1px solid #222; color: #eee; }
        .card-header { background: #151515 !important; border-bottom: 1px solid #222; color: #fff; }
        .form-control, .form-select {
            background: #1a1a1a;
            border: 1px solid #333;
            color: #fff;
        }
        .form-control:focus {
            background: #222;
            border-color: #198754;
            color: #fff;
            box-shadow: none;
        }
        label { color: #aaa !important; font-weight: 500; margin-bottom: 5px; }
        .text-muted { color: #888 !important; }
    </style>
</head>
<body style="background: #0a0a0a; color: #eee;">
    <div class="d-flex">
        <?php include_once 'sidebar.php'; // NOSONAR ?>

        <div class="flex-grow-1">
            <nav class="navbar px-4 pt-4 pb-0" style="background: #0a0a0a; height: 100px;">
                <h2 class="mb-0 fs-4 text-white">
                    <i class="fas fa-layer-group me-2" style="color: #198754;"></i>
                    Subtopics: <?= htmlspecialchars($blog['title']) ?>
                </h2>
                <div class="ms-auto">
                    <a href="blogs.php" class="btn btn-outline-light btn-sm">
                        <i class="fas fa-arrow-left me-1"></i> Back to Blogs
                    </a>
                </div>
            </nav>

            <div class="p-4">
                <?php if (isset($_GET['msg'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <?= htmlspecialchars($_GET['msg']) ?> successfully!
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="row">
                    <!-- Form Column -->
                    <div class="col-md-5">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><?= $edit_s ? 'Edit Subtopic' : 'Add New Subtopic' ?></h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" enctype="multipart/form-data">
                                    <?php if ($edit_s): ?>
                                        <input type="hidden" name="id" value="<?= $edit_s['id'] ?>">
                                        <input type="hidden" name="existing_image" value="<?= $edit_s['image'] ?>">
                                    <?php endif; ?>

                                    <div class="mb-3">
                                        <label for="subtopic_title" class="form-label">Subtopic Title</label>
                                        <input type="text" id="subtopic_title" name="title" class="form-control" required value="<?= $edit_s['title'] ?? '' ?>">
                                    </div>

                                    <div class="mb-3">
                                        <label for="subtopic_subtitle" class="form-label">Subtopic Subtitle</label>
                                        <input type="text" id="subtopic_subtitle" name="subtitle" class="form-control" value="<?= $edit_s['subtitle'] ?? '' ?>">
                                    </div>

                                    <div class="mb-3">
                                        <label for="subtopic_content" class="form-label">Content</label>
                                        <textarea id="subtopic_content" name="content" class="form-control" rows="4" required><?= $edit_s['content'] ?? '' ?></textarea>
                                        <small class="text-muted">This text will appear next to the image.</small>
                                    </div>
                                    <div class="mb-3">
                                        <div class="form-label">Image Alignment</div>
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="image_alignment" value="left" id="alignLeft" <?= ($edit_s['image_alignment'] ?? '') === 'left' ? 'checked' : '' ?>>
                                                <label class="form-check-label" for="alignLeft">Left</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="image_alignment" value="right" id="alignRight" <?= ($edit_s['image_alignment'] ?? 'right') === 'right' ? 'checked' : '' ?>>
                                                <label class="form-check-label" for="alignRight">Right</label>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="subtopic_image" class="form-label">Subtopic Image</label>
                                        <input type="file" id="subtopic_image" name="image" class="form-control" accept="image/*">
                                        <?php if ($edit_s && $edit_s['image']): ?>
                                            <div class="mt-2 text-center">
                                                <img src="../<?= $edit_s['image'] ?>" class="img-thumbnail" style="max-height: 100px;" alt="Subtopic Preview">
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="mb-3">
                                        <label for="subtopic_sort" class="form-label">Sort Order</label>
                                        <input type="number" id="subtopic_sort" name="sort_order" class="form-control" value="<?= $edit_s['sort_order'] ?? 0 ?>">
                                    </div>

                                    <div class="d-grid gap-2">
                                        <button type="submit" class="btn btn-success">
                                            <?= $edit_s ? 'Update Subtopic' : 'Add Subtopic' ?>
                                        </button>
                                        <?php if ($edit_s): ?>
                                            <a href="blog_subtopics.php?blog_id=<?= $blog_id ?>" class="btn btn-secondary">Cancel</a>
                                        <?php endif; ?>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- List Column -->
                    <div class="col-md-7">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Existing Subtopics</h5>
                                <span class="badge bg-primary"><?= count($subtopics) ?> Sections</span>
                            </div>
                            <div class="card-body p-0">
                                <div class="list-group list-group-flush">
                                    <?php if (empty($subtopics)): ?>
                                        <div class="p-4 text-center text-muted">No subtopics added yet.</div>
                                    <?php endif; ?>
                                    <?php foreach ($subtopics as $s): ?>
                                        <div class="list-group-item p-3 subtopic-card mb-2">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div class="d-flex align-items-center mb-2">
                                                    <span class="badge bg-dark me-2">#<?= $s['sort_order'] ?></span>
                                                    <h6 class="mb-0"><?= $s['title'] ? htmlspecialchars($s['title']) : '<i class="text-danger">No Title Set</i>' ?></h6>
                                                </div>
                                                <div class="btn-group">
                                                    <a href="?blog_id=<?= $blog_id ?>&edit=<?= $s['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-edit"></i></a>
                                                    <a href="?blog_id=<?= $blog_id ?>&delete=<?= $s['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this subtopic?')"><i class="fas fa-trash"></i></a>
                                                </div>
                                            </div>
                                            <div class="row align-items-center mt-2">
                                                <?php if ($s['image']): ?>
                                                    <div class="col-3 <?= $s['image_alignment'] === 'right' ? 'order-2' : 'order-1' ?>">
                                                        <img src="../<?= $s['image'] ?>" class="img-fluid rounded border shadow-sm" alt="Preview for <?= htmlspecialchars($s['title']) ?>">
                                                        <div class="text-center mt-1"><small class="badge bg-secondary"><?= ucfirst($s['image_alignment']) ?></small></div>
                                                    </div>
                                                    <div class="col-9 <?= $s['image_alignment'] === 'right' ? 'order-1' : 'order-2' ?>">
                                                        <p class="small text-muted mb-0"><?= mb_strimwidth(strip_tags($s['content']), 0, 150, "...") ?></p>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="col-12">
                                                        <p class="small text-muted mb-0"><?= mb_strimwidth(strip_tags($s['content']), 0, 250, "...") ?></p>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
