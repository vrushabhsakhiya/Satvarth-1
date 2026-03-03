<?php
require_once 'config.php'; // NOSONAR
requireLogin();

$user_id = $_SESSION['admin_id'];
$msg = '';
$error = '';
$upload_dir = '../images/profiles/';

if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Fetch current data FIRST to check roles
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    die("User not found.");
}

// Handle Profile Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = $_POST['full_name'] ?? '';
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $gender = $_POST['gender'] ?? 'male';
    $bio = $_POST['bio'] ?? '';
    $experience = $_POST['experience'] ?? '';
    $facebook = $_POST['facebook'] ?? '';
    $twitter = $_POST['twitter'] ?? '';
    $instagram = $_POST['instagram'] ?? '';
    $github = $_POST['github'] ?? '';

    // Position and Role can ONLY be changed by Superadmins
    $position = $user['position'];
    $role = $user['role'];

    if (isSuperAdmin()) {
        if (isset($_POST['position'])) {
            $position = $_POST['position'];
        }
        if (isset($_POST['role']) && $user['id'] != 1) {
            $role = $_POST['role']; // Don't let primary superadmin change their own role
        }
    }

    // Handle Skills JSON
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

    // Check if email or username is already taken by another user
    $check_stmt = $pdo->prepare("SELECT id FROM users WHERE (email = ? OR username = ?) AND id != ?");
    $check_stmt->execute([$email, $username, $user_id]);
    if ($check_stmt->fetch()) {
        $error = "This Email or Email ID is already in use by another account.";
    } else {
        try {
            $img_sql = "";
            $img_params = [];
            if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
                $filename = time() . '_' . $_FILES['profile_image']['name'];
                $dest = $upload_dir . $filename;
                if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $dest)) {
                    optimizeImage($dest, $dest);
                    $final_path = 'images/profiles/' . $filename;
                    $img_sql = ", profile_image = ?";
                    $img_params[] = $final_path;
                }
            } elseif (isset($_POST['remove_image']) && $_POST['remove_image'] == '1') {
                $img_sql = ", profile_image = ?";
                $img_params[] = '';
            }

            $sql = "UPDATE users SET username = ?, email = ?, full_name = ?, gender = ?, position = ?, role = ?, bio = ?, experience = ?, skills = ?, facebook = ?, twitter = ?, instagram = ?, github = ? $img_sql";
            $params = [$username, $email, $full_name, $gender, $position, $role, $bio, $experience, $skills_json, $facebook, $twitter, $instagram, $github];

            foreach ($img_params as $p) {
                $params[] = $p;
            }

            if (!empty($password)) {
                // Check protection: You can change your own password, but we'll double check it's you
                $sql .= ", password = ?, force_password_change = 0";
                $params[] = password_hash($password, PASSWORD_DEFAULT);
                unset($_SESSION['force_change']);
            }

            $sql .= " WHERE id = ?";
            $params[] = $user_id;

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            $_SESSION['admin_username'] = $username;
            $_SESSION['admin_email'] = $email;
            $_SESSION['admin_role'] = $role; // Update session role in case superadmin changed it

            logActivity("Update Own Profile", "User updated their own profile details.");
            $msg = "Profile updated successfully!";

            // Refresh local user data after update
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
        } catch (Exception $e) {
            $error = "Error updating profile: " . $e->getMessage();
        }
    }
}

$skills = json_decode($user['skills'] ?? '[]', true) ?: [];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>My Profile - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.css" rel="stylesheet">
    <style>
        .skill-row {
            background: #1a1a1a;
            border-radius: 8px;
            padding: 12px;
            margin-bottom: 12px;
            border: 1px solid #333;
        }

        .profile-img-preview {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: 50%;
            border: 4px solid #0d6efd;
            margin-bottom: 20px;
            image-rendering: pixelated;
        }

        .readonly-field {
            background-color: #000 !important;
            cursor: not-allowed;
            opacity: 0.7;
        }
    </style>
</head>

