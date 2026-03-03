<?php
require_once 'config.php'; // NOSONAR
requireManager();

$upload_dir = '../images/case-studies/';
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
    header("Location: case_studies.php?msg=Deleted");
    exit;
}

// Handle Insert/Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'];
    $category = $_POST['category'];
    $description = $_POST['description'];
    $link = $_POST['link'];

    $image_path = $_POST['existing_image'] ?? '';

    // Handle image upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $new_name = uniqid('cs_') . '.' . $ext;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $new_name)) {
            $image_path = 'images/case-studies/' . $new_name;
        }
    }

    if (!empty($_POST['id'])) {
        $stmt = $pdo->prepare("UPDATE case_studies SET title=?, category=?, description=?, link=?, image=? WHERE id=?");
        $stmt->execute([$title, $category, $description, $link, $image_path, $_POST['id']]);
        header("Location: case_studies.php?msg=Updated");
    } else {
        $stmt = $pdo->prepare("INSERT INTO case_studies (title, category, description, link, image) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$title, $category, $description, $link, $image_path]);
        header("Location: case_studies.php?msg=Added");
    }
    exit;
}

$case_studies = $pdo->query("SELECT * FROM case_studies ORDER BY id DESC")->fetchAll();
$edit_cs = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM case_studies WHERE id = ?");
    $stmt->execute([(int) $_GET['edit']]);
    $edit_cs = $stmt->fetch();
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

        <div class="flex-grow-1 p-4 bg-light">
            <h2 class="mb-4">Manage Target Industries & Portfolio</h2>

            <?php if (isset($_GET['msg'])): ?>
                <div class="alert alert-success">
                    <?= htmlspecialchars($_GET['msg']) ?> successfully!
                </div>
            <?php endif; ?>

            <div class="row">
                <div class="col-md-4 order-md-2 mb-4 mb-md-0">
                    <div class="card p-3 shadow-sm">
                        <h5>
                            <?= $edit_cs ? 'Edit Entry' : 'Add New Entry' ?>
                        </h5>
                        <form method="POST" enctype="multipart/form-data">
                            <?php if ($edit_cs): ?>
                                <input type="hidden" name="id" value="<?= $edit_cs['id'] ?>">
                                <input type="hidden" name="existing_image" value="<?= $edit_cs['image'] ?>">
                            <?php endif; ?>
                            <div class="mb-3">
                                <label for="category">Industry / Category (e.g. Logistics)</label>
                                <input type="text" id="category" name="category" class="form-control" required
                                    value="<?= htmlspecialchars($edit_cs['category'] ?? '') ?>">
                            </div>
                            <div class="mb-3">
                                <label for="title">Project/App Name (e.g. Financeoont)</label>
                                <input type="text" id="title" name="title" class="form-control" required
                                    value="<?= htmlspecialchars($edit_cs['title'] ?? '') ?>">
                            </div>
                            <div class="mb-3">
                                <label for="description">Description</label>
                                <textarea id="description" name="description" class="form-control" rows="3"
                                    required><?= htmlspecialchars($edit_cs['description'] ?? '') ?></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="link">Project Link</label>
                                <input type="text" id="link" name="link" class="form-control"
                                    value="<?= htmlspecialchars($edit_cs['link'] ?? '#') ?>">
                            </div>
                            <div class="mb-3">
                                <label for="image">Card Image (Vertical Image preferred)</label>
                                <input type="file" id="image" name="image" class="form-control" accept="image/*">
                                <?php if ($edit_cs && !empty($edit_cs['image'])): ?>
                                    <img src="../<?= htmlspecialchars($edit_cs['image']) ?>" width="80"
                                        class="mt-2 rounded" alt="Project Preview">
                                <?php endif; ?>
                            </div>

                            <button type="submit" class="btn btn-primary w-100">
                                <?= $edit_cs ? 'Update Entry' : 'Add Entry' ?>
                            </button>
                            <?php if ($edit_cs): ?>
                                <a href="case_studies.php" class="btn btn-secondary w-100 mt-2">Cancel Edit</a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>

                <div class="col-md-8 order-md-1">
                    <div class="card p-3 shadow-sm" style="max-height: 800px; overflow-y: auto;">
                        <table class="table table-striped table-hover mt-3">
                            <thead>
                                <tr>
                                    <th>Image</th>
                                    <th>Industry</th>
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
                                                    style="width: 50px; height: 75px; object-fit: cover; border-radius: 5px;" alt="<?= htmlspecialchars($cs['title']) ?>">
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
                                                <a href="?edit=<?= $cs['id'] ?>" class="btn btn-sm btn-info text-white" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="?delete=<?= $cs['id'] ?>" class="btn btn-sm btn-danger"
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
</body>

</html>
