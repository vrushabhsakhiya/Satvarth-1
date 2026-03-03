<?php
ob_start();
require_once 'config.php'; // NOSONAR
requireManager();

define('GALLERY_IMG_PATH', 'images/office_gallery/');
$upload_dir = '../' . GALLERY_IMG_PATH;
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Fetch current visibility status
$stmt_settings = $pdo->query("SELECT show_office_gallery FROM settings WHERE id = 1");
$show_gallery = $stmt_settings->fetchColumn();

// Handle Visibility Toggle
if (isset($_POST['toggle_visibility'])) {
    $new_status = $_POST['show_office_gallery'] ?? 0;
    $stmt = $pdo->prepare("UPDATE settings SET show_office_gallery = ? WHERE id = 1");
    $stmt->execute([$new_status]);
    header("Location: office_gallery.php?msg=Visibility Updated");
    exit;
}

// Handle Trip Actions
if (isset($_POST['save_trip'])) {
    $name = $_POST['trip_name'] ?? '';
    $desc = $_POST['trip_description'] ?? '';
    $sort = $_POST['trip_sort'] ?? 0;
    $trip_id = $_POST['trip_id'] ?? 0;
    
    $cover_image = $_POST['existing_cover'] ?? '';
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] == 0) {
        $temp_name = $_FILES['cover_image']['tmp_name'];
        $new_name = uniqid('trip_') . '.webp';
        if (optimizeImage($temp_name, $upload_dir . $new_name)) {
            $cover_image = GALLERY_IMG_PATH . $new_name;
        } else {
            $ext = strtolower(pathinfo($_FILES['cover_image']['name'], PATHINFO_EXTENSION));
            $new_name = uniqid('trip_') . '.' . $ext;
            if (move_uploaded_file($temp_name, $upload_dir . $new_name)) {
                $cover_image = GALLERY_IMG_PATH . $new_name;
            }
        }
    }

    if ($trip_id > 0) {
        $stmt = $pdo->prepare("UPDATE gallery_trips SET name=?, description=?, cover_image=?, sort_order=? WHERE id=?");
        $stmt->execute([$name, $desc, $cover_image, $sort, $trip_id]);
        logActivity("Update Trip", "Updated trip: $name");
    } else {
        $stmt = $pdo->prepare("INSERT INTO gallery_trips (name, description, cover_image, sort_order) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $desc, $cover_image, $sort]);
        logActivity("Add Trip", "Created new trip: $name");
    }
    header("Location: office_gallery.php?msg=Trip Saved");
    exit;
}

if (isset($_GET['delete_trip'])) {
    $tid = (int)$_GET['delete_trip'];
    
    // Delete physical cover image
    $stmt_trip = $pdo->prepare("SELECT cover_image FROM gallery_trips WHERE id = ?");
    $stmt_trip->execute([$tid]);
    $trip_img = $stmt_trip->fetchColumn();
    if ($trip_img && file_exists('../' . $trip_img)) {
        unlink('../' . $trip_img);
    }

    $pdo->prepare("DELETE FROM gallery_trips WHERE id = ?")->execute([$tid]);
    $pdo->prepare("UPDATE gallery_locations SET trip_id = 0 WHERE trip_id = ?")->execute([$tid]);
    logActivity("Delete Trip", "Deleted trip ID: $tid");
    header("Location: office_gallery.php?msg=Trip Deleted");
    exit;
}

