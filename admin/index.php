<?php
require_once 'config.php'; // NOSONAR
requireLogin();

if (!isManager() && !isSuperAdmin()) {
    header("Location: blogs.php");
    exit;
}

// Ensure testimonials table exists
try {
    $ai = ($db_type === 'mysql') ? "AUTO_INCREMENT" : "AUTOINCREMENT";
    $pk = ($db_type === 'mysql') ? "INT PRIMARY KEY $ai" : "INTEGER PRIMARY KEY $ai";
    $pdo->exec("CREATE TABLE IF NOT EXISTS testimonials (
        id $pk,
        client_name TEXT,
        position TEXT,
        content TEXT,
        rating INTEGER DEFAULT 5,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
} catch (Exception $e) { /* ignored */ }

$show_reviews = isset($_GET['show_reviews']);
$review_msg = '';

// Handle review actions
if ($show_reviews) {
    // Delete review
    if (isset($_GET['delete_review'])) {
        $rid = (int)$_GET['delete_review'];
        $pdo->prepare("DELETE FROM testimonials WHERE id = ?")->execute([$rid]);
        logActivity("Delete Review", "Deleted testimonial ID: $rid");
        header("Location: index.php?show_reviews=1&msg=Review+deleted");
        exit;
    }
    // Add / Edit review
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['review_action'])) {
        $client_name = trim($_POST['client_name'] ?? '');
        $position = trim($_POST['position'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $rating = max(1, min(5, (int)($_POST['rating'] ?? 5)));

        if ($_POST['review_action'] === 'add') {
            $stmt = $pdo->prepare("INSERT INTO testimonials (client_name, position, content, rating) VALUES (?, ?, ?, ?)");
            $stmt->execute([$client_name, $position, $content, $rating]);
            logActivity("Add Review", "Added testimonial from: $client_name");
            $review_msg = "Review added successfully.";
        } elseif ($_POST['review_action'] === 'edit') {
            $rid = (int)$_POST['review_id'];
            $stmt = $pdo->prepare("UPDATE testimonials SET client_name = ?, position = ?, content = ?, rating = ? WHERE id = ?");
            $stmt->execute([$client_name, $position, $content, $rating, $rid]);
            logActivity("Update Review", "Updated testimonial ID: $rid");
            $review_msg = "Review updated successfully.";
        }
        header("Location: index.php?show_reviews=1&msg=" . urlencode($review_msg));
        exit;
    }
    $review_msg = $_GET['msg'] ?? '';
}

// Fetch statistics
$stmt_svc = $pdo->query("SELECT COUNT(*) FROM services");
$total_services = $stmt_svc->fetchColumn();

$stmt_blog = $pdo->query("SELECT COUNT(*) FROM blogs");
$total_blogs = $stmt_blog->fetchColumn();

$stmt_team = $pdo->query("SELECT COUNT(*) FROM team");
$total_team = $stmt_team->fetchColumn();

// New Stats
$stmt_ind = $pdo->query("SELECT COUNT(*) FROM industries");
$total_industries = $stmt_ind->fetchColumn();

$stmt_proj = $pdo->query("SELECT COUNT(*) FROM case_studies");
$total_projects = $stmt_proj->fetchColumn();

$stmt_branch = $pdo->query("SELECT COUNT(*) FROM branches");
$total_branches = $stmt_branch->fetchColumn();
 
try {
    $stmt_test = $pdo->query("SELECT COUNT(*) FROM testimonials");
    $total_testimonials = $stmt_test->fetchColumn();
} catch (Exception $e) {
    $total_testimonials = 0;
}
 
try {
    $stmt_gall = $pdo->query("SELECT COUNT(*) FROM office_gallery");
    $total_gallery = $stmt_gall->fetchColumn();
} catch (Exception $e) {
    $total_gallery = 0;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - Satvarth</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-dark: #050505;
            --card-bg: #0d0d0d;
            --card-border: #1a1a1a;
            --accent-primary: #0d6efd;
            --text-muted: #888;
            --glass-bg: rgba(255, 255, 255, 0.03);
        }

        body {
            background-color: var(--bg-dark);
            font-family: 'Outfit', sans-serif;
            color: #f0f0f0;
            overflow-x: hidden;
        }

        .content {
            min-height: 100vh;
            background: radial-gradient(circle at top right, rgba(13, 110, 253, 0.05), transparent 400px),
                        radial-gradient(circle at bottom left, rgba(13, 110, 253, 0.03), transparent 400px);
        }

        .welcome-navbar {
            background: rgba(13, 13, 13, 0.8) !important;
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--card-border);
            height: 100px;
            display: flex;
            align-items: center;
            padding: 0 2rem;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .welcome-text {
            color: #ffffff;
            font-weight: 700;
            letter-spacing: -0.5px;
            margin-bottom: 0;
        }

        .welcome-text span {
            color: var(--accent-primary);
        }

        .stat-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .card-stat {
            background: var(--card-bg) !important;
            border: 1px solid var(--card-border) !important;
            border-radius: 20px;
            padding: 1.5rem;
            position: relative;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
            text-decoration: none !important;
        }

        .card-stat:hover {
            transform: translateY(-8px);
            border-color: var(--accent-color) !important;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
        }

        .card-stat::after {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, transparent, var(--accent-color));
            opacity: 0.05;
            border-radius: 0 0 0 100%;
        }

        .card-stat .icon-box {
            width: 56px;
            height: 56px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--glass-bg);
            margin-bottom: 1.25rem;
            font-size: 1.5rem;
            color: var(--accent-color);
            transition: all 0.3s ease;
        }

        .card-stat:hover .icon-box {
            background: var(--accent-color);
            color: white;
            box-shadow: 0 0 20px var(--accent-color);
        }

        .card-stat h2 {
            font-size: 2.25rem;
            font-weight: 700;
            color: #ffffff;
            margin-bottom: 0.25rem;
        }

        .card-stat .label {
            color: var(--text-muted);
            font-size: 0.9rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .alert-birthday {
            background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
            border: none;
            border-radius: 20px;
            color: white;
            padding: 1.5rem;
            margin-bottom: 2rem;
            overflow: hidden;
            position: relative;
        }

        .alert-birthday::before {
            content: '\f1fd';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            position: absolute;
            right: -20px;
            bottom: -20px;
            font-size: 8rem;
            opacity: 0.1;
            transform: rotate(-15deg);
        }

        .info-panel {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 24px;
            padding: 2.5rem;
            margin-top: 3rem;
        }

        .info-panel h5 {
            color: #fff;
            font-weight: 700;
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .info-panel h5::after {
            content: '';
            flex-grow: 1;
            height: 1px;
            background: var(--card-border);
        }

        .info-panel p {
            color: var(--text-muted);
            line-height: 1.6;
        }

        .info-list {
            list-style: none;
            padding: 0;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        .info-list li {
            padding: 1.25rem;
            background: var(--glass-bg);
            border-radius: 16px;
            border: 1px solid transparent;
            transition: all 0.3s ease;
        }

        .info-list li:hover {
            border-color: var(--card-border);
            background: rgba(255, 255, 255, 0.05);
        }

        .info-list li strong {
            display: block;
            color: #fff;
            margin-bottom: 0.5rem;
            font-size: 1.1rem;
        }

        .info-list li span {
            color: var(--text-muted);
            font-size: 0.95rem;
        }

        .table-custom {
            background: var(--card-bg);
            border-radius: 20px;
            overflow: hidden;
            border: 1px solid var(--card-border);
        }

        .table-custom th {
            background: rgba(255,255,255,0.02) !important;
            color: #fff !important;
            font-weight: 600 !important;
            text-transform: uppercase;
            font-size: 0.8rem;
            letter-spacing: 1px;
            padding: 1.25rem !important;
            border-bottom: 1px solid var(--card-border) !important;
        }

        .table-custom td {
            padding: 1.25rem !important;
            vertical-align: middle !important;
            border-bottom: 1px solid var(--card-border) !important;
            color: #e0e0e0 !important;
        }

        .table-custom tr:last-child td {
            border-bottom: none !important;
        }

        .btn-modern {
            padding: 8px 20px;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-edit { background: rgba(13, 202, 240, 0.1); color: #0dcaf0; border: 1px solid rgba(13, 202, 240, 0.2); }
        .btn-edit:hover { background: #0dcaf0; color: #fff; }

        .btn-delete { background: rgba(220, 53, 69, 0.1); color: #dc3545; border: 1px solid rgba(220, 53, 69, 0.2); }
        .btn-delete:hover { background: #dc3545; color: #fff; }
    </style>
</head>

<body>
    <div class="d-flex">
        <?php include_once 'sidebar.php'; // NOSONAR ?>

        <!-- Main Content -->
        <div class="content flex-grow-1">
            <!-- Premium Navbar -->
            <nav class="welcome-navbar">
                <h2 class="welcome-text focus-in-contract">
                    Welcome back, <span><?= htmlspecialchars($_SESSION['admin_username']) ?></span>
                </h2>
                <div class="ms-auto d-flex align-items-center gap-3">
                    <div class="current-date" style="color: var(--text-muted); font-weight: 500; font-size: 0.9rem;">
                        <i class="far fa-calendar-alt me-2"></i><?= date('F d, Y') ?>
                    </div>
                </div>
            </nav>

            <div class="p-4 p-lg-5">

            <?php if ($show_reviews): ?>
                <!-- CLIENT REVIEWS MANAGEMENT -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <a href="index.php" class="text-info text-decoration-none small"><i class="fas fa-arrow-left me-1"></i> Back to Dashboard</a>
                        <h3 class="mt-2 mb-0" style="color:#fff;"><i class="fas fa-comment-dots me-2 text-warning"></i> Client Reviews</h3>
                        <p class="text-muted small mb-0">Manage testimonials that appear on the website</p>
                    </div>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#reviewModal" onclick="resetReviewForm()">
                        <i class="fas fa-plus me-2"></i>Add Review
                    </button>
                </div>

                <?php if ($review_msg): ?>
                    <div class="alert alert-success border-0 bg-success bg-opacity-10 text-success py-2 mb-4"><?= htmlspecialchars($review_msg) ?></div>
                <?php endif; ?>

                <?php
                $reviews = $pdo->query("SELECT * FROM testimonials ORDER BY id DESC")->fetchAll();
                ?>

                <div class="table-custom">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Client</th>
                                    <th>Review</th>
                                    <th>Rating</th>
                                    <th>Date</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($reviews)): ?>
                                    <tr><td colspan="5" class="text-center py-5 text-muted">
                                        <i class="fas fa-comment-slash fa-3x mb-3 opacity-25"></i>
                                        <p class="mb-0">No reviews yet. Add one to get started.</p>
                                    </td></tr>
                                <?php else: ?>
                                    <?php foreach ($reviews as $r): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold text-white"><?= htmlspecialchars($r['client_name']) ?></div>
                                                <div class="small text-muted"><?= htmlspecialchars($r['position']) ?></div>
                                            </td>
                                            <td style="max-width:350px;">
                                                <div class="text-truncate" style="max-width:350px;"><?= htmlspecialchars($r['content']) ?></div>
                                            </td>
                                            <td>
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <i class="fa-<?= $i <= $r['rating'] ? 'solid' : 'regular' ?> fa-star text-warning" style="font-size:0.85rem;"></i>
                                                <?php endfor; ?>
                                            </td>
                                            <td class="text-muted small"><?= isset($r['created_at']) ? date('M d, Y', strtotime($r['created_at'])) : 'N/A' ?></td>
                                            <td class="text-end">
                                                <div class="d-flex justify-content-end gap-2">
                                                    <button class="btn-modern btn-edit" onclick='editReview(<?= json_encode($r) ?>)'>
                                                        <i class="fas fa-pen-nib"></i>
                                                    </button>
                                                    <a href="?show_reviews=1&delete_review=<?= $r['id'] ?>" class="btn-modern btn-delete" onclick="return confirm('Delete this review?')">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Review Modal (Add/Edit) -->
                <div class="modal fade" id="reviewModal" tabindex="-1">
                    <div class="modal-dialog">
                        <form method="POST" action="index.php?show_reviews=1" class="modal-content bg-dark text-white border-secondary shadow-lg">
                            <div class="modal-header border-secondary">
                                <h5 class="modal-title" id="reviewModalTitle">Add Client Review</h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <input type="hidden" name="review_action" id="review_action" value="add">
                                <input type="hidden" name="review_id" id="review_id">
                                <div class="mb-3">
                                    <label for="rv_client_name" class="form-label small text-muted">Client Name *</label>
                                    <input type="text" name="client_name" id="rv_client_name" class="form-control" required placeholder="e.g. John Smith">
                                </div>
                                <div class="mb-3">
                                    <label for="rv_position" class="form-label small text-muted">Position / Company</label>
                                    <input type="text" name="position" id="rv_position" class="form-control" placeholder="e.g. CEO, TechCorp">
                                </div>
                                <div class="mb-3">
                                    <label for="rv_content" class="form-label small text-muted">Review Content *</label>
                                    <textarea name="content" id="rv_content" class="form-control" rows="4" required placeholder="What the client said..."></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="rv_rating" class="form-label small text-muted">Rating (1-5 Stars)</label>
                                    <select name="rating" id="rv_rating" class="form-select">
                                        <option value="5">★★★★★ (5)</option>
                                        <option value="4">★★★★☆ (4)</option>
                                        <option value="3">★★★☆☆ (3)</option>
                                        <option value="2">★★☆☆☆ (2)</option>
                                        <option value="1">★☆☆☆☆ (1)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="modal-footer border-secondary">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-primary px-4" id="reviewSubmitBtn">Add Review</button>
                            </div>
                        </form>
                    </div>
                </div>

                <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
                <script>
                    function resetReviewForm() {
                        document.getElementById('reviewModalTitle').innerText = 'Add Client Review';
                        document.getElementById('reviewSubmitBtn').innerText = 'Add Review';
                        document.getElementById('review_action').value = 'add';
                        document.getElementById('review_id').value = '';
                        document.getElementById('rv_client_name').value = '';
                        document.getElementById('rv_position').value = '';
                        document.getElementById('rv_content').value = '';
                        document.getElementById('rv_rating').value = '5';
                    }
                    function editReview(r) {
                        document.getElementById('reviewModalTitle').innerText = 'Edit Client Review';
                        document.getElementById('reviewSubmitBtn').innerText = 'Update Review';
                        document.getElementById('review_action').value = 'edit';
                        document.getElementById('review_id').value = r.id;
                        document.getElementById('rv_client_name').value = r.client_name;
                        document.getElementById('rv_position').value = r.position;
                        document.getElementById('rv_content').value = r.content;
                        document.getElementById('rv_rating').value = r.rating;
                        new bootstrap.Modal(document.getElementById('reviewModal')).show();
                    }
                </script>
            <?php else: ?>



                <?php
                // Check for Birthdays today
                $today = date('m-d');
                $stmt_bday = $pdo->prepare("SELECT full_name, username FROM users WHERE strftime('%m-%d', birthday) = ?");
                if ($db_type === 'mysql') {
                    $stmt_bday = $pdo->prepare("SELECT full_name, username FROM users WHERE DATE_FORMAT(birthday, '%m-%d') = ?");
                }
                $stmt_bday->execute([$today]);
                $birthdays = $stmt_bday->fetchAll();
                ?>

                <?php foreach ($birthdays as $b): ?>
                    <div class="alert-birthday animate__animated animate__fadeInDown">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-gift fa-3x me-4"></i>
                            <div>
                                <h4 class="mb-1 fw-bold">Happy Birthday,
                                    <?= htmlspecialchars($b['full_name'] ?: $b['username']) ?>!
                                </h4>
                                <p class="mb-0 opacity-75">Wishing you a spectacular year ahead filled with joy and success.</p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if (isManager() || isSuperAdmin()): ?>
                    <div class="stat-grid">
                        <a href="services.php" class="card-stat" style="--accent-color: #0d6efd;">
                            <div class="icon-box"><i class="fas fa-tools"></i></div>
                            <h2><?= $total_services ?></h2>
                            <span class="label">Total Services</span>
                        </a>

                        <a href="blogs.php" class="card-stat" style="--accent-color: #198754;">
                            <div class="icon-box"><i class="fas fa-blog"></i></div>
                            <h2><?= $total_blogs ?></h2>
                            <span class="label">Total Blog Posts</span>
                        </a>

                        <a href="team.php" class="card-stat" style="--accent-color: #ffc107;">
                            <div class="icon-box"><i class="fas fa-users"></i></div>
                            <h2><?= $total_team ?></h2>
                            <span class="label">Team Members</span>
                        </a>

                        <a href="industries.php" class="card-stat" style="--accent-color: #dc3545;">
                            <div class="icon-box"><i class="fas fa-industry"></i></div>
                            <h2><?= $total_industries ?></h2>
                            <span class="label">Total Industries</span>
                        </a>

                        <a href="portfolio.php" class="card-stat" style="--accent-color: #6c757d;">
                            <div class="icon-box"><i class="fas fa-briefcase"></i></div>
                            <h2><?= $total_projects ?></h2>
                            <span class="label">Total Projects</span>
                        </a>

                        <a href="branches.php" class="card-stat" style="--accent-color: #9c27b0;">
                            <div class="icon-box"><i class="fas fa-building"></i></div>
                            <h2><?= $total_branches ?></h2>
                            <span class="label">Total Branches</span>
                        </a>

                        <?php if (hasPermission('manage_gallery')): ?>
                        <a href="office_gallery.php" class="card-stat" style="--accent-color: #0dcaf0;">
                            <div class="icon-box"><i class="fas fa-images"></i></div>
                            <h2><?= $total_gallery ?></h2>
                            <span class="label">Gallery Images</span>
                        </a>
                        <?php endif; ?>

                        <a href="index.php?show_reviews=1" class="card-stat" style="--accent-color: #0dcaf0;">
                            <div class="icon-box"><i class="fas fa-comment-dots"></i></div>
                            <h2><?= $total_testimonials ?></h2>
                            <span class="label">Client Reviews</span>
                        </a>
                    </div>
                <?php else:
                    // Fetch blogs specific to the logged-in author
                    $stmt_my_blogs = $pdo->prepare("SELECT * FROM blogs WHERE author = ? ORDER BY id DESC");
                    $stmt_my_blogs->execute([$_SESSION['admin_username']]);
                    $my_blogs = $stmt_my_blogs->fetchAll();
                    ?>
                    <!-- Blogger Exclusive Dashboard View -->
                    <div class="row">
                        <div class="col-lg-4 col-md-6 mb-4">
                            <a href="blogs.php" class="card card-stat p-4 h-100 text-decoration-none" style="--accent-color: #198754;">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h2><?= count($my_blogs) ?></h2>
                                        <span>My Blog Posts</span>
                                    </div>
                                    <div class="icon-wrapper">
                                        <i class="fas fa-blog"></i>
                                    </div>
                            </a>
                        </div>
                    </div>

                    <div class="card p-4 mt-4 table-custom animate__animated animate__fadeInUp">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h5 class="mb-0 text-white"><i class="fas fa-feather-pointed me-2"
                                    style="color: #198754;"></i> My Published Content</h5>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Content Preview</th>
                                        <th>Details</th>
                                        <th>Publication Date</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($my_blogs)): ?>
                                        <tr>
                                            <td colspan="4" class="text-center py-5 text-muted">
                                                <i class="fas fa-cloud-upload-alt fa-3x mb-3 opacity-25"></i>
                                                <p class="mb-0">You haven't published any blogs yet.</p>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($my_blogs as $b): ?>
                                            <tr>
                                                <td>
                                                    <?php if ($b['image']): ?>
                                                        <img src="../<?= htmlspecialchars($b['image']) ?>"
                                                            style="width: 60px; height: 40px; object-fit: cover; border-radius: 8px; border: 1px solid var(--card-border);" alt="Post thumbnail">
                                                    <?php else: ?>
                                                        <div style="width:60px; height:40px; background:#1a1a1a; border-radius: 8px; display:flex; align-items:center; justify-content:center;">
                                                            <i class="fas fa-image text-muted"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="fw-bold text-white mb-1"><?= htmlspecialchars($b['title']) ?></div>
                                                    <div class="badge bg-dark border border-secondary"><?= htmlspecialchars($b['category']) ?></div>
                                                </td>
                                                <td class="text-muted">
                                                    <i class="far fa-clock me-1"></i> <?= date('M d, Y', strtotime($b['created_at'])) ?>
                                                </td>
                                                <td class="text-end">
                                                    <div class="d-flex justify-content-end gap-2">
                                                        <a href="blogs.php?edit=<?= $b['id'] ?>" class="btn-modern btn-edit text-decoration-none">
                                                            <i class="fas fa-pen-nib pe-2"></i>Edit
                                                        </a>
                                                        <a href="blogs.php?delete=<?= $b['id'] ?>" class="btn-modern btn-delete text-decoration-none"
                                                            onclick="return confirm('Delete this post permanently?')">
                                                            <i class="fas fa-trash-alt pe-2"></i>Delete
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (isManager() || isSuperAdmin()): ?>
                    <div class="info-panel animate__animated animate__fadeInUp">
                        <h5><i class="fas fa-rocket text-primary"></i> Master Dashboard Guide</h5>
                        <p>Welcome to your completely customized CRM Dashboard! Everything here scales seamlessly to automatically reflect changes across the entire Satvarth Solutions frontend environment. Manage data dynamically without ever having to write code.</p>
                        
                        <ul class="info-list">
                            <li>
                                <strong><i class="fas fa-tools me-2 text-primary"></i> Services</strong>
                                <span>Add, edit, or remove the primary solutions offered globally on the site.</span>
                            </li>
                            <li>
                                <strong><i class="fas fa-project-diagram me-2 text-primary"></i> Projects</strong>
                                <span>Showcase your latest work, categorize them by industries, and assign featured images.</span>
                            </li>
                            <li>
                                <strong><i class="fas fa-map-marker-alt me-2 text-primary"></i> Global Branches</strong>
                                <span>Enter your global presence; this updates the Contact Us page dynamically.</span>
                            </li>
                            <li>
                                <strong><i class="fas fa-cog me-2 text-primary"></i> Global Settings</strong>
                                <span>Control universal attributes like Vision, Mission, Social Links, and primary Phone Numbers.</span>
                            </li>
                        </ul>
                    </div>
                <?php endif; ?>
            <?php endif; /* end show_reviews else */ ?>
            </div>
        </div>
    </div>
</body>

</html>
