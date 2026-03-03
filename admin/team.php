<?php
include_once 'config.php'; // NOSONAR
requireLogin();

if (!hasPermission('manage_users')) {
    header("Location: unauthorized.php");
    exit;
}

$upload_dir = '../images/profiles/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    if ($id != $_SESSION['admin_id'] && $id != 1) {
        // Superadmins can delete anyone except ID 1 and themselves.
        // Others can only delete non-superadmins.
        if (isSuperAdmin()) {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$id]);
        } else {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role != 'superadmin'");
            $stmt->execute([$id]);
        }
        
        logActivity("Delete Team Member", "Deleted team member/user ID: $id" . (isSuperAdmin() ? " (Superadmin Action)" : ""));
        header("Location: team.php?msg=Deleted");
    } else {
        header("Location: team.php?error=CannotDeleteRestrict");
    }
    exit;
}

// Handle Insert/Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? null;
    $full_name = $_POST['name'];
    $position = $_POST['position'];
    $gender = $_POST['gender'] ?? 'male';
    $bio = $_POST['bio'];
    $facebook = $_POST['facebook'];
    $twitter = $_POST['twitter'];
    $instagram = $_POST['instagram'];
    $github = $_POST['github'];
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'blogger';
    $show_on_team = isset($_POST['show_on_team']) ? 1 : 0;
    $experience = $_POST['experience'] ?? '';

    // Handle skills
    $skills = [];
    if (isset($_POST['skill_name']) && is_array($_POST['skill_name'])) {
        for ($i = 0; $i < count($_POST['skill_name']); $i++) {
            if (!empty($_POST['skill_name'][$i])) {
                $skills[] = [
                    'name' => $_POST['skill_name'][$i],
                    'rating' => (int) $_POST['skill_rating'][$i]
                ];
            }
        }
    }
    $skills_json = json_encode($skills);

    $image_path = $_POST['existing_image'] ?? '';

    // Handle image upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $temp_name = $_FILES['image']['tmp_name'];
        $new_name = time() . '_' . $_FILES['image']['name'];
        if (move_uploaded_file($temp_name, $upload_dir . $new_name)) {
            optimizeImage($upload_dir . $new_name, $upload_dir . $new_name);
            $image_path = 'images/profiles/' . $new_name;
        }
    }

    if ($id) {
        if (!isSuperAdmin()) {
            // Check if they are trying to edit a superadmin
            $checkStmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
            $checkStmt->execute([$id]);
            $targetUser = $checkStmt->fetch();
            if ($targetUser && $targetUser['role'] === 'superadmin') {
                logActivity("Unauthorized Attempt", "Manager attempted to edit superadmin ID $id");
                header("Location: team.php?error=CannotEditSuperadmin");
                exit;
            }
            // Prevent manager from promoting someone to superadmin
            if ($role === 'superadmin') {
                $role = $targetUser['role'] ?? 'blogger';
            }
        }

        // Fetch current user data
        $stmt_cur = $pdo->prepare("SELECT email, username FROM users WHERE id = ?");
        $stmt_cur->execute([$id]);
        $curr_user = $stmt_cur->fetch();
        $email = trim($_POST['email'] ?? $curr_user['email']);
        $username = $curr_user['username']; // Username is IMMUTABLE after creation

        // Check for email uniqueness if changed
        if ($email !== $curr_user['email']) {
            $e_check = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $e_check->execute([$email, $id]);
            if ($e_check->fetch()) {
                die("Error: This email is already assigned to another user.");
            }
        }

        // Update basic info. NO PASSWORD in this query.
        $sql = "UPDATE users SET full_name=?, position=?, gender=?, bio=?, facebook=?, twitter=?, instagram=?, github=?, profile_image=?, skills=?, show_on_team=?, role=?, experience=?, email=? WHERE id=?";
        $params = [$full_name, $position, $gender, $bio, $facebook, $twitter, $instagram, $github, $image_path, $skills_json, $show_on_team, $role, $experience, $email, $id];

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        logActivity("Update Team Member", "Updated member info for: " . $full_name . " (Password skipped)");
        header("Location: team.php?msg=Updated");
    } else {
        $email = trim($_POST['email'] ?? '');
        if (empty($email) || empty($full_name)) {
            die("Email and Full Name are required for new members.");
        }

        // Check if email already exists
        $e_check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $e_check->execute([$email]);
        if ($e_check->fetch()) {
            die("Error: A user with this email already exists.");
        }

        if (!isSuperAdmin() && $role === 'superadmin') {
            $role = 'manager'; // Downgrade unauthorized promotion
        }

        // Auto-generate Unique Username (Slug) from Full Name
        $base_username = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '_', $full_name), '_'));
        $username = $base_username;

        // Ensure uniqueness
        $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
        $check_stmt->execute([$username]);
        if ($check_stmt->fetchColumn() > 0) {
            $username = $base_username . '_' . rand(1000, 9999);
        }

        // Auto-generate default password: name@123
        $name_part = explode('@', $email)[0];
        $default_password = $name_part . '@123';
        $hashed_password = password_hash($default_password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("INSERT INTO users (full_name, position, gender, bio, facebook, twitter, instagram, github, profile_image, skills, show_on_team, role, username, email, password, experience, force_password_change) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
        $stmt->execute([$full_name, $position, $gender, $bio, $facebook, $twitter, $instagram, $github, $image_path, $skills_json, $show_on_team, $role, $username, $email, $hashed_password, $experience]);

        // Send Welcome Email
        sendWelcomeEmail($email, $full_name, $role, $default_password, $username, $position);

        logActivity("Create Team Member", "Created member: $full_name ($email) with Email ID: $username");
        header("Location: team.php?msg=Added&pass=" . urlencode($default_password) . "&uid=" . urlencode($username) . "&email=" . urlencode($email));
    }
    exit;
}

