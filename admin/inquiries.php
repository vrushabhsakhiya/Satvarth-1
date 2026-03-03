<?php
require_once 'config.php'; // NOSONAR
requireLogin();

if (!hasPermission('manage_inquiries') && !isSuperAdmin()) {
    header("Location: unauthorized.php");
    exit;
}

// Mark as read if ID provided
if (isset($_GET['read'])) {
    $stmt = $pdo->prepare("UPDATE inquiries SET status = 'read' WHERE id = ?");
    $stmt->execute([$_GET['read']]);
    header("Location: inquiries.php?msg=marked");
    exit;
}

// Delete inquiry
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM inquiries WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    header("Location: inquiries.php?msg=deleted");
    exit;
}

// Fetch inquiries
$inquiries = $pdo->query("SELECT * FROM inquiries ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Inquiries - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #000; color: #fff; }
        .inquiry-card {
            background: #0f0f0f;
            border: 1px solid #1f1f1f;
            margin-bottom: 15px;
            border-radius: 8px;
            transition: 0.3s;
        }
        .inquiry-card.unread { border-left: 4px solid #0dcaf0; }
        .inquiry-card:hover { border-color: #333; }
        .status-badge { font-size: 0.75rem; padding: 3px 8px; border-radius: 12px; }
        .status-unread { background: #0dcaf0; color: #000; }
        .status-read { background: #333; color: #aaa; }
    </style>
</head>
<body>
    <div class="d-flex">
        <?php include_once 'sidebar.php'; // NOSONAR ?>
        <div class="flex-grow-1">
            <nav class="navbar px-4 pt-4 pb-0" style="background: #0a0a0a; border-bottom: none; height: 100px;">
                <h2 class="mb-0 fs-4 text-white"><i class="fas fa-envelope-open-text me-2 text-info"></i> Client Inquiries</h2>
            </nav>
            
            <div class="p-4">
                <?php if(isset($_GET['msg'])): ?>
                    <div class="alert alert-success bg-dark text-white border-secondary">Action completed successfully.</div>
                <?php endif; ?>

                <div class="row">
                    <?php if(empty($inquiries)): ?>
                        <div class="col-12 text-center py-5">
                            <i class="fas fa-inbox fa-3x mb-3 text-secondary"></i>
                            <p class="text-secondary">No inquiries yet.</p>
                        </div>
                    <?php endif; ?>

                    <?php foreach($inquiries as $iq): ?>
                        <div class="col-12">
                            <div class="inquiry-card p-3 <?php echo $iq['status'] == 'unread' ? 'unread' : ''; ?>">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h5 class="mb-1 text-white"><?php echo htmlspecialchars($iq['subject'] ?: '(No Subject)'); ?></h5>
                                        <p class="mb-2 text-secondary small">
                                            <i class="fas fa-user me-1"></i> <?php echo htmlspecialchars($iq['name']); ?>
                                            <i class="fas fa-envelope ms-3 me-1"></i> <?php echo htmlspecialchars($iq['email']); ?>
                                            <?php if($iq['phone']): ?>
                                                <i class="fas fa-phone ms-3 me-1"></i> <?php echo htmlspecialchars($iq['phone']); ?>
                                            <?php endif; ?>
                                            <?php if(isset($iq['service']) && $iq['service']): ?>
                                                <i class="fas fa-cog ms-3 me-1"></i> <?php echo htmlspecialchars($iq['service']); ?>
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                    <div class="text-end">
                                        <span class="status-badge <?php echo $iq['status'] == 'unread' ? 'status-unread' : 'status-read'; ?>">
                                            <?php echo ucfirst($iq['status']); ?>
                                        </span>
                                        <div class="mt-2 small text-secondary">
                                            <?php echo date('M d, Y H:i', strtotime($iq['created_at'])); ?>
                                        </div>
                                    </div>
                                </div>
                                <hr class="border-secondary my-2">
                                <p class="mb-3" style="white-space: pre-wrap;"><?php echo htmlspecialchars($iq['message']); ?></p>
                                <div class="d-flex gap-2">
                                    <?php if($iq['status'] == 'unread'): ?>
                                        <a href="?read=<?php echo $iq['id']; ?>" class="btn btn-sm btn-outline-info">Mark as Read</a>
                                    <?php endif; ?>
                                    <a href="mailto:<?php echo $iq['email']; ?>?subject=Re: <?php echo urlencode($iq['subject']); ?>" class="btn btn-sm btn-info">Reply</a>
                                    <a href="?delete=<?php echo $iq['id']; ?>" class="btn btn-sm btn-outline-danger ms-auto" onclick="return confirm('Delete this inquiry?')">Delete</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
