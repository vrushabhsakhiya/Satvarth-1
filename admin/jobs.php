<?php
require_once 'config.php'; // NOSONAR
requireManager();

$msg = '';
$upload_dir = '../images/jobs/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM jobs WHERE id = ?");
    $stmt->execute([$id]);
    logActivity("Delete Job", "Deleted job ID: $id");
    $msg = "Job position removed successfully.";
}

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $type = trim($_POST['type'] ?? 'Full Time');
    $location = trim($_POST['location'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $experience = trim($_POST['experience'] ?? '');
    $salary = trim($_POST['salary'] ?? '');
    $deadline = trim($_POST['deadline'] ?? '');
    $status = isset($_POST['status']) ? 1 : 0;
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    $image = $_POST['existing_image'] ?? 'images/jobs/default.jpg';
    
    if (!empty($_FILES['image']['name'])) {
        $filename = time() . '_' . $_FILES['image']['name'];
        $dest = $upload_dir . $filename;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
            optimizeImage($dest, $dest);
            $image = 'images/jobs/' . $filename;
        }
    }

    if ($id > 0) {
        $stmt = $pdo->prepare("UPDATE jobs SET title=?, type=?, location=?, description=?, experience=?, salary=?, deadline=?, image=?, status=? WHERE id=?");
        $stmt->execute([$title, $type, $location, $description, $experience, $salary, $deadline, $image, $status, $id]);
        logActivity("Update Job", "Updated job: $title");
        $msg = "Job position updated.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO jobs (title, type, location, description, experience, salary, deadline, image, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$title, $type, $location, $description, $experience, $salary, $deadline, $image, $status]);
        logActivity("Create Job", "Created job: $title");
        $msg = "New job position posted.";
    }
}