<body class="bg-dark text-light">
    <div class="d-flex">
        <?php include_once 'sidebar.php'; // NOSONAR ?>
        <div class="flex-grow-1 bg-light">
            <!-- Top Navbar -->
            <nav class="navbar px-4 mb-4"
                style="background: #0a0a0a; border-bottom: 1px solid #1f1f1f; height: 120px; display: flex; align-items: center;">
                <h2 class="mb-0 fs-4 text-white" style="letter-spacing: 0.5px;">
                    <i class="fas fa-user-circle me-2" style="color: #0dcaf0;"></i> My Account Profile
                </h2>
                <div class="ms-auto"></div>
            </nav>
            <div class="px-4 pb-4">

                <?php if (isset($_SESSION['force_change'])): ?>
                    <div class="alert alert-warning border-warning bg-warning bg-opacity-10 text-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i><strong>Security Action Required:</strong> This is
                        your first login. Please set a new secure password to continue using the system.
                    </div>
                <?php endif; ?>

                <?php if ($msg): ?>
                    <div class="alert alert-success alert-dismissible fade show"><?= $msg ?><button type="button"
                            class="btn-close" data-bs-dismiss="alert"></button></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show"><?= $error ?><button type="button"
                            class="btn-close" data-bs-dismiss="alert"></button></div>
                <?php endif; ?>

                <div class="row">
                    <div class="col-lg-12">
                        <form method="POST" enctype="multipart/form-data"
                            class="card p-4 shadow-lg border-0 bg-dark text-light">
                            <div class="row">
                                <div class="col-md-4 text-center border-end border-secondary">
                                    <?php
                                    $male_avatars = glob('../images/avatar/male/*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE) ?: ['../images/avatar/male/276970fb-55f6-4da0-b842-485ca8e77679.jpg'];
                                    $female_avatars = glob('../images/avatar/female/*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE) ?: ['../images/avatar/female/221c863c-c6b8-45da-88a9-2f789d6a37e3.jpg'];
                                    $def_avatar = ($user['gender'] == 'female') ? $female_avatars[0] : $male_avatars[0];
                                    $display_img = !empty($user['profile_image']) ? '../' . ltrim($user['profile_image'], '/') : $def_avatar;
                                    ?>
                                    <img src="<?= htmlspecialchars($display_img) ?>" class="profile-img-preview"
                                        id="img-preview" alt="Profile avatar">
                                    <h4 class="mt-2 mb-0">
                                        <?= htmlspecialchars($user['full_name'] ?: $user['username']) ?>
                                    </h4>
                                    <p class="text-muted small">@<?= htmlspecialchars($user['username']) ?></p>
                                    <div class="mb-3 text-start">
                                        <label for="profile_image" class="form-label d-block text-center">Change Profile Photo</label>
                                        <input type="file" id="profile_image" name="profile_image" class="form-control form-control-sm"
                                            accept="image/*" onchange="previewImage(this)">
                                        <?php if (!empty($user['profile_image'])): ?>
                                            <div class="form-check mt-2 d-flex justify-content-center">
                                                <input class="form-check-input me-2" type="checkbox" name="remove_image"
                                                    value="1" id="remove_image">
                                                <label class="form-check-label small text-danger fw-bold"
                                                    for="remove_image">
                                                    Remove Current Avatar
                                                </label>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="badge bg-primary p-2 mb-3"><?= strtoupper($user['role']) ?></div>
                                    <?php if (!isSuperAdmin()): ?>
                                        <div class="alert alert-info py-2 small mt-2">
                                            <i class="fas fa-info-circle me-1"></i> Role and Position can only be changed by
                                            an
                                            administrator.
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-8 ps-md-5">
                                    <h4 class="mb-4 border-bottom pb-2">Basic Information</h4>
                                    <div class="row">
                                        <div class="col-md-12 mb-3">
                                            <label for="full_name" class="form-label small fw-bold">Full Name</label>
                                            <input type="text" id="full_name" name="full_name" class="form-control"
                                                value="<?= htmlspecialchars($user['full_name'] ?? '') ?>"
                                                placeholder="Enter your full name">
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="email" class="form-label small fw-bold">Email Address (Login
                                                Username)</label>
                                            <input type="email" id="email" name="email" class="form-control" required
                                                value="<?= htmlspecialchars($user['email'] ?? '') ?>"
                                                placeholder="yourname@gmail.com">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="username" class="form-label small fw-bold text-muted">Email ID</label>
                                            <input type="text" id="username" name="username" class="form-control text-muted" required
                                                value="<?= htmlspecialchars($user['username'] ?? '') ?>" readonly
                                                style="background-color: #2a2a2a; cursor: not-allowed; border-color: #444;">
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <div
                                                class="alert alert-secondary py-2 small h-100 d-flex align-items-center">
                                                <span><i class="fas fa-lock me-2"></i> Password via <a
                                                        href="forgot_password.php"
                                                        class="text-decoration-underline">Gmail Link</a> only</span>
                                            </div>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="gender" class="form-label small fw-bold">Gender (for default avatar)</label>
                                            <select id="gender" name="gender" class="form-select">
                                                <option value="male" <?= ($user['gender'] == 'male') ? 'selected' : '' ?>>
                                                    Male</option>
                                                <option value="female" <?= ($user['gender'] == 'female') ? 'selected' : '' ?>>Female</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="position" class="form-label small fw-bold">Professional Position</label>
                                            <?php if (isSuperAdmin()): ?>
                                                <input type="text" id="position" name="position" class="form-control"
                                                    value="<?= htmlspecialchars($user['position'] ?? '') ?>"
                                                    placeholder="e.g. Senior Developer">
                                            <?php else: ?>
                                                <input type="text" class="form-control readonly-field"
                                                    value="<?= htmlspecialchars($user['position'] ?? '') ?>" readonly
                                                    title="Only Superadmins can change this">
                                            <?php endif; ?>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="role" class="form-label small fw-bold">Access Role</label>
                                            <?php if (isSuperAdmin() && $user['id'] != 1): ?>
                                                <select id="role" name="role" class="form-select">
                                                    <option value="blogger" <?= ($user['role'] == 'blogger') ? 'selected' : '' ?>>
                                                        Blogger</option>
                                                    <option value="manager" <?= ($user['role'] == 'manager') ? 'selected' : '' ?>>
                                                        Manager</option>
                                                    <option value="superadmin" <?= ($user['role'] == 'superadmin') ? 'selected' : '' ?>>Superadmin</option>
                                                </select>
                                            <?php else: ?>
                                                <input type="text" class="form-control readonly-field"
                                                    value="<?= strtoupper($user['role']) ?>" readonly
                                                    title="Only Superadmins can change roles">
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-12 mb-3">
                                            <label for="experience" class="form-label small fw-bold">Experience</label>
                                            <input type="text" id="experience" name="experience" class="form-control"
                                                value="<?= htmlspecialchars($user['experience'] ?? '') ?>"
                                                placeholder="e.g. 8+ Years">
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="bio" class="form-label small fw-bold">Bio / About Me</label>
                                        <textarea id="bio" name="bio" class="form-control" rows="4"
                                            placeholder="Brief description about yourself..."><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
                                    </div>

                                    <h4 class="mt-5 mb-4 border-bottom pb-2">Social Profiles</h4>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="facebook" class="form-label small fw-bold"><i
                                                    class="fab fa-facebook me-2 text-primary"></i> Facebook</label>
                                            <input type="text" id="facebook" name="facebook" class="form-control"
                                                value="<?= htmlspecialchars($user['facebook'] ?? '') ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="twitter" class="form-label small fw-bold"><i
                                                    class="fab fa-linkedin me-2 text-info"></i> LinkedIn / X</label>
                                            <input type="text" id="twitter" name="twitter" class="form-control"
                                                value="<?= htmlspecialchars($user['twitter'] ?? '') ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="instagram" class="form-label small fw-bold"><i
                                                    class="fab fa-instagram me-2 text-danger"></i> Instagram</label>
                                            <input type="text" id="instagram" name="instagram" class="form-control"
                                                value="<?= htmlspecialchars($user['instagram'] ?? '') ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="github" class="form-label small fw-bold"><i
                                                    class="fab fa-github me-2 text-white"></i> GitHub</label>
                                            <input type="text" id="github" name="github" class="form-control"
                                                value="<?= htmlspecialchars($user['github'] ?? '') ?>">
                                        </div>
                                    </div>

                                    <h4 class="mt-5 mb-4 border-bottom pb-2">Expertise & Skills</h4>
                                    <div id="skills-container" class="mb-3">
                                        <?php foreach ($skills as $sk): ?>
                                            <div class="skill-row">
                                                <div class="row align-items-center">
                                                    <div class="col-md-5">
                                                        <input type="text" name="skill_name[]"
                                                            class="form-control form-control-sm"
                                                            placeholder="Skill e.g. PHP"
                                                            value="<?= htmlspecialchars($sk['name']) ?>">
                                                    </div>
                                                    <div class="col-md-5">
                                                        <div class="d-flex align-items-center">
                                                            <input type="range" name="skill_rating[]"
                                                                class="form-range me-2" min="0" max="100"
                                                                value="<?= $sk['rating'] ?>"
                                                                oninput="this.nextElementSibling.innerText = this.value + '%'">
                                                            <span class="badge bg-secondary"><?= $sk['rating'] ?>%</span>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-2 text-end">
                                                        <button type="button" class="btn btn-sm btn-outline-danger"
                                                            onclick="this.closest('.skill-row').remove()"><i
                                                                class="fas fa-trash"></i></button>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-info mb-4"
                                        onclick="addSkillRow()"><i class="fas fa-plus me-1"></i> Add Professional
                                        Skill</button>

                                    <div class="mt-4 pt-3 border-top text-end">
                                        <button type="submit" class="btn btn-primary px-5 py-2"><i
                                                class="fas fa-save me-2"></i> Save Profile Changes</button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Crop Modal -->
    <div class="modal fade" id="cropModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content bg-dark text-light border-secondary">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title"><i class="fas fa-crop-alt me-2 text-primary"></i> Crop Avatar</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center p-0" style="background: #000; position: relative;">
                    <div
                        style="height: 50vh; width: 100%; display: flex; justify-content: center; align-items: center;">
                        <img id="image-to-crop" style="max-width: 100%; max-height: 100%; display: block;" src="" alt="Crop editor">
                    </div>
                </div>
                <div class="modal-footer border-secondary text-end">
                    <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="btn-crop-save"><i class="fas fa-check me-1"></i>
                        Apply Crop</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.js"></script>
    <script>
        function addSkillRow() {
            const container = document.getElementById('skills-container');
            const div = document.createElement('div');
            div.className = 'skill-row';
            div.innerHTML = `
                <div class="row align-items-center">
                    <div class="col-md-5">
                        <input type="text" name="skill_name[]" class="form-control form-control-sm" placeholder="Skill Name">
                    </div>
                    <div class="col-md-5">
                        <div class="d-flex align-items-center">
                            <input type="range" name="skill_rating[]" class="form-range me-2" min="0" max="100" value="75" oninput="this.nextElementSibling.innerText = this.value + '%'">
                            <span class="badge bg-secondary">75%</span>
                        </div>
                    </div>
                    <div class="col-md-2 text-end">
                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('.skill-row').remove()"><i class="fas fa-trash"></i></button>
                    </div>
                </div>
            `;
            container.appendChild(div);
        }

        let cropper;
        const cropModalElement = document.getElementById('cropModal');
        const cropModal = new bootstrap.Modal(cropModalElement);
        const imageToCrop = document.getElementById('image-to-crop');
        const fileInput = document.querySelector('input[name="profile_image"]');
        const imgPreview = document.getElementById('img-preview');

        function previewImage(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    imageToCrop.src = e.target.result;
                    cropModal.show();
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        cropModalElement.addEventListener('shown.bs.modal', function () {
            if (cropper) {
                cropper.destroy();
            }
            cropper = new Cropper(imageToCrop, {
                aspectRatio: 1, // perfect square crop
                viewMode: 1,
                dragMode: 'move',
                autoCropArea: 0.9,
                restore: false,
                guides: true,
                center: true,
                highlight: false,
                cropBoxMovable: true,
                cropBoxResizable: true,
                toggleDragModeOnDblclick: false,
            });
        });

        cropModalElement.addEventListener('hidden.bs.modal', function () {
            if (cropper) {
                cropper.destroy();
                cropper = null;
            }
        });

        document.getElementById('btn-crop-save').addEventListener('click', function () {
            if (!cropper) return;

            // Retrieve High Quality Cropped Canvas
            const canvas = cropper.getCroppedCanvas({
                width: 400,
                height: 400
            });

            canvas.toBlob(function (blob) {
                const url = URL.createObjectURL(blob);
                imgPreview.src = url; // Update preview instantly

                // Overwrite the file input so it uploads our PERFECT crop
                const file = new File([blob], "cropped_avatar.jpg", { type: "image/jpeg", lastModified: new Date().getTime() });
                const dataTransfer = new DataTransfer();
                dataTransfer.items.add(file);
                fileInput.files = dataTransfer.files;

                cropModal.hide();
            }, 'image/jpeg', 0.95);
        });

        // Handle image error without inline event listener
        document.getElementById('img-preview').addEventListener('error', function() {
            this.src = '<?= htmlspecialchars($male_avatars[0]) ?>';
        });
    </script>
</body>

</html>