// Fetch dynamic roles for the form and filters
$all_roles = $pdo->query("SELECT role_name FROM roles ORDER BY role_name ASC")->fetchAll(PDO::FETCH_COLUMN);

$search = $_GET['search'] ?? '';
$role_filter = $_GET['role'] ?? '';
$where = "WHERE 1=1";
$params = [];

if (!empty($search)) {
    $where .= " AND (full_name LIKE ? OR position LIKE ? OR username LIKE ?)";
    $params = array_merge($params, ['%' . $search . '%', '%' . $search . '%', '%' . $search . '%']);
}

if (!empty($role_filter)) {
    $where .= " AND role = ?";
    $params[] = $role_filter;
}

$stmt = $pdo->prepare("SELECT * FROM users $where ORDER BY id DESC");
$stmt->execute($params);
$team_members = $stmt->fetchAll();

$edit_member = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([(int) $_GET['edit']]);
    $edit_member = $stmt->fetch();

    if ($edit_member && $edit_member['role'] === 'superadmin' && !isSuperAdmin()) {
        header("Location: team.php?error=CannotEditSuperadmin");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Team & Access Management - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .skill-row {
            background: rgba(128, 128, 128, 0.05);
            border-radius: 8px;
            padding: 10px;
            margin-bottom: 10px;
            border: 1px solid rgba(128, 128, 128, 0.2);
        }

        .table-card {
            height: 100%;
            border-radius: 12px;
        }

        .form-card {
            border-radius: 12px;
        }
    </style>
</head>

<body class="bg-light">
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
                    <i class="fas fa-users-cog me-2" style="color: #0dcaf0;"></i> User Management
                </h2>
                <div class="ms-auto d-flex gap-2 mb-2">
                    <a href="users.php" class="btn btn-sm btn-outline-info"><i class="fas fa-list me-2"></i> User List</a>
                </div>
            </nav>
            
            <div class="bg-black border-bottom border-dark px-4 pt-2 mb-4 d-flex" style="background: #0a0a0a !important;">
                <?php if(hasPermission('manage_users')): ?>
                <a href="team.php" class="text-decoration-none px-4 py-2 bg-dark text-white border border-bottom-0 border-dark rounded-top me-1 fw-bold" style="opacity: 1;">Manage Team</a>
                <a href="users.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top me-1">User Management</a>
                <?php endif; ?>
                <?php if(hasPermission('manage_roles')): ?>
                <a href="roles.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top me-1">Roles & Permissions</a>
                <?php endif; ?>
                <?php if(isSuperAdmin()): ?>
                <a href="logs.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top">Activity Logs</a>
                <?php endif; ?>
            </div>

            <div class="px-4 pb-4">

                <?php if (isset($_GET['msg'])): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i> Action performed successfully!
                        <?php if (isset($_GET['email'])): ?>
                            <br><strong>Registered Email:</strong> <code><?= htmlspecialchars($_GET['email'] ?? '') ?></code>
                        <?php endif; ?>
                        <?php if (isset($_GET['pass'])): ?>
                            <br><strong>Note:</strong> Default password set to:
                            <code class="text-danger"><?= htmlspecialchars($_GET['pass'] ?? '') ?></code>
                        <?php endif; ?>
                        <?php if (isset($_GET['uid'])): ?>
                            <br><strong>Email:</strong> <code><?= htmlspecialchars($_GET['uid'] ?? '') ?></code>
                        <?php endif; ?>
                        <div class="mt-3">
                            <a href="login.php" class="btn btn-sm btn-dark text-white"><i class="fas fa-sign-in-alt me-1"></i> Go to Login Page</a>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="row">
                    <!-- Left Side: Table -->
                    <div class="col-xl-8 col-lg-7 mb-4">
                        <div class="card p-3 shadow-sm table-card">
                            <!-- Combined Filter Header -->
                            <div class="mb-3 border-bottom pb-3">
                                <form method="GET" class="row g-2 align-items-center">
                                    <div class="col-auto">
                                        <span class="text-muted small fw-bold">Filter By:</span>
                                    </div>
                                    <div class="col-md-3">
                                        <select name="role" class="form-select form-select-sm"
                                            onchange="this.form.submit()">
                                            <option value="">All Roles</option>
                                            <?php foreach ($all_roles as $name): ?>
                                                <option value="<?= htmlspecialchars($name) ?>"
                                                    <?= $role_filter == $name ? 'selected' : '' ?>>
                                                    <?= ucfirst($name) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <?php if (isSuperAdmin()): ?>
                                    <div class="col-auto">

                                    </div>
                                    <?php endif; ?>
                                    <div class="col-md-5">
                                        <div class="input-group input-group-sm">
                                            <input class="form-control" type="search" name="search"
                                                placeholder="Search name, position, ID..."
                                                value="<?= htmlspecialchars($search) ?>">
                                            <button class="btn btn-dark" type="submit"><i
                                                    class="fas fa-search"></i></button>
                                        </div>
                                    </div>
                                    <?php if (!empty($search) || !empty($role_filter)): ?>
                                        <div class="col-auto">
                                            <a href="team.php" class="btn btn-sm btn-outline-secondary"
                                                title="Clear Filters">
                                                <i class="fas fa-times"></i>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </form>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover mt-2">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Member</th>
                                            <th>Access Role</th>
                                            <th>Position</th>

                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($team_members as $member): ?>
                                            <tr
                                                class="<?= (isset($_GET['edit']) && $_GET['edit'] == $member['id']) ? 'table-primary' : '' ?>">
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <?php
                                                        static $male_avatars = null;
                                                        static $female_avatars = null;

                                                        if ($male_avatars === null) {
                                                            $male_avatars = glob('../images/avatar/male/*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE) ?: ['../images/profiles/male.png'];
                                                        }
                                                        if ($female_avatars === null) {
                                                            $female_avatars = glob('../images/avatar/female/*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE) ?: ['../images/profiles/female.png'];
                                                        }

                                                        if (!empty($member['profile_image']) && filter_var($member['profile_image'], FILTER_VALIDATE_URL) === false && !file_exists('../' . $member['profile_image'])) {
                                                            $display_img = '';
                                                        } else {
                                                            $display_img = $member['profile_image'] ? '../' . $member['profile_image'] : '';
                                                        }

                                                        if (empty($display_img)) {
                                                            if ($member['gender'] == 'female') {
                                                                $display_img = $female_avatars[$member['id'] % count($female_avatars)];
                                                            } else {
                                                                $display_img = $male_avatars[$member['id'] % count($male_avatars)];
                                                            }
                                                        }

                                                        $fallback_avatar = ($member['gender'] == 'female') ? $female_avatars[0] : $male_avatars[0];
                                                        ?>
                                                        <img src="<?= htmlspecialchars($display_img) ?>"
                                                            class="rounded-circle me-3 shadow-sm member-avatar"
                                                            style="width: 48px; height: 48px; object-fit: cover; object-position: center top; background-color: #ffffff; border: 2px solid #eaeaea;"
                                                            alt="Member Avatar"
                                                            data-fallback="<?= htmlspecialchars($fallback_avatar) ?>">
                                                        <div>
                                                            <div class="fw-bold">
                                                                <?= htmlspecialchars($member['full_name'] ?: ($member['username'] ?: '')) ?>
                                                            </div>
                                                            <small
                                                                class="text-muted d-block small"><?= htmlspecialchars($member['email'] ?? 'No Email') ?></small>
                                                            <small
                                                                class="text-muted">@<?= htmlspecialchars($member['username']) ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="align-middle">
                                                    <?php
                                                    $role_class = 'warning text-dark';
                                                    if ($member['role'] == 'superadmin') {
                                                        $role_class = 'danger';
                                                    } elseif ($member['role'] == 'manager') {
                                                        $role_class = 'success';
                                                    }
                                                    ?>
                                                    <span class="badge bg-<?= $role_class ?>">
                                                        <?= strtoupper($member['role']) ?>
                                                    </span>
                                                </td>
                                                <td class="align-middle small text-muted">
                                                    <?= htmlspecialchars($member['position'] ?: '') ?>
                                                </td>

                                                <td class="align-middle text-nowrap">
                                                    <div class="d-flex gap-2">
                                                        <?php if ($member['role'] === 'superadmin' && !isSuperAdmin()): ?>
                                                            <button class="btn btn-sm btn-outline-secondary" disabled
                                                                title="Superadmins can only be edited by other Superadmins"><i
                                                                    class="fas fa-lock"></i></button>
                                                        <?php else: ?>
                                                            <a href="?edit=<?= $member['id'] ?>"
                                                                class="btn btn-sm btn-outline-info"><i class="fas fa-edit"></i></a>
                                                            <?php if ($member['id'] != $_SESSION['admin_id'] && $member['id'] != 1): ?>
                                                                <a href="?delete=<?= $member['id'] ?>"
                                                                    class="btn btn-sm btn-outline-danger"
                                                                    onclick="return confirm('Careful! This deletes the team entry AND their login access. Proceed?')"><i
                                                                        class="fas fa-trash"></i></a>
                                                            <?php endif; ?>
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

                    <!-- Right Side: Form -->
                    <div class="col-xl-4 col-lg-5">
                        <div class="card p-4 shadow-sm form-card sticky-top" style="top: 20px;">
                            <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-2">
                                <h5 class="mb-0">
                                    <i
                                        class="fas <?= $edit_member ? 'fa-user-edit text-info' : 'fa-user-plus text-primary' ?> me-2"></i>
                                    <?= $edit_member ? 'Edit Member' : 'Add New Member' ?>
                                </h5>
                                <?php if ($edit_member): ?>
                                    <a href="team.php" class="btn btn-sm btn-close" aria-label="Close"></a>
                                <?php endif; ?>
                            </div>
                            <form method="POST" enctype="multipart/form-data">
                                <?php if ($edit_member): ?>
                                    <input type="hidden" name="id" value="<?= $edit_member['id'] ?>">
                                    <input type="hidden" name="existing_image" value="<?= $edit_member['profile_image'] ?>">
                                <?php endif; ?>

                                <div class="mb-3">
                                    <label for="name" class="form-label small fw-bold">Full Name</label>
                                    <input type="text" id="name" name="name" class="form-control" required
                                        value="<?= htmlspecialchars($edit_member['full_name'] ?? '') ?>">
                                </div>

                                <div class="row">
                                    <div class="col-md-12 mb-3">
                                        <label for="email" class="form-label small fw-bold">Gmail Address (Login Handle)</label>
                                        <input type="email" id="email" name="email" class="form-control" required
                                            value="<?= htmlspecialchars($edit_member['email'] ?? '') ?>"
                                            placeholder="example@gmail.com">
                                    </div>
                                </div>

                                <div class="row">
                                    <?php if ($edit_member): ?>
                                        <div class="col-md-6 mb-3">
                                            <label for="username_ro" class="form-label small fw-bold text-muted">Email ID</label>
                                            <input type="text" id="username_ro" class="form-control"
                                                value="<?= htmlspecialchars($edit_member['username']) ?>" readonly
                                                style="background-color: #f8f9fa; cursor: not-allowed;">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <span class="form-label d-block small fw-bold text-muted">Password</span>
                                            <div class="alert alert-secondary py-2 small h-auto m-0 text-center"
                                                style="font-size: 0.7rem; border-style: dashed;">
                                                <i class="fas fa-lock me-1"></i> Via Gmail Link Only
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <div class="col-md-12 mb-3">
                                            <div class="alert alert-info py-2 small">
                                                <i class="fas fa-info-circle me-1"></i> Email ID and Password will be
                                                auto-generated from the Name and Email.
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="position" class="form-label small fw-bold">Position</label>
                                        <input type="text" id="position" name="position" class="form-control"
                                            value="<?= htmlspecialchars($edit_member['position'] ?? '') ?>"
                                            placeholder="CEO / Dev">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="gender" class="form-label small fw-bold">Gender (For Default Avatar)</label>
                                        <select id="gender" name="gender" class="form-select">
                                            <option value="male" <?= ($edit_member['gender'] ?? '') == 'male' ? 'selected' : '' ?>>Male</option>
                                            <option value="female" <?= ($edit_member['gender'] ?? '') == 'female' ? 'selected' : '' ?>>Female</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="role" class="form-label small fw-bold">Role</label>
                                        <?php if (($edit_member['role'] ?? '') === 'superadmin'): ?>
                                            <input type="text" class="form-control" value="Superadmin" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
                                            <input type="hidden" name="role" value="superadmin">
                                        <?php else: ?>
                                            <select id="role" name="role" class="form-select">
                                                <?php foreach ($all_roles as $role_name): ?>
                                                    <?php if ($role_name === 'superadmin') { continue; } ?>
                                                    <option value="<?= $role_name ?>" <?= ($edit_member['role'] ?? '') == $role_name ? 'selected' : '' ?>>
                                                        <?= ucfirst($role_name) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="experience" class="form-label small fw-bold">Experience</label>
                                        <input type="text" id="experience" name="experience" class="form-control"
                                            value="<?= htmlspecialchars($edit_member['experience'] ?? '') ?>"
                                            placeholder="e.g. 5+ years">
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="bio" class="form-label small fw-bold">Bio / About Member</label>
                                    <textarea id="bio" name="bio" class="form-control"
                                        rows="3"><?= htmlspecialchars($edit_member['bio'] ?? '') ?></textarea>
                                </div>

                                <div class="mb-3">
                                    <label for="image" class="form-label small fw-bold">Profile Image</label>
                                    <input type="file" id="image" name="image" class="form-control" accept="image/*">
                                </div>

                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" name="show_on_team" id="showCheck"
                                        <?= ($edit_member['show_on_team'] ?? 0) ? 'checked' : '' ?>>
                                    <label class="form-check-label fw-bold text-primary" for="showCheck">Visible on
                                        Website</label>
                                </div>

                                <h6 class="mb-3 border-top pt-3 text-muted small fw-bold">Social Links</h6>
                                <div class="input-group input-group-sm mb-2">
                                    <span class="input-group-text"><i class="fab fa-facebook-f"></i></span>
                                    <input type="text" name="facebook" class="form-control" placeholder="Facebook URL"
                                        value="<?= htmlspecialchars($edit_member['facebook'] ?? '') ?>">
                                </div>
                                <div class="input-group input-group-sm mb-2">
                                    <span class="input-group-text"><i class="fab fa-instagram"></i></span>
                                    <input type="text" name="instagram" class="form-control" placeholder="Instagram URL"
                                        value="<?= htmlspecialchars($edit_member['instagram'] ?? '') ?>">
                                </div>
                                <div class="input-group input-group-sm mb-2">
                                    <span class="input-group-text"><i class="fab fa-linkedin-in"></i></span>
                                    <input type="text" name="twitter" class="form-control" placeholder="LinkedIn URL"
                                        value="<?= htmlspecialchars($edit_member['twitter'] ?? '') ?>">
                                </div>
                                <div class="input-group input-group-sm mb-4">
                                    <span class="input-group-text"><i class="fab fa-github"></i></span>
                                    <input type="text" name="github" class="form-control" placeholder="GitHub URL"
                                        value="<?= htmlspecialchars($edit_member['github'] ?? '') ?>">
                                </div>

                                <h6 class="mb-3 border-top pt-3 text-muted small fw-bold">Expertise & Skills</h6>
                                <div id="skills-container"
                                    style="max-height: 200px; overflow-y: auto; overflow-x: hidden;" class="mb-2">
                                    <?php
                                    $saved_skills = json_decode($edit_member['skills'] ?? '[]', true) ?: [];
                                    foreach ($saved_skills as $sk): ?>
                                        <div class="skill-row">
                                            <input type="text" name="skill_name[]" class="form-control form-control-sm mb-1"
                                                placeholder="Skill Name" value="<?= htmlspecialchars($sk['name']) ?>">
                                            <div class="d-flex align-items-center">
                                                <input type="range" name="skill_rating[]" class="form-range me-2" min="0"
                                                    max="100" value="<?= $sk['rating'] ?>"
                                                    oninput="this.nextElementSibling.innerText = this.value + '%'">
                                                <span class="small badge bg-secondary"
                                                    style="width: 45px;"><?= $sk['rating'] ?>%</span>
                                                <button type="button" class="btn btn-sm text-danger ms-2"
                                                    onclick="this.parentElement.parentElement.remove()"><i
                                                        class="fas fa-trash-alt"></i></button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-primary mb-4 w-100"
                                    onclick="addSkillRow()"><i class="fas fa-plus"></i> Add Skill</button>

                                <button type="submit" class="btn btn-dark w-100 py-2">
                                    <i class="fas fa-save me-2"></i>
                                    <?= $edit_member ? 'Update Member' : 'Save Member' ?>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function addSkillRow(name = '', rating = 80) {
            const container = document.getElementById('skills-container');
            const div = document.createElement('div');
            div.className = 'skill-row';
            div.innerHTML = `
                <input type="text" name="skill_name[]" class="form-control form-control-sm mb-1" placeholder="Skill Name" value="${name}">
                <div class="d-flex align-items-center">
                    <input type="range" name="skill_rating[]" class="form-range me-2" min="0" max="100" value="${rating}" oninput="this.nextElementSibling.innerText = this.value + '%'">
                    <span class="small badge bg-secondary" style="width: 45px;">${rating}%</span>
                    <button type="button" class="btn btn-sm text-danger ms-2" onclick="this.parentElement.parentElement.remove()"><i class="fas fa-trash-alt"></i></button>
                </div>
            `;
            container.appendChild(div);
            container.scrollTop = container.scrollHeight;
        }

        // Global image error handler for avatars
        document.addEventListener('error', function (e) {
            if (e.target.tagName === 'IMG' && e.target.hasAttribute('data-fallback')) {
                const fallback = e.target.getAttribute('data-fallback');
                if (fallback && e.target.src !== fallback) {
                    e.target.src = fallback;
                }
            }
        }, true);
    </script>
</body>

</html>
