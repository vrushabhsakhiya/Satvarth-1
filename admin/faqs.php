<?php
require_once 'config.php'; // NOSONAR
if (!hasPermission('manage_faqs') && !isManager() && !isSuperAdmin()) {
    header("Location: unauthorized.php");
    exit;
}

// Handle Delete
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM faqs WHERE id = ?");
    $stmt->execute([(int) $_GET['delete']]);
    logActivity("Delete FAQ", "Deleted FAQ ID: " . $_GET['delete']);
    header("Location: faqs.php?msg=Deleted");
    exit;
}

// Handle Insert/Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $question = $_POST['question'];
    $answer = $_POST['answer'];
    $sort_order = $_POST['sort_order'] ?? 0;
    
    // Auto increment sort order if not provided nicely
    if (empty($sort_order) && empty($_POST['id'])) {
        $sort_order = $pdo->query("SELECT MAX(sort_order) FROM faqs")->fetchColumn() + 1;
    }

    if (!empty($_POST['id'])) {
        $stmt = $pdo->prepare("UPDATE faqs SET question=?, answer=?, sort_order=? WHERE id=?");
        $stmt->execute([$question, $answer, $sort_order, $_POST['id']]);
        logActivity("Update FAQ", "Updated FAQ: " . $question);
        header("Location: faqs.php?msg=Updated");
    } else {
        $stmt = $pdo->prepare("INSERT INTO faqs (question, answer, sort_order) VALUES (?, ?, ?)");
        $stmt->execute([$question, $answer, $sort_order]);
        logActivity("Create FAQ", "Created new FAQ: " . $question);
        header("Location: faqs.php?msg=Added");
    }
    exit;
}

$search = $_GET['search'] ?? '';
if (!empty($search)) {
    $stmt = $pdo->prepare("SELECT * FROM faqs WHERE question LIKE ? OR answer LIKE ? ORDER BY sort_order ASC, id DESC");
    $stmt->execute(['%' . $search . '%', '%' . $search . '%']);
    $faqs = $stmt->fetchAll();
} else {
    $faqs = $pdo->query("SELECT * FROM faqs ORDER BY sort_order ASC, id DESC")->fetchAll();
}

$edit_faq = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM faqs WHERE id = ?");
    $stmt->execute([(int) $_GET['edit']]);
    $edit_faq = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Manage FAQs - Admin</title>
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
                <a href="faqs.php" class="text-decoration-none px-4 py-2 bg-dark text-white border border-bottom-0 border-dark rounded-top me-1 fw-bold" style="opacity: 1;">Manage FAQs</a>
                <?php endif; ?>
                <?php if(isSuperAdmin()): ?>
                <a href="vision_mission.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top">Vision & Mission</a>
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
                            <h5><?= $edit_faq ? 'Edit FAQ' : 'Add New FAQ' ?></h5>
                            <form method="POST">
                                <?php if ($edit_faq): ?>
                                    <input type="hidden" name="id" value="<?= $edit_faq['id'] ?>">
                                <?php endif; ?>
                                <div class="mb-3">
                                    <label for="faq_question">Question</label>
                                    <input type="text" id="faq_question" name="question" class="form-control" required
                                        value="<?= htmlspecialchars($edit_faq['question'] ?? '') ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="faq_answer">Answer</label>
                                    <textarea id="faq_answer" name="answer" class="form-control" rows="4" required><?= htmlspecialchars($edit_faq['answer'] ?? '') ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="faq_order">Sort Order (Optional)</label>
                                    <input type="number" id="faq_order" name="sort_order" class="form-control"
                                        value="<?= htmlspecialchars($edit_faq['sort_order'] ?? '') ?>">
                                </div>
                                <button type="submit" class="btn btn-primary w-100">
                                    <?= $edit_faq ? 'Update FAQ' : 'Add FAQ' ?>
                                </button>
                                <?php if ($edit_faq): ?>
                                    <a href="faqs.php" class="btn btn-secondary w-100 mt-2">Cancel Edit</a>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>

                    <!-- Table -->
                    <div class="col-md-8 order-md-1">
                        <div class="card p-3 shadow-sm">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="mb-0">Existing FAQs</h5>
                                <form class="d-flex" method="GET" style="max-width: 300px;">
                                    <input class="form-control form-control-sm me-2" type="search" name="search"
                                        placeholder="Search FAQs..." value="<?= htmlspecialchars($search) ?>">
                                    <button class="btn btn-sm btn-outline-primary" type="submit">Search</button>
                                </form>
                            </div>
                            <table class="table table-striped table-hover mt-3">
                                <thead>
                                    <tr>
                                        <th>Order</th>
                                        <th>Question</th>
                                        <th>Answer</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($faqs as $faq): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($faq['sort_order']) ?></td>
                                            <td><?= htmlspecialchars($faq['question']) ?></td>
                                            <td><?= htmlspecialchars(substr($faq['answer'], 0, 80)) ?>...</td>
                                            <td style="white-space: nowrap;">
                                                <a href="?edit=<?= $faq['id'] ?>" class="btn btn-sm btn-info text-white"><i
                                                        class="fas fa-edit"></i></a>
                                                <a href="?delete=<?= $faq['id'] ?>" class="btn btn-sm btn-danger"
                                                    onclick="return confirm('Are you sure?')"><i
                                                        class="fas fa-trash"></i></a>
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