// Fetch all jobs
$stmt = $pdo->query("SELECT * FROM jobs ORDER BY id DESC");
$jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Careers - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #050505; color: #fff; }
        .job-card { background: #0f0f0f; border: 1px solid #1f1f1f; transition: transform 0.2s; }
        .job-card:hover { transform: translateY(-3px); border-color: #0dcaf0; }
        .status-badge { font-size: 0.75rem; padding: 4px 10px; border-radius: 20px; }
        .admin-page-header { background: #0a0a0a; padding: 30px; border-bottom: 1px solid #1f1f1f; }
    </style>
</head>
<body>
    <div class="d-flex">
        <?php include_once 'sidebar.php'; // NOSONAR ?>

        <div class="flex-grow-1">
            <div class="admin-page-header d-flex justify-content-between align-items-center">
                <div>
                   <h2 class="mb-0 fs-4"><i class="fas fa-briefcase me-2 text-primary"></i> Career Management</h2>
                   <p class="text-muted small mb-0">Post and manage job openings for your website</p>
                </div>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#jobModal" onclick="resetJobForm()">
                    <i class="fas fa-plus me-2"></i> Post New Job
                </button>
            </div>

            <div class="p-4">
                <?php if ($msg): ?>
                    <div class="alert alert-success bg-dark text-white border-success mb-4"><?= htmlspecialchars($msg) ?></div>
                <?php endif; ?>

                <div class="row">
                    <?php foreach ($jobs as $job): ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card job-card h-100 p-3 shadow-lg text-white">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <span class="status-badge <?= $job['status'] ? 'bg-success' : 'bg-danger' ?>">
                                        <?= $job['status'] ? 'Active' : 'Draft' ?>
                                    </span>
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-link text-muted" type="button" data-bs-toggle="dropdown">
                                            <i class="fas fa-ellipsis-v"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end">
                                            <li><button type="button" class="dropdown-item" onclick='editJob(<?= json_encode($job) ?>)'>Edit</button></li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li><a class="dropdown-item text-danger" href="?delete=<?= $job['id'] ?>" onclick="return confirm('Delete this job?')">Delete</a></li>
                                        </ul>
                                    </div>
                                </div>
                                <h5 class="mb-1"><?= htmlspecialchars($job['title']) ?></h5>
                                <p class="text-primary small mb-2"><i class="fas fa-map-marker-alt me-1"></i> <?= htmlspecialchars($job['location']) ?></p>
                                <div class="small text-muted mb-3">
                                    <i class="fas fa-clock me-1"></i> <?= htmlspecialchars($job['type']) ?> |
                                    <i class="fas fa-calendar-alt me-1"></i> Deadline: <?= $job['deadline'] ?: 'N/A' ?>
                                </div>
                                <div class="mt-auto pt-3 border-top border-dark d-flex justify-content-between">
                                    <span class="small fw-bold text-light"><?= htmlspecialchars($job['salary'] ?: 'Competitive') ?></span>
                                    <span class="small text-muted"><?= $job['experience'] ?: 'Entry Level' ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <?php if (empty($jobs)): ?>
                        <div class="col-12 text-center py-5">
                            <i class="fas fa-search fa-3x mb-3 text-muted"></i>
                            <p class="text-muted">No job positions posted yet. Start by adding one above.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Job Modal -->
    <div class="modal fade" id="jobModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <form method="POST" enctype="multipart/form-data" class="modal-content bg-dark text-white border-secondary shadow-lg">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title" id="modalTitle">Post New Job Position</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" id="job_id">
                    <input type="hidden" name="existing_image" id="existing_image">
                    
                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label for="job_title" class="form-label small text-muted">Job Title *</label>
                                <input type="text" name="title" id="job_title" class="form-control bg-black border-secondary text-white" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="job_type" class="form-label small text-muted">Job Type</label>
                                <select name="type" id="job_type" class="form-select bg-black border-secondary text-white">
                                    <option>Full Time</option>
                                    <option>Part Time</option>
                                    <option>Remote</option>
                                    <option>Contract</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="job_location" class="form-label small text-muted">Location *</label>
                                <input type="text" name="location" id="job_location" class="form-control bg-black border-secondary text-white" required placeholder="e.g. Ahmedabad, India">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="job_experience" class="form-label small text-muted">Experience Required</label>
                                <input type="text" name="experience" id="job_experience" class="form-control bg-black border-secondary text-white" placeholder="e.g. 2-5 Years">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="job_salary" class="form-label small text-muted">Salary Package</label>
                                <input type="text" name="salary" id="job_salary" class="form-control bg-black border-secondary text-white" placeholder="e.g. $50,000 - $70,000">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="job_deadline" class="form-label small text-muted">Application Deadline</label>
                                <input type="date" name="deadline" id="job_deadline" class="form-control bg-black border-secondary text-white">
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="job_description" class="form-label small text-muted">Short Description</label>
                        <textarea name="description" id="job_description" class="form-control bg-black border-secondary text-white" rows="3"></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="job_image" class="form-label small text-muted">Featured Image (Optional)</label>
                        <input type="file" name="image" id="job_image" class="form-control bg-black border-secondary text-white">
                    </div>

                    <div class="form-check form-switch mt-4">
                        <input class="form-check-input" type="checkbox" name="status" id="job_status_check" checked>
                        <label for="job_status_check" class="form-check-label ms-2">Publish Immediately</label>
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4">Save Job Post</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function resetJobForm() {
            document.getElementById('modalTitle').innerText = 'Post New Job Position';
            document.getElementById('job_id').value = '';
            document.getElementById('job_title').value = '';
            document.getElementById('job_type').value = 'Full Time';
            document.getElementById('job_location').value = '';
            document.getElementById('job_salary').value = '';
            document.getElementById('job_experience').value = '';
            document.getElementById('job_deadline').value = '';
            document.getElementById('job_description').value = '';
            document.getElementById('job_status_check').checked = true;
            document.getElementById('existing_image').value = '';
        }

        function editJob(data) {
            document.getElementById('modalTitle').innerText = 'Edit Job Position';
            document.getElementById('job_id').value = data.id;
            document.getElementById('job_title').value = data.title;
            document.getElementById('job_type').value = data.type;
            document.getElementById('job_location').value = data.location;
            document.getElementById('job_salary').value = data.salary;
            document.getElementById('job_experience').value = data.experience;
            document.getElementById('job_deadline').value = data.deadline;
            document.getElementById('job_description').value = data.description;
            document.getElementById('job_status_check').checked = data.status == 1;
            document.getElementById('existing_image').value = data.image;

            new bootstrap.Modal(document.getElementById('jobModal')).show();
        }
    </script>
</body>
</html>
