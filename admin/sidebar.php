<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<style>
    <?php
    global $pdo;
    $male_avatars_sb = glob('../images/avatar/male/*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE) ?: ['../images/avatar/male/276970fb-55f6-4da0-b842-485ca8e77679.jpg'];
    $female_avatars_sb = glob('../images/avatar/female/*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE) ?: ['../images/avatar/female/221c863c-c6b8-45da-88a9-2f789d6a37e3.jpg'];
    $sidebar_avatar = $male_avatars_sb[0];

    if (isset($_SESSION['admin_id']) && isset($pdo)) {
        try {
            $stmt_sb = $pdo->prepare("SELECT profile_image, gender FROM users WHERE id = ?");
            $stmt_sb->execute([$_SESSION['admin_id']]);
            $sb_user = $stmt_sb->fetch();
            if ($sb_user) {
                if (!empty($sb_user['profile_image'])) {
                    $sidebar_avatar = '../' . ltrim($sb_user['profile_image'], '/');
                } elseif ($sb_user['gender'] == 'female') {
                    $sidebar_avatar = $female_avatars_sb[0];
                }
            }
        } catch (Exception $e) {
            // Silently fail if database is not initialized during sidebar load
        }
    }
    ?>
    @import url('https://fonts.googleapis.com/css2?family=Jost:wght@300;400;500;600;700&family=Russo+One&display=swap');

    body {
        font-family: 'Jost', sans-serif;
        background: #040404 !important;
        color: #e0e0e0 !important;
    }

    h1,
    h2,
    h3,
    h4,
    h5,
    h6 {
        font-family: 'Russo One', sans-serif;
        color: #ffffff;
        letter-spacing: 0.5px;
    }

    /* Override main area background */
    .bg-light {
        background-color: #040404 !important;
    }

    /* Sidebar Styling */
    .sidebar {
        min-height: 100vh;
        width: 280px;
        flex-shrink: 0;
        background: #0a0a0a;
        color: #fff;
        border-right: 1px solid #1f1f1f;
    }

    .sidebar a {
        color: #a0a0a0;
        text-decoration: none;
        padding: 14px 24px;
        display: block;
        white-space: nowrap;
        border-left: 3px solid transparent;
        transition: all 0.3s ease;
        font-weight: 500;
        font-size: 1.05rem;
    }

    .sidebar a:hover,
    .sidebar a.active {
        color: #ffffff;
        background: #141414;
        border-left-color: #0d6efd;
    }

    /* Component Overrides - Cards */
    .card:not(.card-stat), .subtopic-card {
        background-color: #111 !important;
        border: 1px solid #222 !important;
        color: #eeeeee !important;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.5) !important;
    }

    .card-header {
        background-color: #151515 !important;
        border-bottom: 1px solid #222 !important;
        color: #ffffff !important;
    }

    /* Component Overrides - Form Controls */
    .form-control,
    .form-select,
    input,
    textarea,
    select {
        background-color: #1a1a1a !important;
        border: 1px solid #333 !important;
        color: #ffffff !important;
    }

    .form-control:focus,
    .form-select:focus,
    input:focus,
    textarea:focus {
        background-color: #222 !important;
        border-color: #198754 !important;
        box-shadow: none !important;
        color: #ffffff !important;
    }

    ::placeholder {
        color: #777777 !important;
        opacity: 1;
        /* Firefox */
    }

    :-ms-input-placeholder {
        /* Internet Explorer 10-11 */
        color: #777777 !important;
    }

    ::-ms-input-placeholder {
        /* Microsoft Edge */
        color: #777777 !important;
    }

    label {
        color: #aaaaaa;
        font-weight: 500;
        margin-bottom: 5px;
    }

    /* Component Overrides - Tables */
    table.table {
        color: #e0e0e0;
        --bs-table-bg: transparent;
        --bs-table-color: #e0e0e0;
        --bs-table-hover-bg: #1a1a1a;
        --bs-table-hover-color: #fff;
        --bs-table-striped-bg: #0a0a0a;
    }

    table.table-striped>tbody>tr:nth-of-type(odd)>* {
        --bs-table-accent-bg: #0a0a0a;
        color: #e0e0e0;
    }

    th,
    td {
        border-color: #1f1f1f !important;
        color: #e0e0e0 !important;
    }

    thead th {
        background-color: #111 !important;
        color: #fff !important;
        border-bottom: 2px solid #333 !important;
    }

    /* Component Overrides - Modal */
    .modal-content {
        background-color: #0f0f0f;
        border: 1px solid #333;
        color: #e0e0e0;
    }

    .modal-header,
    .modal-footer {
        border-color: #1f1f1f;
    }

    .btn-close {
        filter: invert(1) grayscale(100%) brightness(200%);
    }

    /* Component Overrides - Alerts */
    .alert-success {
        background-color: rgba(25, 135, 84, 0.15) !important;
        color: #4fe094 !important;
        border: 1px solid rgba(25, 135, 84, 0.3) !important;
    }

    .alert-danger {
        background-color: rgba(220, 53, 69, 0.15) !important;
        color: #ff6b7e !important;
        border: 1px solid rgba(220, 53, 69, 0.3) !important;
    }

    .alert-info {
        background-color: rgba(13, 202, 240, 0.15) !important;
        color: #6edff6 !important;
        border: 1px solid rgba(13, 202, 240, 0.3) !important;
    }

    .text-muted {
        color: #888 !important;
    }
</style>
<!-- Sidebar -->
<div class="sidebar">
    <div class="text-center px-3 d-flex flex-column justify-content-center"
        style="height: 140px; border-bottom: 1px solid #1f1f1f; margin-bottom: 20px;">
        <div class="mb-2">
            <img src="../images/logo6.svg" alt="Satvarth Logo" class="img-fluid" style="max-height: 40px;">
        </div>
        <div class="d-flex align-items-center justify-content-center gap-2 px-2 mt-1">
            <img src="<?= htmlspecialchars($sidebar_avatar) ?>" class="rounded-circle"
                style="width: 42px; height: 42px; object-fit: cover; border: 2px solid #333; image-rendering: pixelated;"
                alt="Profile Avatar"
                data-fallback="<?= htmlspecialchars($male_avatars_sb[0]) ?>">
            <div class="text-start">
                <div class="fw-bold text-white small mb-0" style="line-height: 1.2;">
                    <?= htmlspecialchars($_SESSION['admin_username'] ?? 'User') ?>
                </div>
                <?php
                $badge_class = 'warning text-dark';
                if (isSuperAdmin()) {
                    $badge_class = 'danger';
                } elseif (isManager()) {
                    $badge_class = 'success';
                }
                ?>
                <div class="badge bg-<?= $badge_class ?> mt-1"
                    style="font-size: 0.65rem;">
                    <?= strtoupper($_SESSION['admin_role'] ?? 'ACCESS') ?>
                </div>
            </div>
        </div>
    </div>
    <?php if (isManager() || isSuperAdmin()): ?>
        <a href="index.php" class="<?= $current_page == 'index.php' ? 'active' : '' ?>"><i class="fas fa-home me-2"></i>
            Dashboard</a>
        <a href="index.php?show_reviews=1" class="<?= isset($_GET['show_reviews']) ? 'active' : '' ?>"><i class="fas fa-comment-dots me-2 text-warning"></i> Client Reviews</a>
    <?php endif; ?>

    <a href="profile.php" class="<?= $current_page == 'profile.php' ? 'active' : '' ?>"><i
            class="fas fa-user-circle me-2"></i> My Profile</a>

    <?php if (hasPermission('manage_blogs')): ?>
        <a href="blogs.php" class="<?= $current_page == 'blogs.php' ? 'active' : '' ?>"><i class="fas fa-blog me-2"></i>
            Manage Blogs</a>
    <?php endif; ?>

    <?php if (hasPermission('manage_settings') || hasPermission('manage_portfolio')): ?>
        <a href="<?= hasPermission('manage_settings') ? 'services.php' : 'portfolio.php' ?>" class="<?= in_array($current_page, ['portfolio.php', 'industries.php', 'services.php']) ? 'active' : '' ?>"><i
                class="fas fa-briefcase me-2"></i> Manage Business</a>
    <?php endif; ?>

    <?php if (isSuperAdmin()): ?>
        <a href="subscribers.php" class="<?= $current_page == 'subscribers.php' ? 'active' : '' ?>"><i class="fas fa-bullhorn me-2 text-warning"></i> Subscribers & Marketing</a>
    <?php endif; ?>

    <?php if (hasPermission('manage_gallery') || isManager()): ?>
    <a href="office_gallery.php" class="<?= $current_page == 'office_gallery.php' ? 'active' : '' ?>"><i
            class="fas fa-images me-2"></i> Office Gallery</a>
    <?php endif; ?>

    <?php if (isManager()): ?>
    <a href="jobs.php" class="<?= $current_page == 'jobs.php' ? 'active' : '' ?>"><i
            class="fas fa-briefcase me-2"></i> Manage Careers</a>
    <?php endif; ?>

    <?php if (hasPermission('manage_inquiries')): ?>
        <a href="inquiries.php" class="<?= $current_page == 'inquiries.php' ? 'active' : '' ?>"><i
                class="fas fa-envelope-open-text me-2"></i> Inquiries</a>
    <?php endif; ?>

    <?php if (hasPermission('manage_users') || isSuperAdmin()):
        $admin_link = 'logs.php';
        if (hasPermission('manage_users')) {
            $admin_link = 'team.php';
        }
    ?>
        <a href="<?= $admin_link ?>" class="<?= in_array($current_page, ['team.php', 'users.php', 'logs.php']) ? 'active' : '' ?>"><i
                class="fas fa-users-cog me-2"></i> User Management</a>
    <?php endif; ?>

    <?php if (hasPermission('manage_settings') || hasPermission('manage_faqs') || isSuperAdmin() || isManager()):
        $settings_link = 'settings.php';
        if (!hasPermission('manage_settings') && (hasPermission('manage_faqs') || isManager() || isSuperAdmin())) {
            $settings_link = 'faqs.php';
        }
    ?>
        <a href="<?= $settings_link ?>" class="<?= in_array($current_page, ['settings.php', 'branches.php', 'faqs.php', 'vision_mission.php']) ? 'active' : '' ?>"><i
                class="fas fa-cog me-2"></i> Global Settings</a>
    <?php endif; ?>

    

    <a href="../index.php" target="_blank" class="mt-4"><i class="fas fa-external-link-alt me-2"></i> View Website</a>
    <a href="logout.php" class="text-danger"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
</div>
<script>
    // Global image error handler for avatars within sidebar
    document.addEventListener('error', function (e) {
        if (e.target.tagName === 'IMG' && e.target.hasAttribute('data-fallback')) {
            const fallback = e.target.getAttribute('data-fallback');
            if (fallback && e.target.src !== fallback) {
                e.target.src = fallback;
            }
        }
    }, true);
</script>
