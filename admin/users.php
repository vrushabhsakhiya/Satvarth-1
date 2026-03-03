<?php
require_once 'config.php'; // NOSONAR
requireLogin();

if (!hasPermission('manage_users')) {
    header("Location: unauthorized.php");
    exit;
}

$msg = '';
$error = '';
$upload_dir = '../images/profiles/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Fetch dynamic roles
$all_roles = $pdo->query("SELECT role_name FROM roles ORDER BY role_name ASC")->fetchAll(PDO::FETCH_COLUMN);

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['csrf_token'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("Security error: Invalid CSRF token.");
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $email = trim($_POST['email'] ?? '');

        // Auto-correct common typo 'gamil.com'
        if (strpos(strtolower($email), '@gamil.com') !== false) {
            $email = str_ireplace('@gamil.com', '@gmail.com', $email);
        }
        $role = $_POST['role'] ?? 'blogger';
        $full_name = trim($_POST['full_name'] ?? '');
        $position = trim($_POST['position'] ?? '');

        if (!empty($email) && !empty($full_name)) {
            // ... username and password generation ...
            $base_username = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '_', $full_name), '_'));
            $username = $base_username;

            // Ensure uniqueness
            $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
            $check_stmt->execute([$username]);
            if ($check_stmt->fetchColumn() > 0) {
                $username = $base_username . '_' . rand(1000, 9999);
            }

            // Extract 'name' from email for default password
            $name_part = explode('@', $email)[0];
            $default_password = $name_part . '@123';
            $hashed_password = password_hash($default_password, PASSWORD_DEFAULT);

            try {
                $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role, full_name, position, force_password_change) VALUES (?, ?, ?, ?, ?, ?, 1)");
                $stmt->execute([$username, $email, $hashed_password, $role, $full_name, $position]);

                // Send Welcome Email
                sendWelcomeEmail($email, $full_name, $role, $default_password, $username, $position);

                logActivity("Create User", "Created new member: $full_name ($email) with ID: $username");
                $msg = "User created successfully. <br><strong>Registered Email:</strong> $email <br><strong>Email:</strong> $username <br><strong>Default Password:</strong> <code class='text-danger'>$default_password</code>" . ($position ? "<br><strong>Position:</strong> $position" : "") . "<br><br><a href='login.php' class='btn btn-xs btn-primary text-white'>Go to Login</a>";
            } catch (Exception $e) {
                $error = "Error: " . $e->getMessage();
            }
        } else {
            $error = "Email and Full Name are required.";
        }
    } elseif ($action === 'update_profile') {
        $user_id = $_POST['user_id'] ?? $_SESSION['admin_id'];

        if ($user_id != $_SESSION['admin_id'] && !isSuperAdmin()) {
            die("Unauthorized");
        }

        $new_username = trim($_POST['username'] ?? '');
        $new_password = $_POST['password'] ?? '';
        $full_name = trim($_POST['full_name'] ?? '');
        $birthday = $_POST['birthday'] ?? null;
        $experience = $_POST['experience'] ?? '';
        $bio = $_POST['bio'] ?? '';
        $position = $_POST['position'] ?? '';
        $facebook = $_POST['facebook'] ?? '';
        $twitter = $_POST['twitter'] ?? '';
        $google = $_POST['google'] ?? '';
        $instagram = $_POST['instagram'] ?? '';
        $show_on_team = isset($_POST['show_on_team']) ? 1 : 0;
        $role = $_POST['role'] ?? null;

        $skills_arr = [];
        if (isset($_POST['skill_name']) && is_array($_POST['skill_name'])) {
            for ($i = 0; $i < count($_POST['skill_name']); $i++) {
                if (!empty($_POST['skill_name'][$i])) {
                    $skills_arr[] = [
                        'name' => $_POST['skill_name'][$i],
                        'rating' => (int) ($_POST['skill_rating'][$i] ?? 0)
                    ];
                }
            }
        }
        $skills_json = json_encode($skills_arr);

        try {
            $img_sql = "";
            $img_params = [];
            if (!empty($_FILES['profile_image']['name'])) {
                $filename = time() . '_' . $_FILES['profile_image']['name'];
                $dest = $upload_dir . $filename;
                if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $dest)) {
                    optimizeImage($dest, $dest);
                    $final_path = 'images/profiles/' . $filename;
                    $img_sql = ", profile_image = ?";
                    $img_params[] = $final_path;
                }
            }

            // Note: Username and Password removed from admin update.
            // Username is immutable unique ID. Password via Gmail only.
            $sql = "UPDATE users SET full_name = ?, birthday = ?, experience = ?, skills = ?, bio = ?, show_on_team = ?, position = ?, facebook = ?, twitter = ?, google = ?, instagram = ? $img_sql";
            $params = [$full_name, $birthday, $experience, $skills_json, $bio, $show_on_team, $position, $facebook, $twitter, $google, $instagram];

            foreach ($img_params as $p) {
                $params[] = $p;
            }

            if ($role && isSuperAdmin() && $user_id != 1) {
                $sql .= ", role = ?";
                $params[] = $role;
            }

            $sql .= " WHERE id = ?";
            $params[] = $user_id;

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            if ($user_id == $_SESSION['admin_id']) {
                $_SESSION['admin_role'] = $role ?? $_SESSION['admin_role'];
            }

            logActivity("Update Profile", "Updated profile for user ID: $user_id (Password/Username skipped by policy)");
            $msg = "Profile updated successfully. Note: Password/Username remain unchanged.";
        } catch (Exception $e) {
            $error = "Error updating profile: " . $e->getMessage();
        }
    } elseif ($action === 'delete') {
        $id = $_POST['id'] ?? 0;
        if ($id != $_SESSION['admin_id'] && $id != 1) {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role != 'superadmin'");
            $stmt->execute([$id]);
            logActivity("Delete User", "Removed user ID: $id");
            $msg = "User removed successfully.";
        } else {
            $error = "You cannot delete this user.";
        }
    }
}

