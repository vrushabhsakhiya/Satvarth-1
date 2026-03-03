<?php
require_once 'config.php'; // NOSONAR
requireLogin();

$upload_dir = '../images/media/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Handle Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    if ($_FILES['file']['error'] == 0) {
        $temp_name = $_FILES['file']['tmp_name'];
        $new_name = uniqid('media_') . '.webp'; // Preferred

        if (optimizeImage($temp_name, $upload_dir . $new_name)) {
            $file_path = 'images/media/' . $new_name;
            $mime = 'image/webp';

            $stmt = $pdo->prepare("INSERT INTO media (file_name, file_path, file_type, file_size, uploaded_by) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([
                $_FILES['file']['name'],
                $file_path,
                $mime,
                filesize($upload_dir . $new_name),
                $_SESSION['admin_id']
            ]);
            logActivity("Upload Media", "Uploaded image: " . $_FILES['file']['name']);
            header("Location: media.php?msg=Uploaded");
            exit;
        } else {
            header("Location: media.php?error=OptimizationFailed");
            exit;
        }
    } else {
        header("Location: media.php?error=UploadError");
        exit;
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("SELECT file_path FROM media WHERE id = ?");
    $stmt->execute([(int) $_GET['delete']]);
    $m = $stmt->fetch();
    if ($m) {
        if (file_exists('../' . $m['file_path'])) {
            unlink('../' . $m['file_path']);
        }
        $stmt = $pdo->prepare("DELETE FROM media WHERE id = ?");
        $stmt->execute([(int) $_GET['delete']]);
        logActivity("Delete Media", "Deleted media ID: " . $_GET['delete']);
    }
    header("Location: media.php?msg=Deleted");
    exit;
}

$search = $_GET['search'] ?? '';
if (!empty($search)) {
    $stmt = $pdo->prepare("SELECT * FROM media WHERE file_name LIKE ? ORDER BY id DESC");
    $stmt->execute(['%' . $search . '%']);
    $media = $stmt->fetchAll();
} else {
    $media = $pdo->query("SELECT * FROM media ORDER BY id DESC")->fetchAll();
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Media Library - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .media-card {
            transition: all 0.3s ease;
            border: 1px solid #1f1f1f;
            overflow: hidden;
            position: relative;
        }

        .media-card:hover {
            transform: scale(1.02);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.4);
        }

        .media-img {
            height: 150px;
            object-fit: cover;
            width: 100%;
            border-bottom: 1px solid #1f1f1f;
        }

        .media-actions {
            position: absolute;
            top: 5px;
            right: 5px;
            opacity: 0;
            transition: opacity 0.3s;
        }

        .media-card:hover .media-actions {
            opacity: 1;
        }

        .copy-link {
            cursor: pointer;
        }
    </style>
</head>

<body>
    <div class="d-flex">
        <?php include_once 'sidebar.php'; // NOSONAR ?>
        <div class="flex-grow-1 p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-images me-2"></i> Media Library</h2>
                <div class="d-flex gap-3">
                    <form class="d-flex" method="GET">
                        <input class="form-control form-control-sm me-2" type="search" name="search"
                            placeholder="Search files..." value="<?= htmlspecialchars($search) ?>">
                        <button class="btn btn-sm btn-outline-primary" type="submit">Search</button>
                    </form>
                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#uploadModal">
                        <i class="fas fa-upload me-2"></i> Upload New
                    </button>
                </div>
            </div>

            <?php if (isset($_GET['msg'])): ?>
                <div class="alert alert-success">
                    <?= htmlspecialchars($_GET['msg']) ?> successfully!
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-danger">
                    Error: <?= htmlspecialchars($_GET['error']) ?>. Please check if the image is valid and the server has enough memory.
                </div>
            <?php endif; ?>

            <div class="row row-cols-1 row-cols-sm-2 row-cols-md-4 row-cols-lg-6 g-3">
                <?php foreach ($media as $m): ?>
                    <div class="col">
                        <div class="card media-card h-100 bg-dark text-white">
                            <img src="../<?= $m['file_path'] ?>" class="media-img"
                                alt="<?= htmlspecialchars($m['file_name']) ?>">
                            <div class="card-body p-2">
                                <p class="card-text small text-truncate mb-1"
                                    title="<?= htmlspecialchars($m['file_name']) ?>">
                                    <?= htmlspecialchars($m['file_name']) ?>
                                </p>
                                <button class="btn btn-xs btn-link p-0 text-info copy-link"
                                    onclick="copyToClipboard('<?= $m['file_path'] ?>')">
                                    <i class="fas fa-copy me-1"></i> Copy Link
                                </button>
                            </div>
                            <div class="media-actions">
                                <a href="media.php?delete=<?= $m['id'] ?>" class="btn btn-danger btn-sm"
                                    onclick="return confirm('Delete this image?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if (empty($media)): ?>
                    <div class="col-12 text-center p-5 text-muted">No media files found.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Upload Modal -->
    <div class="modal fade" id="uploadModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Upload Media</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="media.php" method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <p class="small text-muted mb-3">Images will be optimized and converted to WebP format for fast
                            loading.</p>
                        <div class="mb-3">
                            <label for="media_file" class="form-label">Select Image</label>
                            <input type="file" id="media_file" name="file" class="form-control" required accept="image/*">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-primary">Start Upload</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(() => {
                alert('Copied to clipboard: ' + text);
            });
        }
    </script>
</body>

</html>
