<?php
require_once 'config.php';
requireSuperAdmin();

// Handle Unsubscribe
if (isset($_GET['unsubscribe'])) {
    $stmt = $pdo->prepare("UPDATE subscribers SET status = 'unsubscribed' WHERE id = ?");
    $stmt->execute([$_GET['unsubscribe']]);
    header("Location: subscribers.php?msg=Unsubscribed");
    exit;
}

// Handle Delete
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM subscribers WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    header("Location: subscribers.php?msg=Deleted");
    exit;
}

// Manual Cron Trigger
$cron_msg = "";
if (isset($_POST['run_cron'])) {
    ob_start();
    include '../cron_notifications.php';
    $cron_msg = ob_get_clean();
}

$subscribers = $pdo->query("SELECT * FROM subscribers ORDER BY id DESC")->fetchAll();
$pending_notifications = $pdo->query("SELECT COUNT(*) FROM email_queue WHERE status = 'pending' AND scheduled_at <= CURRENT_TIMESTAMP")->fetchColumn();
$total_queued = $pdo->query("SELECT COUNT(*) FROM email_queue WHERE status = 'pending'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Subscribers & Marketing - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="d-flex">
        <?php include_once 'sidebar.php'; ?>
        <div class="flex-grow-1 bg-light">
            <nav class="navbar px-4 pt-4 pb-0" style="background: #0a0a0a; border-bottom: none; height: 100px; display: flex; align-items: center;">
                <h2 class="mb-0 fs-4 text-white"><i class="fas fa-bullhorn me-2" style="color: #ffc107;"></i> Marketing & Subscriptions</h2>
            </nav>

            <div class="px-4 py-4">
                <?php if ($cron_msg): ?>
                    <div class="alert alert-info"><strong>Notification Process Output:</strong><pre class="mb-0 mt-2"><?= htmlspecialchars($cron_msg) ?></pre></div>
                <?php endif; ?>

                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card p-3 text-center border-warning">
                            <h6 class="text-muted">Pending Notifications (Ready)</h6>
                            <h2 class="text-warning"><?= $pending_notifications ?></h2>
                            <form method="POST">
                                <button type="submit" name="run_cron" class="btn btn-warning btn-sm w-100" <?= $pending_notifications == 0 ? 'disabled' : '' ?>>
                                    <i class="fas fa-paper-plane me-1"></i> Send Pending Now
                                </button>
                            </form>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card p-3 text-center">
                            <h6 class="text-muted">Total in 6-Hour Queue</h6>
                            <h2><?= $total_queued ?></h2>
                            <small class="text-muted">Updates are delayed for quality control.</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card p-3 text-center border-success">
                            <h6 class="text-muted">Active Subscribers</h6>
                            <h2 class="text-success"><?= count(array_filter($subscribers, fn($s) => $s['status'] == 'active')) ?></h2>
                        </div>
                    </div>
                </div>

                <div class="card shadow-sm">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Subscriber List</h5>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Email</th>
                                    <th>Status</th>
                                    <th>Subscribed On</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($subscribers as $s): ?>
                                <tr>
                                    <td><?= $s['id'] ?></td>
                                    <td><strong><?= htmlspecialchars($s['email']) ?></strong></td>
                                    <td>
                                        <span class="badge bg-<?= $s['status'] == 'active' ? 'success' : 'secondary' ?>">
                                            <?= strtoupper($s['status']) ?>
                                        </span>
                                    </td>
                                    <td><?= date('M d, Y H:i', strtotime($s['created_at'])) ?></td>
                                    <td>
                                        <?php if ($s['status'] == 'active'): ?>
                                            <a href="?unsubscribe=<?= $s['id'] ?>" class="btn btn-sm btn-outline-warning" title="Unsubscribe"><i class="fas fa-user-slash"></i></a>
                                        <?php endif; ?>
                                        <a href="?delete=<?= $s['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Permanently delete subscriber?')" title="Delete"><i class="fas fa-trash"></i></a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($subscribers)): ?>
                                    <tr><td colspan="5" class="text-center py-4">No subscribers yet.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