$stmt = $pdo->query("SELECT users.*, (SELECT COUNT(*) FROM blogs WHERE author = users.username) as blog_count FROM users ORDER BY role ASC, username ASC");
$all_users = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['admin_id']]);
$me = $stmt->fetch();

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>User & Team Management - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .profile-pic {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 50%;
            border: 2px solid #ddd;
            image-rendering: pixelated;
        }

        .card {
            border: none;
            border-radius: 12px;
        }

        .badge {
            font-weight: 500;
            padding: 6px 12px;
        }

        .skill-row {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 10px;
            margin-bottom: 10px;
            border: 1px solid #dee2e6;
        }

        .form-label-small {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
            color: #6c757d;
        }
    </style>
</head>

<body class="bg-light">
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
                <div class="ms-auto d-flex gap-2 mb-2">
                    <a href="team.php" class="btn btn-sm btn-primary"><i class="fas fa-user-plus me-2"></i> Create Team Member / Login</a>
                </div>
            </nav>
            
            <div class="bg-black border-bottom border-dark px-4 pt-2 mb-4 d-flex" style="background: #0a0a0a !important;">
                <?php if(hasPermission('manage_users')): ?>
                <a href="team.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top me-1">Manage Team</a>
                <a href="users.php" class="text-decoration-none px-4 py-2 bg-dark text-white border border-bottom-0 border-dark rounded-top me-1 fw-bold" style="opacity: 1;">User Management</a>
                <?php endif; ?>
                <?php if(hasPermission('manage_roles')): ?>
                <a href="roles.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top me-1">Roles & Permissions</a>
                <?php endif; ?>
                <?php if(isSuperAdmin()): ?>
                <a href="logs.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top">Activity Logs</a>
                <?php endif; ?>
            </div>
            <div class="px-4 pb-4">

                <?php if ($msg): ?>
                    <div class="alert alert-success"><?= $msg ?></div> <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div> <?php endif; ?>

                <div class="row">
                    <div class="col-lg-8">
                        <div class="card shadow-sm p-3">
                            <table class="table table-hover align-middle">
                                <thead class="table-dark">
                                    <tr>
                                        <th>User / Email</th>
                                        <th>Role</th>
                                        <th>Position</th>
                                        <th>Team</th>
                                        <th>Blogs</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($all_users as $u): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <?php
                                                    $m_av = glob('../images/avatar/male/*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE) ?: ['../images/avatar/male/276970fb-55f6-4da0-b842-485ca8e77679.jpg'];
                                                    $f_av = glob('../images/avatar/female/*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE) ?: ['../images/avatar/female/221c863c-c6b8-45da-88a9-2f789d6a37e3.jpg'];
                                                    $u_def = (($u['gender'] ?? 'male') == 'female') ? $f_av[0] : $m_av[0];
                                                    $raw_u_img = !empty($u['profile_image']) ? '../' . ltrim($u['profile_image'], '/') : '';
                                                    $u_img = (!empty($raw_u_img) && file_exists($raw_u_img) && !is_dir($raw_u_img)) ? $raw_u_img : $u_def;
                                                    ?>
                                                    <img src="<?= htmlspecialchars($u_img) ?>" class="profile-pic me-3" alt="User Profile">
                                                    <div>
                                                        <div class="fw-bold">
                                                            <?= htmlspecialchars($u['full_name'] ?: $u['username']) ?>
                                                        </div>
                                                        <small
                                                            class="text-muted d-block"><?= htmlspecialchars($u['email'] ?? 'No Email') ?></small>
                                                        <small
                                                            class="text-muted">@<?= htmlspecialchars($u['username']) ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <?php
                                                $badge_class = 'success';
                                                if ($u['role'] === 'superadmin') {
                                                    $badge_class = 'danger';
                                                }
                                                if ($u['role'] === 'blogger') {
                                                    $badge_class = 'warning text-dark';
                                                }
                                                ?>
                                                <span
                                                    class="badge bg-<?= $badge_class ?>"><?= strtoupper($u['role']) ?></span>
                                            </td>
                                            <td><?= htmlspecialchars($u['position'] ?? 'N/A') ?></td>
                                            <td>
                                                <?php if ($u['show_on_team']): ?>
                                                    <span class="badge bg-info">YES</span>
                                                <?php else: ?>
                                                    <span class="text-muted small">NO</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="fw-bold fs-5 text-success">
                                                <?= $u['blog_count'] ?>
                                            </td>
                                            <td>
                                                <a href="team.php?edit=<?= $u['id'] ?>"
                                                    class="btn btn-sm btn-outline-primary me-1">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <?php if ($u['id'] != $_SESSION['admin_id'] && $u['id'] != 1): ?>
                                                    <form method="POST" style="display:inline;"
                                                        onsubmit="return confirm('Remove this user?');">
                                                        <input type="hidden" name="csrf_token"
                                                            value="<?= $_SESSION['csrf_token'] ?>">
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                                            <i class="fas fa-trash-alt"></i>
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="card shadow-sm p-4">
                            <h5 class="mb-4">My Account Profile</h5>
                            <form method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                <input type="hidden" name="action" value="update_profile">
                                <input type="hidden" name="user_id" value="<?= $me['id'] ?>">

                                <?php
                                $m_av_me = glob('../images/avatar/male/*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE) ?: ['../images/avatar/male/276970fb-55f6-4da0-b842-485ca8e77679.jpg'];
                                $f_av_me = glob('../images/avatar/female/*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE) ?: ['../images/avatar/female/221c863c-c6b8-45da-88a9-2f789d6a37e3.jpg'];
                                $me_def = (($me['gender'] ?? 'male') == 'female') ? $f_av_me[0] : $m_av_me[0];
                                $raw_me_img = !empty($me['profile_image']) ? '../' . ltrim($me['profile_image'], '/') : '';
                                $me_img = (!empty($raw_me_img) && file_exists($raw_me_img) && !is_dir($raw_me_img)) ? $raw_me_img : $me_def;
                                ?>
                                <div class="text-center mb-4">
                                    <img src="<?= htmlspecialchars($me_img) ?>"
                                        class="img-thumbnail rounded-circle mb-2"
                                        style="width: 120px; height: 120px; object-fit: cover; image-rendering: pixelated;"
                                        alt="My Profile">
                                    <h4 class="mt-2 mb-0"><?= htmlspecialchars($me['full_name'] ?: $me['username']) ?>
                                    </h4>
                                    <p class="text-muted small">@<?= htmlspecialchars($me['username']) ?></p>
                                    <input type="file" name="profile_image" class="form-control form-control-sm mt-2">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label-small" for="full_name">Full Name</label>
                                    <input type="text" name="full_name" id="full_name" class="form-control"
                                        value="<?= htmlspecialchars($me['full_name'] ?? '') ?>"
                                        placeholder="Your Display Name">
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label-small" for="username">Email</label>
                                        <input type="text" id="username" class="form-control text-muted bg-light"
                                            value="<?= htmlspecialchars($me['username']) ?>" readonly
                                            style="cursor: not-allowed;">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <span class="form-label-small d-block mb-1">Security</span>
                                        <div class="alert alert-secondary py-2 small m-0 text-center"
                                            style="font-size: 0.7rem; border-style: dashed;">
                                            <i class="fas fa-lock me-1"></i> Pass via Gmail Only
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-4 form-check form-switch pt-2">
                                    <input class="form-check-input" type="checkbox" id="show_on_team"
                                        name="show_on_team" value="1" <?= $me['show_on_team'] ? 'checked' : '' ?>>
                                    <label class="form-check-label fw-bold ps-2 text-primary" for="show_on_team">Display
                                        my
                                        profile on 'Team' page</label>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label-small" for="position">Working Position</label>
                                    <input type="text" name="position" id="position" class="form-control"
                                        value="<?= htmlspecialchars($me['position'] ?? '') ?>"
                                        placeholder="e.g. Senior Developer">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label-small" for="birthday">Birthday</label>
                                    <input type="date" name="birthday" id="birthday" class="form-control"
                                        value="<?= $me['birthday'] ?>">
                                </div>

                                <hr class="my-4">
                                <h6>Social Links</h6>
                                <div class="mb-2">
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-light"><i
                                                class="fab fa-facebook-f text-primary"></i></span>
                                        <input type="text" name="facebook" class="form-control"
                                            value="<?= htmlspecialchars($me['facebook'] ?? '') ?>"
                                            placeholder="Facebook URL">
                                    </div>
                                </div>
                                <div class="mb-2">
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-light"><i
                                                class="fab fa-instagram text-danger"></i></span>
                                        <input type="text" name="instagram" class="form-control"
                                            value="<?= htmlspecialchars($me['instagram'] ?? '') ?>"
                                            placeholder="Instagram URL">
                                    </div>
                                </div>
                                <div class="mb-4">
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-light"><i
                                                class="fab fa-linkedin-in text-info"></i></span>
                                        <input type="text" name="twitter" class="form-control"
                                            value="<?= htmlspecialchars($me['twitter'] ?? '') ?>"
                                            placeholder="LinkedIn/X URL">
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-dark w-100">Update My Profile</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
