<?php
require_once 'config.php'; // NOSONAR
requireSuperAdmin();

$search = $_GET['search'] ?? '';

$sql = "SELECT * FROM activity_logs WHERE 1=1";
$params = [];

if (!empty($search)) {
    $sql .= " AND (action LIKE ? OR details LIKE ? OR username LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}


$sql .= " ORDER BY id DESC LIMIT 500";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();


?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Activity Logs - Satvarth Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .log-details {
            font-size: 0.85rem;
            color: #888;
        }

        .badge-action {
            font-size: 0.75rem;
            text-transform: uppercase;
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
                    <i class="fas fa-users-cog me-2" style="color: #0dcaf0;"></i> User Management
                </h2>
                <div class="ms-auto mb-2">
                    <form class="d-flex gap-2 mb-0" method="GET">

                        <input type="text" name="search" class="form-control form-control-sm"
                            placeholder="Search logs..." value="<?= htmlspecialchars($search) ?>">
                        <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                        <a href="logs.php" class="btn btn-sm btn-outline-light">Reset</a>
                    </form>
                </div>
            </nav>
            
            <div class="bg-black border-bottom border-dark px-4 pt-2 mb-4 d-flex" style="background: #0a0a0a !important;">
                <?php if(hasPermission('manage_users')): ?>
                <a href="team.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top me-1">Manage Team</a>
                <a href="users.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top me-1">User Management</a>
                <?php endif; ?>
                <?php if(hasPermission('manage_roles')): ?>
                <a href="roles.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top me-1">Roles & Permissions</a>
                <?php endif; ?>
                <?php if(isSuperAdmin()): ?>
                <a href="logs.php" class="text-decoration-none px-4 py-2 bg-dark text-white border border-bottom-0 border-dark rounded-top fw-bold" style="opacity: 1;">Activity Logs</a>
                <?php endif; ?>
            </div>
            <div class="px-4 pb-4">

                <div class="card p-3 shadow-sm overflow-auto" style="max-height: 800px;">
                    <table class="table table-hover align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>Time</th>
                                <th>User</th>
                                <th>Action</th>
                                <th>Details</th>
                                <th>IP Address</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td class="text-nowrap small text-muted">
                                        <?= date('M d, H:i', strtotime($log['created_at'])) ?>
                                    </td>
                                    <td class="fw-bold"><?= htmlspecialchars($log['username']) ?></td>
                                    <td>
                                        <span
                                            class="badge bg-primary badge-action"><?= htmlspecialchars($log['action']) ?></span>
                                    </td>
                                    <td class="log-details"><?= htmlspecialchars($log['details']) ?></td>
                                    <td class="small text-muted"><?= htmlspecialchars($log['ip_address']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($logs)): ?>
                                <tr>
                                    <td colspan="5" class="text-center p-4 text-muted">No activity logs found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>

</html>