// Handle Location Actions
if (isset($_POST['save_location'])) {
    $name = $_POST['location_name'] ?? '';
    $desc = $_POST['location_description'] ?? '';
    $icon = $_POST['location_icon'] ?? 'fas fa-map-marker-alt';
    $progress = $_POST['location_progress'] ?? 0.5;
    $sort = $_POST['location_sort'] ?? 0;
    $trip_id = $_POST['trip_id'] ?? 0;
    $loc_id = $_POST['location_id'] ?? 0;

    if ($loc_id > 0) {
        $stmt = $pdo->prepare("UPDATE gallery_locations SET name=?, description=?, icon=?, pin_progress=?, sort_order=?, trip_id=? WHERE id=?");
        $stmt->execute([$name, $desc, $icon, $progress, $sort, $trip_id, $loc_id]);
        logActivity("Update Location", "Updated gallery location: $name");
    } else {
        $stmt = $pdo->prepare("INSERT INTO gallery_locations (name, description, icon, pin_progress, sort_order, trip_id) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $desc, $icon, $progress, $sort, $trip_id]);
        logActivity("Add Location", "Created gallery location: $name");
    }
    header("Location: office_gallery.php?msg=Location Saved");
    exit;
}

if (isset($_GET['delete_location'])) {
    $loc_id = (int)$_GET['delete_location'];
    
    // Delete all images associated with this location
    $stmt_imgs = $pdo->prepare("SELECT image_path FROM office_gallery WHERE location_id = ?");
    $stmt_imgs->execute([$loc_id]);
    $imgs = $stmt_imgs->fetchAll(PDO::FETCH_COLUMN);
    foreach ($imgs as $path) {
        if ($path && file_exists('../' . $path)) {
            unlink('../' . $path);
        }
    }
    $pdo->prepare("DELETE FROM office_gallery WHERE location_id = ?")->execute([$loc_id]);

    $pdo->prepare("DELETE FROM gallery_locations WHERE id = ?")->execute([$loc_id]);
    logActivity("Delete Location", "Deleted gallery location ID: $loc_id and all its images");
    header("Location: office_gallery.php?msg=Location and Images Deleted");
    exit;
}

// Handle Delete Image
if (isset($_GET['delete'])) {
    $stmt_img = $pdo->prepare("SELECT image_path FROM office_gallery WHERE id = ?");
    $stmt_img->execute([(int)$_GET['delete']]);
    $img_to_del = $stmt_img->fetchColumn();
    if ($img_to_del && file_exists('../' . $img_to_del)) {
        unlink('../' . $img_to_del);
    }

    $stmt = $pdo->prepare("DELETE FROM office_gallery WHERE id = ?");
    $stmt->execute([(int) $_GET['delete']]);
    logActivity("Delete Gallery Image", "Deleted image ID: " . $_GET['delete']);
    header("Location: office_gallery.php?msg=Image Deleted");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_image'])) {
    $caption = $_POST['caption'] ?? '';
    $sort_order = $_POST['sort_order'] ?? 0;
    $location_id = $_POST['location_id'] ?? 0;
    $grid_span = $_POST['grid_span'] ?? 'span-1-1';
    $image_path = $_POST['existing_image'] ?? '';

    // Handle image upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $temp_name = $_FILES['image']['tmp_name'];
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $new_name = uniqid('gallery_') . '.webp';

        if (optimizeImage($temp_name, $upload_dir . $new_name)) {
            if ($image_path && file_exists('../' . $image_path)) {
                unlink('../' . $image_path);
            }
            $image_path = GALLERY_IMG_PATH . $new_name;
        } else {
            $new_name = uniqid('gallery_') . '.' . $ext;
            if (move_uploaded_file($temp_name, $upload_dir . $new_name)) {
                if ($image_path && file_exists('../' . $image_path)) {
                    unlink('../' . $image_path);
                }
                $image_path = GALLERY_IMG_PATH . $new_name;
            }
        }
    }

    if (!empty($_POST['id'])) {
        $stmt = $pdo->prepare("UPDATE office_gallery SET caption=?, sort_order=?, location_id=?, grid_span=?, image_path=? WHERE id=?");
        $stmt->execute([$caption, $sort_order, $location_id, $grid_span, $image_path, $_POST['id']]);
        logActivity("Update Gallery Image", "Updated image ID: " . $_POST['id']);
        header("Location: office_gallery.php?msg=Image Updated");
    } else {
        if (!empty($image_path)) {
            $stmt = $pdo->prepare("INSERT INTO office_gallery (caption, sort_order, location_id, grid_span, image_path) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$caption, $sort_order, $location_id, $grid_span, $image_path]);
            logActivity("Upload Gallery Image", "Uploaded new office gallery image");
            header("Location: office_gallery.php?msg=Image Added");
        } else {
            header("Location: office_gallery.php?error=Image Required");
        }
    }
    exit;
}

$gallery_images = $pdo->query("SELECT g.*, l.name as location_name, t.name as trip_name FROM office_gallery g LEFT JOIN gallery_locations l ON g.location_id = l.id LEFT JOIN gallery_trips t ON l.trip_id = t.id ORDER BY g.sort_order ASC, g.id DESC")->fetchAll();
$locations = $pdo->query("SELECT l.*, t.name as trip_name FROM gallery_locations l LEFT JOIN gallery_trips t ON l.trip_id = t.id ORDER BY l.sort_order ASC")->fetchAll();
$trips = $pdo->query("SELECT * FROM gallery_trips ORDER BY sort_order ASC")->fetchAll();

$edit_image = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM office_gallery WHERE id = ?");
    $stmt->execute([(int) $_GET['edit']]);
    $edit_image = $stmt->fetch();
}

