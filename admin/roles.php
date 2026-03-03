<?php
include_once 'config.php'; // NOSONAR
requireSuperAdmin();

$msg = "";
$error = "";

$available_permissions = [
    'manage_blogs' => 'Blogs Management (Add/Edit/Delete)',
    'manage_users' => 'User Management (Create/Remove Members)',
    'manage_portfolio' => 'Portfolio Management (Case Studies/Products)',
    'manage_settings' => 'Site Settings (Vision/Mission/Branches)',
    'manage_roles' => 'Roles & Permissions (Dynamic Access)',
    'view_logs' => 'System Logs (Activity Tracking)',
    'manage_gallery' => 'Office Gallery (Manage Office Photos & Visibility)',
    'manage_inquiries' => 'Manage Inquiries (Client Form Submissions)'
];

// Handle Actions
$action = $_POST['action'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['csrf_token'])) {
    if ($_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF validation failed");
    }

    if ($action === 'save_role') {
        $role_id = $_POST['role_id'] ?? 0;
        $name = strtolower(trim($_POST['role_name']));
        $desc = trim($_POST['description']);
        $perms = $_POST['permissions'] ?? [];

        if (empty($name)) {
            $error = "Role name is required.";
        } elseif ($name === 'superadmin' && $role_id == 0) {
            $error = "Cannot create duplicate superadmin role.";
        } else {
            try {
                $pdo->beginTransaction();

                if ($role_id > 0) {
                    // Update existing
                    $stmt = $pdo->prepare("UPDATE roles SET role_name = ?, description = ? WHERE id = ?");
                    $stmt->execute([$name, $desc, $role_id]);

                    // Clear and Re-assign permissions
                    $pdo->prepare("DELETE FROM role_permissions WHERE role_id = ?")->execute([$role_id]);
                } else {
                    // Insert new
                    $stmt = $pdo->prepare("INSERT INTO roles (role_name, description) VALUES (?, ?)");
                    $stmt->execute([$name, $desc]);
                    $role_id = $pdo->lastInsertId();
                }

                // Insert permissions
                foreach ($perms as $p_key) {
                    if (array_key_exists($p_key, $available_permissions)) {
                        $pdo->prepare("INSERT INTO role_permissions (role_id, permission_key) VALUES (?, ?)")->execute([$role_id, $p_key]);
                    }
                }

                $pdo->commit();
                logActivity("Manage Roles", ($role_id ? "Updated" : "Created") . " role: $name");
                header("Location: roles.php?msg=" . urlencode("Role saved successfully"));
                exit;
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Error: " . $e->getMessage();
            }
        }
    } elseif ($action === 'delete') {
        $id = $_POST['id'] ?? 0;
        // Prevent deleting core roles
        $check = $pdo->prepare("SELECT role_name FROM roles WHERE id = ?");
        $check->execute([$id]);
        $r_name = $check->fetchColumn();

        if (in_array($r_name, ['superadmin', 'manager', 'blogger'])) {
            $error = "Cannot delete core system roles.";
        } else {
            try {
                $pdo->beginTransaction();

                // 1. Fetch all users belonging to this role
                $stmt_users = $pdo->prepare("SELECT id, username FROM users WHERE role = ?");
                $stmt_users->execute([$r_name]);
                $role_users = $stmt_users->fetchAll();

                $deleted_users_count = 0;
                foreach ($role_users as $ru) {
                    // Delete all blogs authored by this user
                    $pdo->prepare("DELETE FROM blogs WHERE author = ?")->execute([$ru['username']]);
                    // Delete the user
                    $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$ru['id']]);
                    $deleted_users_count++;
                }

                // 2. Delete the role itself (role_permissions will cascade delete via SQL)
                $pdo->prepare("DELETE FROM roles WHERE id = ?")->execute([$id]);

                $pdo->commit();

                logActivity("Delete Role & Members", "Removed role: $r_name and $deleted_users_count members.");
                $msg = "Role '$r_name' and all $deleted_users_count associated members have been permanently removed.";
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Error deleting role: " . $e->getMessage();
            }
        }
    }
}

// Fetch all roles
$roles = $pdo->query("SELECT * FROM roles ORDER BY id ASC")->fetchAll();

