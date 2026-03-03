<?php
require_once 'config.php'; // NOSONAR
requireManager();

// Table is now initialized in config.php auto-patcher
$msg = '';

// Handle Delete
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM branches WHERE id = ?");
    $stmt->execute([$id]);
    $msg = "Branch deleted successfully.";
}

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');

    // Choose a random city image fallback if new
    $images = ['images/city-shanghai.png', 'images/city-chicago.png', 'images/city-new-york.png', 'images/city-frankfurt.png'];
    $image = $images[array_rand($images)];

    if (isset($_POST['id']) && $_POST['id'] != '') {
        $id = (int) $_POST['id'];
        $stmt = $pdo->prepare("UPDATE branches SET name=?, address=?, phone=?, email=? WHERE id=?");
        $stmt->execute([$name, $address, $phone, $email, $id]);
        $msg = "Branch updated successfully.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO branches (name, address, phone, email, image) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$name, $address, $phone, $email, $image]);
        $msg = "Branch added successfully.";
    }
}

// Fetch all branches
$stmt = $pdo->query("SELECT * FROM branches ORDER BY id DESC");
$branches = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Manage Branches - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .branches-table img {
            max-width: 60px;
            border-radius: 4px;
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
                <div class="ms-auto mb-2 text-nowrap">
                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#branchModal"
                        onclick="resetForm()">
                        <i class="fas fa-plus me-2"></i> Add New Branch
                    </button>
                </div>
            </nav>
            
            <div class="bg-black border-bottom border-dark px-4 pt-2 mb-4 d-flex" style="background: #0a0a0a !important;">
                <?php if(hasPermission('manage_settings')): ?>
                <a href="settings.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top me-1">General Settings</a>
                <a href="branches.php" class="text-decoration-none px-4 py-2 bg-dark text-white border border-bottom-0 border-dark rounded-top me-1 fw-bold" style="opacity: 1;">Manage Branches</a>
                <a href="update_sitemap.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top me-1">SEO & Sitemap</a>
                <a href="legal_settings.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top me-1">Legal Content</a>
                <?php endif; ?>
                <?php if(hasPermission('manage_faqs') || isManager() || isSuperAdmin()): ?>
                <a href="faqs.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top me-1">Manage FAQs</a>
                <?php endif; ?>
                <?php if(isSuperAdmin()): ?>
                <a href="vision_mission.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top">Vision & Mission</a>
                <?php endif; ?>
            </div>
            <div class="px-4 pb-4">

                <?php if ($msg): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <?= htmlspecialchars($msg) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover branches-table">
                                <thead class="table-dark">
                                    <tr>
                                        <th>ID</th>
                                        <th>City Icon</th>
                                        <th>Branch Name</th>
                                        <th>Address</th>
                                        <th>Phone</th>
                                        <th>Email</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($branches as $branch): ?>
                                        <tr>
                                            <td>
                                                <?= $branch['id'] ?>
                                            </td>
                                            <td><img src="../<?= htmlspecialchars($branch['image']) ?>" alt="Branch">
                                            </td>
                                            <td><strong>
                                                    <?= htmlspecialchars($branch['name']) ?>
                                                </strong></td>
                                            <td>
                                                <?= htmlspecialchars($branch['address']) ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($branch['phone']) ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($branch['email']) ?>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-primary shadow-sm"
                                                    onclick='editBranch(<?= json_encode($branch) ?>)'>
                                                    <i class="fas fa-edit"></i> Edit
                                                </button>
                                                <a href="?delete=<?= $branch['id'] ?>"
                                                    class="btn btn-sm btn-outline-danger shadow-sm ms-1"
                                                    onclick="return confirm('Are you sure you want to delete this branch?');">
                                                    <i class="fas fa-trash-alt"></i> Delete
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <?php if (count($branches) === 0): ?>
                                <p class="text-center text-muted mt-3 mb-2">No branches found. Add one above.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- Add/Edit Modal -->
    <div class="modal fade" id="branchModal" tabindex="-1">
        <div class="modal-dialog">
            <form method="POST" class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Add New Branch</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" id="branch_id">

                    <div class="mb-3">
                        <label for="branch_name">Branch Name *</label>
                        <input type="text" name="name" id="branch_name" class="form-control" required
                            placeholder="e.g. Frankfurt Office">
                    </div>
                    <div class="mb-3">
                        <label for="branch_address">Address *</label>
                        <textarea name="address" id="branch_address" class="form-control" required
                            placeholder="e.g. 123 Street, Cityville 10001"></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="branch_phone">Phone</label>
                        <input type="text" name="phone" id="branch_phone" class="form-control"
                            placeholder="e.g. +1 (555) 123-4567">
                    </div>
                    <div class="mb-3">
                        <label for="branch_email">Email</label>
                        <input type="email" name="email" id="branch_email" class="form-control"
                            placeholder="e.g. branch@satvarthsolutions.com">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Save Branch</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function resetForm() {
            document.getElementById('modalTitle').innerText = 'Add New Branch';
            document.getElementById('branch_id').value = '';
            document.getElementById('branch_name').value = '';
            document.getElementById('branch_address').value = '';
            document.getElementById('branch_phone').value = '';
            document.getElementById('branch_email').value = '';
        }

        function editBranch(data) {
            document.getElementById('modalTitle').innerText = 'Edit Branch';
            document.getElementById('branch_id').value = data.id;
            document.getElementById('branch_name').value = data.name;
            document.getElementById('branch_address').value = data.address;
            document.getElementById('branch_phone').value = data.phone;
            document.getElementById('branch_email').value = data.email;

            var modal = new bootstrap.Modal(document.getElementById('branchModal'));
            modal.show();
        }
    </script>
</body>

</html>
