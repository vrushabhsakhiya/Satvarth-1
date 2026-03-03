<?php
require_once 'config.php'; // NOSONAR
requireLogin();

if (!hasPermission('manage_blogs')) {
    header('Location: unauthorized.php');
    exit;
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id_to_delete = (int)$_GET['delete'];
    
    // First, find the name of the category being deleted
    $stmt = $pdo->prepare("SELECT name FROM blog_categories WHERE id = ?");
    $stmt->execute([$id_to_delete]);
    $cat = $stmt->fetch();
    
    if ($cat) {
        // Delete all blogs associated with this category
        $stmt_blogs = $pdo->prepare("SELECT id, image FROM blogs WHERE category = ?");
        $stmt_blogs->execute([$cat['name']]);
        while ($b = $stmt_blogs->fetch()) {
            if (!empty($b['image']) && file_exists('../' . $b['image'])) {
                unlink('../' . $b['image']);
            }
            $pdo->prepare("DELETE FROM blogs WHERE id = ?")->execute([$b['id']]);
        }
        
        // Now delete the category
        $stmt_del = $pdo->prepare("DELETE FROM blog_categories WHERE id = ?");
        $stmt_del->execute([$id_to_delete]);
        logActivity("Delete Blog Category", "Deleted category: " . $cat['name'] . " and its associated blogs.");
        header("Location: blog_categories.php?msg=Deleted");
        exit;
    }
}

// Handle Insert/Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));

    try {
        if (!empty($_POST['id'])) {
            $id = (int)$_POST['id'];
            
            // Need to update blogs under the old category name to the new name
            $stmt_old = $pdo->prepare("SELECT name FROM blog_categories WHERE id = ?");
            $stmt_old->execute([$id]);
            $old_cat = $stmt_old->fetch();
            
            $stmt = $pdo->prepare("UPDATE blog_categories SET name=?, slug=? WHERE id=?");
            $stmt->execute([$name, $slug, $id]);
            
            if ($old_cat && $old_cat['name'] !== $name) {
                $stmt_upd = $pdo->prepare("UPDATE blogs SET category = ? WHERE category = ?");
                $stmt_upd->execute([$name, $old_cat['name']]);
            }
            
            logActivity("Update Blog Category", "Updated category to: " . $name);
            header("Location: blog_categories.php?msg=" . urlencode("Category updated successfully"));
        } else {
            $stmt = $pdo->prepare("INSERT INTO blog_categories (name, slug) VALUES (?, ?)");
            $stmt->execute([$name, $slug]);
            logActivity("Create Blog Category", "Created category: " . $name);
            header("Location: blog_categories.php?msg=" . urlencode("Category added successfully"));
        }
    } catch (PDOException $e) {
        $error = "Error saving category. It might already exist.";
    }
    if (!isset($error)) {
        exit;
    }
}

$categories = $pdo->query("SELECT * FROM blog_categories ORDER BY id DESC")->fetchAll();

$edit_cat = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM blog_categories WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit_cat = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Blog Categories - Admin</title>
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
            <nav class="navbar px-4 pt-4 pb-0" style="background: #0a0a0a; border-bottom: none; height: 100px; display: flex; align-items: center;">
                <h2 class="mb-0 fs-4 text-white w-100" style="letter-spacing: 0.5px;">
                    <i class="fas fa-blog me-2" style="color: #198754;"></i> Manage Blogs
                </h2>
            </nav>
            
            <div class="bg-black border-bottom border-dark px-4 pt-2 mb-4 d-flex" style="background: #0a0a0a !important;">
                <a href="blogs.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top me-1">Blogs</a>
                <a href="blog_categories.php" class="text-decoration-none px-4 py-2 bg-dark text-white border border-bottom-0 border-dark rounded-top me-1 fw-bold" style="opacity: 1;">Categories</a>
            </div>
            
            <div class="px-4 pb-4">
                <?php if (isset($_GET['msg'])): ?>
                    <div class="alert alert-success">
                        <?= htmlspecialchars($_GET['msg']) ?>
                    </div>
                <?php endif; ?>
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <div class="row">
                    <!-- Form -->
                    <div class="col-md-4 order-md-2 mb-4 mb-md-0">
                        <div class="card p-3 shadow-sm">
                            <h5><?= $edit_cat ? 'Edit Category' : 'Add New Category' ?></h5>
                            <form method="POST">
                                <?php if ($edit_cat): ?>
                                    <input type="hidden" name="id" value="<?= $edit_cat['id'] ?>">
                                <?php endif; ?>
                                <div class="mb-3">
                                    <label for="name">Category Name</label>
                                    <input type="text" id="name" name="name" class="form-control" required
                                        value="<?= htmlspecialchars($edit_cat['name'] ?? '') ?>" placeholder="e.g. Technology">
                                </div>
                                <button type="submit" class="btn btn-primary w-100">
                                    <?= $edit_cat ? 'Update Category' : 'Add Category' ?>
                                </button>
                                <?php if ($edit_cat): ?>
                                    <a href="blog_categories.php" class="btn btn-secondary w-100 mt-2">Cancel</a>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>

                    <!-- Table -->
                    <div class="col-md-8 order-md-1">
                        <div class="card p-3 shadow-sm">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Slug</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($categories as $cat): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($cat['name']) ?></td>
                                            <td><span class="badge bg-secondary"><?= htmlspecialchars($cat['slug']) ?></span></td>
                                            <td class="text-end">
                                                <a href="?edit=<?= $cat['id'] ?>" class="btn btn-sm btn-info text-white"><i class="fas fa-edit"></i></a>
                                                <a href="?delete=<?= $cat['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('WARNING: Deleting this category will delete ALL blog posts associated with it. Are you absolutely sure?')"><i class="fas fa-trash"></i></a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($categories)): ?>
                                        <tr><td colspan="3" class="text-center text-muted">No categories found.</td></tr>
                                    <?php endif; ?>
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