// Fetch permissions for each role
$role_data = [];
foreach ($roles as $r) {
    $stmt = $pdo->prepare("SELECT permission_key FROM role_permissions WHERE role_id = ?");
    $stmt->execute([$r['id']]);
    $r['perms'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $role_data[] = $r;
}

$edit_role = null;
if (isset($_GET['edit'])) {
    foreach ($role_data as $rd) {
        if ($rd['id'] == $_GET['edit']) {
            $edit_role = $rd;
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Roles & Permissions - Satvarth Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Dark Theme Roles Page */
        .card {
            background-color: #0f0f0f !important;
            border: 1px solid #1f1f1f !important;
            color: #e0e0e0 !important;
        }

        .card-header {
            background-color: #141414 !important;
            border-bottom: 1px solid #1f1f1f !important;
            color: #ffffff !important;
        }

        .permission-card {
            border: 1px solid #333;
            border-radius: 8px;
            padding: 12px 15px;
            background: #141414;
            height: 100%;
            transition: all 0.3s ease;
            position: relative;
            cursor: pointer;
        }

        .permission-card:hover {
            border-color: #0d6efd;
            background: #1a1a1a;
            box-shadow: 0 0 15px rgba(13, 110, 253, 0.1);
        }

        .form-check-input:checked+.form-check-label .fw-bold {
            color: #0dcaf0;
        }

        .role-badge {
            font-size: 0.75rem;
            letter-spacing: 0.5px;
            padding: 5px 10px;
        }

        .sticky-form {
            position: sticky;
            top: 20px;
        }

        /* Table custom colors */
        .table {
            color: #e0e0e0 !important;
        }

        .table-hover tbody tr:hover {
            background-color: #141414 !important;
            color: #fff !important;
        }

        .text-muted {
            color: #888 !important;
        }
    </style>
</head>

<body>
    <div class="d-flex">
        <?php include_once 'sidebar.php'; // NOSONAR ?>
        <div class="flex-grow-1">
            <style>
                .nav-tab-custom { opacity: 0.6; transition: opacity 0.3s; }
                .nav-tab-custom:hover, .nav-tab-custom:focus { opacity: 1; }
            </style>
            <!-- Top Navbar -->
            <nav class="navbar px-4 pt-4 pb-0"
                style="background: #0a0a0a; border-bottom: none; height: 100px; display: flex; align-items: center;">
                <h2 class="mb-0 fs-4 text-white w-100" style="letter-spacing: 0.5px;">
                    <i class="fas fa-users-cog me-2" style="color: #0dcaf0;"></i> Administration
                </h2>
            </nav>
            
            <div class="bg-black border-bottom border-dark px-4 pt-2 mb-4 d-flex" style="background: #0a0a0a !important;">
                <?php if(hasPermission('manage_users')): ?>
                <a href="team.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top me-1">Manage Team</a>
                <a href="users.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top me-1">User Management</a>
                <?php endif; ?>
                <?php if(hasPermission('manage_roles')): ?>
                <a href="roles.php" class="text-decoration-none px-4 py-2 bg-dark text-white border border-bottom-0 border-dark rounded-top me-1 fw-bold" style="opacity: 1;">Roles & Permissions</a>
                <?php endif; ?>
                <?php if(isSuperAdmin()): ?>
                <a href="logs.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top">Activity Logs</a>
                <?php endif; ?>
            </div>

            <div class="container-fluid px-4 pb-5">
                <?php if (isset($_GET['msg']) || $msg): ?>
                    <div class="alert alert-success">
                        <?= htmlspecialchars($_GET['msg'] ?? $msg) ?>
                    </div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <div class="row">
                    <!-- Roles List -->
                    <div class="col-lg-7">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white py-3">
                                <h5 class="mb-0">Defined Roles</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle">
                                        <thead>
                                            <tr>
                                                <th>Role Name</th>
                                                <th>Description</th>
                                                <th>Permissions</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($role_data as $rd): ?>
                                                <tr>
                                                    <td>
                                                        <span class="badge bg-dark role-badge">
                                                            <?= htmlspecialchars($rd['role_name']) ?>
                                                        </span>
                                                    </td>
                                                    <td class="small text-muted">
                                                        <?= htmlspecialchars($rd['description']) ?>
                                                    </td>
                                                    <td>
                                                        <div class="d-flex flex-wrap gap-1">
                                                            <?php foreach ($rd['perms'] as $p): ?>
                                                                <span
                                                                    class="badge rounded-pill border border-info text-info bg-transparent"
                                                                    style="font-size: 0.65rem; padding: 3px 8px;">
                                                                    <i
                                                                        class="fas fa-check-circle me-1 small"></i><?= str_replace('manage_', '', $p) ?>
                                                                </span>
                                                            <?php endforeach; ?>
                                                            <?php if (empty($rd['perms'])): ?><span
                                                                    class="text-muted small italic">No specific
                                                                    permissions</span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <div class="d-flex gap-2 align-items-center">
                                                            <a href="?edit=<?= $rd['id'] ?>"
                                                                class="btn btn-sm btn-outline-primary"><i
                                                                    class="fas fa-edit"></i></a>
                                                            <?php if (!in_array($rd['role_name'], ['superadmin', 'manager', 'blogger'])): ?>
                                                                <form method="POST" class="d-inline"
                                                                    onsubmit="return confirm('Delete this role?');">
                                                                    <input type="hidden" name="csrf_token"
                                                                        value="<?= $_SESSION['csrf_token'] ?>">
                                                                    <input type="hidden" name="action" value="delete">
                                                                    <input type="hidden" name="id" value="<?= $rd['id'] ?>">
                                                                    <button class="btn btn-sm btn-outline-danger"><i
                                                                            class="fas fa-trash"></i></button>
                                                                </form>
                                                            <?php endif; ?>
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

                    <!-- Role Form -->
                    <div class="col-lg-5">
                        <div class="card border-0 shadow sticky-form">
                            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">
                                    <i
                                        class="fas <?= $edit_role ? 'fa-user-edit' : 'fa-plus-circle' ?> me-2 text-primary"></i>
                                    <?= $edit_role ? 'Edit Role' : 'Create New Role' ?>
                                </h5>
                                <?php if ($edit_role): ?><a href="roles.php"
                                        class="btn btn-sm btn-outline-secondary border-0"><i class="fas fa-times"></i></a>
                                <?php endif; ?>
                            </div>
                            <div class="card-body p-4">
                                <form method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                    <input type="hidden" name="action" value="save_role">
                                    <input type="hidden" name="role_id" value="<?= $edit_role['id'] ?? 0 ?>">

                                    <div class="mb-3">
                                        <label class="form-label fw-bold small" for="role_name">Role Name</label>
                                        <input type="text" name="role_name" id="role_name" class="form-control"
                                            placeholder="e.g. editor, support" required
                                            value="<?= htmlspecialchars($edit_role['role_name'] ?? '') ?>"
                                            <?= (isset($edit_role) && in_array($edit_role['role_name'], ['superadmin'])) ? 'readonly' : '' ?>>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-bold small" for="description">Description</label>
                                        <textarea name="description" id="description" class="form-control" rows="2"
                                            placeholder="What can this role do?"><?= htmlspecialchars($edit_role['description'] ?? '') ?></textarea>
                                    </div>

                                    <div class="form-label fw-bold small mb-3">Assign Permissions</div>
                                    <div class="row g-2">
                                        <?php foreach ($available_permissions as $key => $label): ?>
                                            <div class="col-md-12">
                                                <div class="form-check permission-card">
                                                    <input class="form-check-input" type="checkbox" name="permissions[]"
                                                        value="<?= $key ?>" id="p_<?= $key ?>" <?= (isset($edit_role) && in_array($key, $edit_role['perms'])) ? 'checked' : '' ?>>
                                                    <label class="form-check-label ms-2 d-block" for="p_<?= $key ?>">
                                                        <span class="fw-bold d-block">
                                                            <?= str_replace(' Management', '', $label) ?>
                                                        </span>
                                                        <small class="text-muted d-block"
                                                            style="font-size: 0.75rem; line-height: 1.2;">
                                                            <?= $label ?>
                                                        </small>
                                                    </label>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>

                                    <button type="submit" class="btn btn-primary w-100 mt-4 py-2 fw-bold text-uppercase"
                                        style="letter-spacing: 1px;">
                                        <i class="fas fa-check-circle me-2"></i>
                                        <?= $edit_role ? 'Update Role Data' : 'Initialize New Role' ?>
                                    </button>
                                </form>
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