$edit_location = null;
if (isset($_GET['edit_location'])) {
    $stmt = $pdo->prepare("SELECT * FROM gallery_locations WHERE id = ?");
    $stmt->execute([(int) $_GET['edit_location']]);
    $edit_location = $stmt->fetch();
}

$edit_trip = null;
if (isset($_GET['edit_trip'])) {
    $stmt = $pdo->prepare("SELECT * FROM gallery_trips WHERE id = ?");
    $stmt->execute([(int) $_GET['edit_trip']]);
    $edit_trip = $stmt->fetch();
}

define('MODAL_SHOW', 'data-bs-show="true"');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Office Gallery Management - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Outfit', sans-serif; background: #000; color: #f0f0f0; overflow-x: hidden; }
        
        /* Premium Background Effect */
        body::before {
            content: ''; position: fixed; top: 0; left: 0; right: 0; bottom: 0;
            background:
                radial-gradient(circle at 10% 10%, rgba(13, 110, 253, 0.05) 0%, transparent 40%),
                radial-gradient(circle at 90% 90%, rgba(13, 202, 240, 0.05) 0%, transparent 40%);
            z-index: -1;
        }

        .gallery-container { padding: 40px; }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            padding: 30px;
            background: rgba(13, 13, 13, 0.6);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.05);
            border-radius: 24px;
        }

        .visibility-panel {
            background: linear-gradient(135deg, rgba(13, 110, 253, 0.1) 0%, rgba(0, 0, 0, 0.8) 100%);
            border: 1px solid rgba(13, 110, 253, 0.2);
            border-radius: 20px;
            padding: 20px 30px;
            margin-bottom: 40px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .hub-title { font-size: 2rem; font-weight: 800; background: linear-gradient(135deg, #fff 0%, #888 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }

        .btn-premium {
            background: #fff; color: #000; border: none; padding: 12px 28px; border-radius: 50px;
            font-weight: 700; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: inline-flex; align-items: center; gap: 10px;
        }
        .btn-premium:hover { transform: translateY(-3px) scale(1.02); box-shadow: 0 10px 20px rgba(255,255,255,0.15); color: #000; }
        
        .btn-outline-premium {
            background: transparent; color: #fff; border: 1px solid rgba(255,255,255,0.2); padding: 12px 28px; border-radius: 50px;
            font-weight: 600; transition: all 0.3s; display: inline-flex; align-items: center; gap: 10px;
        }
        .btn-outline-premium:hover { background: rgba(255,255,255,0.05); border-color: #fff; color: #fff; }

        .location-section-block {
            background: rgba(20, 20, 20, 0.4);
            border: 1px solid rgba(255,255,255,0.05);
            backdrop-filter: blur(5px);
            border-radius: 30px;
            padding: 35px;
            margin-bottom: 50px;
            transition: border-color 0.3s;
        }
        .location-section-block:hover { border-color: rgba(13, 202, 240, 0.3); }
        
        .section-header-upside h3 { font-size: 1.8rem; letter-spacing: -0.5px; }
        .trip-badge {
            background: rgba(13, 202, 240, 0.1); color: #0dcaf0;
            padding: 4px 12px; border-radius: 6px; font-size: 0.75rem;
            font-weight: 700; text-transform: uppercase; border: 1px solid rgba(13, 202, 240, 0.2);
        }

        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
        }

        .add-image-inline-btn {
            background: rgba(255, 255, 255, 0.02);
            border: 2px dashed rgba(255,255,255,0.1);
            border-radius: 20px;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            color: rgba(255,255,255,0.4); text-decoration: none;
            height: 100%; min-height: 220px; transition: all 0.3s;
        }
        .add-image-inline-btn:hover {
            background: rgba(13, 110, 253, 0.05); border-color: #0d6efd; color: #0d6efd;
            transform: scale(0.98);
        }

        .gallery-card {
            background: rgba(30,30,30,0.4);
            border: 1px solid rgba(255,255,255,0.05);
            border-radius: 24px;
            overflow: hidden; transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
            position: relative;
        }
        .gallery-card:hover { transform: translateY(-8px); border-color: rgba(255,255,255,0.2); background: rgba(40,40,40,0.6); }

        .img-wrapper { position: relative; padding-top: 75%; overflow: hidden; border-radius: 20px; margin: 8px; }
        .img-wrapper img { position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover; transition: transform 0.6s; }
        .gallery-card:hover .img-wrapper img { transform: scale(1.1); }

        .card-body { padding: 5px 15px 15px 15px; }
        .caption { font-size: 0.9rem; font-weight: 500; color: #aaa; }
        
        .floating-actions {
            position: absolute; top: 10px; right: 10px;
            display: flex; gap: 6px;
            opacity: 1; z-index: 10;
        }
        
        .action-btn {
            width: 32px; height: 32px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            background: rgba(0,0,0,0.8); backdrop-filter: blur(5px);
            color: #fff; text-decoration: none; border: 1px solid rgba(255,255,255,0.1);
        }
        .action-btn.edit:hover { background: #0dcaf0; color: #000; border-color: #0dcaf0; }
        .action-btn.delete:hover { background: #dc3545; color: #fff; border-color: #dc3545; }

        /* Modal Overrides */
        .modal-content {
            background: #0d0d0d; border: 1px solid rgba(255,255,255,0.1);
            border-radius: 32px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }
        .modal-header { border-bottom: 1px solid rgba(255,255,255,0.05); padding: 30px; }
        .modal-footer { border-top: 1px solid rgba(255,255,255,0.05); padding: 25px 30px; }
        
        .form-label { font-weight: 600; font-size: 0.85rem; color: #888; text-transform: uppercase; letter-spacing: 1px; }
        .form-control, .form-select {
            background: #151515 !important; border: 1px solid #222 !important;
            color: #fff !important; padding: 12px 18px; border-radius: 14px;
        }
        .form-control:focus { border-color: #0d6efd !important; box-shadow: 0 0 0 4px rgba(13, 110, 253, 0.15); }

        @media (max-width: 1200px) { .gallery-grid { grid-template-columns: repeat(3, 1fr); } }
        @media (max-width: 992px) { .gallery-grid { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 576px) { .gallery-grid { grid-template-columns: 1fr; } }
    </style>
</head>

<body>
    <div class="d-flex">
        <?php include_once 'sidebar.php'; // NOSONAR ?>

        <div class="flex-grow-1">
            <div class="gallery-container">
                <div class="page-header">
                    <h2 class="hub-title mb-0"><i class="fas fa-layer-group text-primary me-3"></i>Gallery Assets</h2>
                    <div class="d-flex gap-3">
                        <button class="btn-outline-premium" data-bs-toggle="modal" data-bs-target="#tripModal">
                            <i class="fas fa-mountain"></i> Trips
                        </button>
                        <button class="btn-outline-premium" data-bs-toggle="modal" data-bs-target="#locationModal">
                            <i class="fas fa-location-arrow"></i> Locations
                        </button>
                        <button class="btn-premium" data-bs-toggle="modal" data-bs-target="#addImageModal">
                            <i class="fas fa-plus"></i> Add Media
                        </button>
                    </div>
                </div>

                <?php if (isset($_GET['msg'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?= htmlspecialchars($_GET['msg']) ?>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="visibility-panel">
                    <div>
                        <h5 class="mb-1 text-white">Public Website Output</h5>
                        <p class="text-secondary small mb-0">Toggle to show or hide the office/trip gallery on the live platform.</p>
                    </div>
                    <form method="POST" class="d-flex align-items-center gap-3">
                        <div class="form-check form-switch fs-4">
                            <input class="form-check-input" type="checkbox" name="show_office_gallery" value="1" id="visSwitch" aria-label="Toggle Public Visibility" <?= $show_gallery ? 'checked' : '' ?> onchange="this.form.submit()">
                            <input type="hidden" name="toggle_visibility" value="1">
                        </div>
                        <span class="badge bg-<?= $show_gallery ? 'success' : 'danger' ?> px-3 py-2">
                            <?= $show_gallery ? 'ONLINE' : 'OFFLINE' ?>
                        </span>
                    </form>
                </div>

                <div class="row">
                    <div class="col-12">
                        <?php
                        // Organize images into locations
                        $loc_images = [];
                        foreach ($gallery_images as $img) {
                            $lid = $img['location_id'] ?: 0;
                            $loc_images[$lid][] = $img;
                        }

                        // Also ensure locations with NO images show up so we can add to them
                        foreach ($locations as $loc) {
                            if (!isset($loc_images[$loc['id']])) {
                                $loc_images[$loc['id']] = [];
                            }
                        }
                        if (!isset($loc_images[0])) {
                            $loc_images[0] = [];
                        }

                        // Iterate through sections
                        foreach ($loc_images as $loc_id => $images) {
                            $loc_info = ($loc_id == 0) ? ['name' => 'General / Office', 'description' => 'Miscellaneous shots and office vibes.'] : null;
                            if (!$loc_info) {
                                foreach ($locations as $l) {
                                    if ($l['id'] == $loc_id) {
                                        $loc_info = $l;
                                        break;
                                    }
                                }
                            }
                            if (!$loc_info) {
                                continue;
                            }
                        ?>
                            <div class="location-section-block">
                                <div class="section-header-upside">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h3 class="text-white fw-bold mb-0">
                                            <i class="fas fa-map-pin text-info me-2"></i><?= htmlspecialchars($loc_info['name']) ?>
                                            <?php if(isset($loc_info['trip_name'])) { ?>
                                                <span class="trip-badge ms-2"><?= htmlspecialchars($loc_info['trip_name']) ?></span>
                                            <?php } ?>
                                        </h3>
                                    </div>
                                    <p class="text-secondary small mb-0"><?= htmlspecialchars($loc_info['description']) ?></p>
                                </div>

                                <div class="gallery-grid">
                                    <div class="grid-item">
                                        <button type="button" class="add-image-inline-btn w-100" data-bs-toggle="modal" data-bs-target="#addImageModal" onclick="document.getElementById('location_id').value = '<?= $loc_id ?>';">
                                            <i class="fas fa-cloud-upload-alt fa-2x mb-3"></i>
                                            <span class="fw-bold small text-uppercase">Add Media</span>
                                        </button>
                                    </div>

                                    <?php foreach ($images as $img) { ?>
                                        <div class="gallery-card">
                                            <div class="floating-actions">
                                                <a href="?edit=<?= $img['id'] ?>" class="action-btn edit" title="Edit Properties">
                                                    <i class="fas fa-pen small"></i>
                                                </a>
                                                <a href="?delete=<?= $img['id'] ?>" class="action-btn delete" title="Remove Asset" onclick="return confirm('Remove permanently?')">
                                                    <i class="fas fa-trash small"></i>
                                                </a>
                                            </div>
                                            <div class="img-wrapper">
                                                <img src="../<?= htmlspecialchars($img['image_path']) ?>" alt="Gallery Asset">
                                            </div>
                                        </div>
                                    <?php } ?>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Image Modal -->
    <div class="modal fade" id="addImageModal" tabindex="-1" aria-hidden="true" <?= $edit_image ? MODAL_SHOW : '' ?>>
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?= $edit_image ? 'Update Media' : 'Add Gallery Media' ?></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <?php if ($edit_image) { ?>
                            <input type="hidden" name="id" value="<?= $edit_image['id'] ?>">
                            <input type="hidden" name="existing_image" value="<?= $edit_image['image_path'] ?>">
                            <div class="text-center mb-3">
                                <img src="../<?= htmlspecialchars($edit_image['image_path']) ?>" alt="Existing Gallery Media" class="img-thumbnail bg-black border-dark" style="max-height: 180px;">
                            </div>
                        <?php } ?>

                        <div class="mb-4">
                            <label for="location_id" class="form-label text-info">Destination / Category</label>
                            <select name="location_id" id="location_id" class="form-select border-info border-opacity-25" required>
                                <option value="0">General Office / Studio</option>
                                <?php foreach ($locations as $loc) { ?>
                                    <option value="<?= $loc['id'] ?>" <?= ($edit_image && $edit_image['location_id'] == $loc['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($loc['trip_name'] ?: 'Solo') ?> &raquo; <?= htmlspecialchars($loc['name']) ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="image" class="form-label">Upload File</label>
                            <input type="file" name="image" id="image" class="form-control" accept="image/*" <?= $edit_image ? '' : 'required' ?>>
                        </div>

                        <div class="mb-4">
                            <label for="grid_span" class="form-label">Display Size</label>
                            <select name="grid_span" id="grid_span" class="form-select" required>
                                <option value="12" <?= ($edit_image && $edit_image['grid_span'] == '12') ? 'selected' : '' ?>>Small (5 images in a row)</option>
                                <option value="15" <?= ($edit_image && $edit_image['grid_span'] == '15') ? 'selected' : '' ?>>Medium (4 images in a row)</option>
                                <option value="30" <?= ($edit_image && $edit_image['grid_span'] == '30') ? 'selected' : '' ?>>Large (2 images in a row)</option>
                            </select>
                        </div>

                        <!-- Removed Caption and Sort fields for simplicity as requested -->
                        <input type="hidden" name="caption" value="">
                        <input type="hidden" name="sort_order" value="0">
                    </div>
                    <div class="modal-footer">
                        <button type="submit" name="save_image" class="btn btn-primary w-100">
                            <?= $edit_image ? 'Confirm Changes' : 'Upload to Gallery' ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Location Modal -->
    <div class="modal fade" id="locationModal" tabindex="-1" aria-hidden="true" <?= $edit_location ? MODAL_SHOW : '' ?>>
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Trip Locations Management</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" class="mb-4 p-3 border border-dark rounded">
                        <input type="hidden" name="location_id" value="<?= $edit_location['id'] ?? 0 ?>">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="trip_id" class="form-label">Belongs to Trip</label>
                                <select name="trip_id" id="trip_id" class="form-select" required>
                                    <option value="">-- Select Trip --</option>
                                    <option value="0" <?= ($edit_location && $edit_location['trip_id'] == 0) ? 'selected' : '' ?>>Uncategorized / Solo</option>
                                    <?php foreach ($trips as $t) { ?>
                                        <option value="<?= $t['id'] ?>" <?= ($edit_location && $edit_location['trip_id'] == $t['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($t['name']) ?>
                                        </option>
                                    <?php } ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="location_name" class="form-label">Location/Stop Name</label>
                                <input type="text" name="location_name" id="location_name" class="form-control" placeholder="e.g. Manali, Shimla" required value="<?= htmlspecialchars($edit_location['name'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label for="location_sort" class="form-label">Sort Order</label>
                                <input type="number" name="location_sort" id="location_sort" class="form-control" value="<?= htmlspecialchars($edit_location['sort_order'] ?? '0') ?>">
                            </div>
                            <div class="col-md-6">
                                <label for="location_icon" class="form-label">Pin Icon (FA Class)</label>
                                <input type="text" name="location_icon" id="location_icon" class="form-control" placeholder="fas fa-camera" value="<?= htmlspecialchars($edit_location['icon'] ?? 'fas fa-map-marker-alt') ?>">
                            </div>
                            <div class="col-md-6">
                                <label for="location_progress" class="form-label">Pin Position on Roadmap (0.0 - 1.0)</label>
                                <input type="number" step="0.01" min="0" max="1" name="location_progress" id="location_progress" class="form-control" value="<?= htmlspecialchars($edit_location['pin_progress'] ?? '0.5') ?>">
                            </div>
                            <div class="col-12">
                                <label for="location_description" class="form-label">Short Description</label>
                                <textarea name="location_description" id="location_description" class="form-control" rows="2" placeholder="Briefly describe this trip..."><?= htmlspecialchars($edit_location['description'] ?? '') ?></textarea>
                            </div>
                            <div class="col-12">
                                <button type="submit" name="save_location" class="btn btn-info w-100">
                                    <?= $edit_location ? 'Update Location Info' : 'Create New Location' ?>
                                </button>
                                <?php if ($edit_location) { ?>
                                    <a href="office_gallery.php" class="btn btn-dark w-100 mt-2 text-decoration-none text-center d-block">Cancel Editing</a>
                                <?php } ?>
                            </div>
                        </div>
                    </form>

                    <h6 class="text-white border-bottom border-dark pb-2 mb-3">Existing Locations</h6>
                    <div class="table-responsive">
                        <table class="table table-dark table-hover small">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Description</th>
                                    <th>Sort</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($locations as $loc) { ?>
                                    <tr>
                                        <td class="fw-bold"><?= htmlspecialchars($loc['name']) ?></td>
                                        <td class="text-secondary"><?= htmlspecialchars($loc['description']) ?></td>
                                        <td><?= $loc['sort_order'] ?></td>
                                        <td class="text-end">
                                            <a href="?edit_location=<?= $loc['id'] ?>#locationModal" class="btn btn-sm btn-outline-info me-1"><i class="fas fa-edit"></i></a>
                                            <a href="?delete_location=<?= $loc['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this location?')"><i class="fas fa-trash"></i></a>
                                        </td>
                                    </tr>
                                <?php } ?>
                                <?php if (empty($locations)) { ?>
                                    <tr><td colspan="4" class="text-center py-4">No locations defined.</td></tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Trip Management Modal -->
    <div class="modal fade" id="tripModal" tabindex="-1" aria-hidden="true" <?= $edit_trip ? MODAL_SHOW : '' ?>>
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Adventure Trips Management</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" enctype="multipart/form-data" class="mb-4 p-3 border border-dark rounded">
                        <input type="hidden" name="trip_id" value="<?= $edit_trip['id'] ?? 0 ?>">
                        <input type="hidden" name="existing_cover" value="<?= $edit_trip['cover_image'] ?? '' ?>">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="trip_name" class="form-label">Trip Title</label>
                                <input type="text" name="trip_name" id="trip_name" class="form-control" placeholder="e.g. Himachal Diaries 2024" required value="<?= htmlspecialchars($edit_trip['name'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label for="trip_sort" class="form-label">Sort Order</label>
                                <input type="number" name="trip_sort" id="trip_sort" class="form-control" value="<?= htmlspecialchars($edit_trip['sort_order'] ?? '0') ?>">
                            </div>
                            <div class="col-md-12">
                                <label for="cover_image" class="form-label">Cover Image</label>
                                <input type="file" name="cover_image" id="cover_image" class="form-control" accept="image/*">
                            </div>
                            <div class="col-12">
                                <label for="trip_description" class="form-label">Short Intro</label>
                                <textarea name="trip_description" id="trip_description" class="form-control" rows="2"><?= htmlspecialchars($edit_trip['description'] ?? '') ?></textarea>
                            </div>
                            <div class="col-12">
                                <button type="submit" name="save_trip" class="btn btn-primary w-100">
                                    <?= $edit_trip ? 'Update Trip' : 'Create Adventure' ?>
                                </button>
                                <?php if ($edit_trip): ?>
                                    <a href="office_gallery.php" class="btn btn-dark w-100 mt-2 text-decoration-none text-center d-block">Cancel Editing</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </form>

                    <h6 class="text-white border-bottom border-dark pb-2 mb-3">Existing Adventures</h6>
                    <div class="table-responsive">
                        <table class="table table-dark table-hover small">
                            <thead>
                                <tr>
                                    <th>Trip</th>
                                    <th>Sort</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($trips as $t): ?>
                                    <tr>
                                        <td>
                                                <img src="../<?= htmlspecialchars($t['cover_image'] ?: 'images/placeholder.jpg') ?>" alt="Trip Cover" class="rounded me-3" width="50" height="50" style="object-fit:cover; border: 1px solid rgba(255,255,255,0.1);">
                                                <div>
                                                    <div class="fw-bold"><?= htmlspecialchars($t['name']) ?></div>
                                                    <small class="text-secondary"><?= htmlspecialchars($t['description']) ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?= $t['sort_order'] ?></td>
                                        <td class="text-end">
                                            <a href="?edit_trip=<?= $t['id'] ?>#tripModal" class="btn btn-sm btn-outline-info"><i class="fas fa-edit"></i></a>
                                            <a href="?delete_trip=<?= $t['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this trip?')"><i class="fas fa-trash"></i></a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-open modals based on URL params
        window.addEventListener('load', function() {
            <?php if ($edit_image): ?>
                new bootstrap.Modal(document.getElementById('addImageModal')).show();
                document.getElementById('addImageModal').addEventListener('hidden.bs.modal', function(){ window.location.href='office_gallery.php'; });
            <?php endif; ?>
            <?php if ($edit_location): ?>
                new bootstrap.Modal(document.getElementById('locationModal')).show();
                document.getElementById('locationModal').addEventListener('hidden.bs.modal', function(){ window.location.href='office_gallery.php'; });
            <?php endif; ?>
            <?php if ($edit_trip): ?>
                new bootstrap.Modal(document.getElementById('tripModal')).show();
                document.getElementById('tripModal').addEventListener('hidden.bs.modal', function(){ window.location.href='office_gallery.php'; });
            <?php endif; ?>
        });
    </script>
</body>

</html>
