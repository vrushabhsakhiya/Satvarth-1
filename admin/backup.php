<?php
require_once 'config.php'; // NOSONAR
requireSuperAdmin();

if (isset($_GET['action']) && $_GET['action'] == 'download') {
    $file = __DIR__ . '/database.sqlite';
    if (file_exists($file)) {
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="satvarth_backup_'.date('Y-m-d_H-i-s').'.sqlite"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($file));
        readfile($file);
        logActivity("Backup Downloaded", "Database backup was downloaded by superadmin.");
        exit;
    } else {
        die("Database file not found.");
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Database Backup - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #000; color: #fff; }
        .backup-card {
            background: #0f0f0f;
            border: 1px solid #1f1f1f;
            padding: 40px;
            border-radius: 12px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="d-flex">
        <?php include_once 'sidebar.php'; // NOSONAR ?>
        <div class="flex-grow-1">
            <nav class="navbar px-4 pt-4 pb-0" style="background: #0a0a0a; border-bottom: none; height: 100px;">
                <h2 class="mb-0 fs-4 text-white"><i class="fas fa-database me-2 text-warning"></i> Security & Backups</h2>
            </nav>
            
            <div class="p-4 d-flex justify-content-center align-items-center" style="min-height: calc(100vh - 100px);">
                <div class="backup-card shadow-lg" style="max-width: 500px; width: 100%;">
                    <i class="fas fa-shield-alt fa-4x mb-4 text-warning"></i>
                    <h3>Protect Your Data</h3>
                    <p class="text-secondary mb-4">Regularly downloading a backup of your database is essential to prevent data loss. This file contains all your blogs, users, inquiries, and settings.</p>
                    
                    <a href="?action=download" class="btn btn-warning btn-lg w-100 py-3 fw-bold">
                        <i class="fas fa-download me-2"></i> Download Database Backup
                    </a>
                    
                    <div class="mt-4 small text-muted">
                        <i class="fas fa-info-circle me-1"></i> File format: SQLite (.sqlite)
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
