<?php
require_once 'admin/config.php'; // NOSONAR

// Check visibility
$stmt_settings = $pdo->query("SELECT show_office_gallery FROM settings WHERE id = 1");
$show_gallery = $stmt_settings->fetchColumn();

if (!$show_gallery) {
    header("Location: index.php");
    exit;
}

// Fetch all trips for the landing grid
$trips = $pdo->query("SELECT * FROM gallery_trips ORDER BY sort_order ASC")->fetchAll();

// Fetch all locations for JS data
$locations = $pdo->query("SELECT * FROM gallery_locations ORDER BY sort_order ASC")->fetchAll();

// Handle Selection
$selected_trip_id = isset($_GET['trip_id']) ? (int)$_GET['trip_id'] : null;
$selected_trip = null;
$trip_images = [];

if ($selected_trip_id) {
    $stmt_trip = $pdo->prepare("SELECT * FROM gallery_trips WHERE id = ?");
    $stmt_trip->execute([$selected_trip_id]);
    $selected_trip = $stmt_trip->fetch();
    
    if ($selected_trip) {
        // Fetch all images associated with locations of this trip
        $stmt_images = $pdo->prepare("
            SELECT g.* FROM office_gallery g
            JOIN gallery_locations l ON g.location_id = l.id
            WHERE l.trip_id = ?
            ORDER BY g.sort_order ASC, g.id DESC
        ");
        $stmt_images->execute([$selected_trip_id]);
        $trip_images = $stmt_images->fetchAll();
    }
}

// Fetch All images grouped by location
$gallery_items = $pdo->query("SELECT * FROM office_gallery ORDER BY sort_order ASC, id DESC")->fetchAll();

$grouped_gallery = [];
foreach ($gallery_items as $item) {
    $loc_id = $item['location_id'] ?: 0;
    $grouped_gallery[$loc_id][] = $item;
}

include_once 'header.php'; // NOSONAR
include_once 'sidepanel.php'; // NOSONAR
?>

<!--=================================
    Trip Gallery Hero -->
<div class="gallery-hero-v2">
    <div class="hero-overlay-grid"></div>
    <div class="container h-100">
        <div class="row align-items-center h-100 py-5">
            <div class="col-lg-8 pt-5 text-center mx-auto">
                <div class="hero-label">
                    <span class="pulse-icon"><i class="fas fa-camera"></i></span>
                    MOMENTS & MEMORIES
                </div>
                <h1 class="hero-big-title">Office <span class="txt-gradient">& Culture</span></h1>
                <p class="hero-subtext">Capturing Trip Functions, Team Rituals, and the Spirit of Satvarth.</p>
            </div>
        </div>
    </div>
</div>

<?php if (!$selected_trip) { ?>
<!--=================================
    Trips & Functions Section -->
<div class="trips-section bg-black py-5">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="text-white tour-header">Trips & <span class="txt-gradient">Functions</span></h2>
            <p class="hero-subtext mx-auto mt-2">Planned journeys and outdoor celebrations.</p>
        </div>
        <div class="row g-4 justify-content-center">
            <?php foreach ($trips as $t) { ?>
                <div class="col-lg-4 col-md-6">
                    <?php $cover_img = str_replace('../', '', $t['cover_image'] ?: 'images/placeholder.jpg'); ?>
                    <a href="?trip_id=<?= $t['id'] ?>" class="trip-card">
                        <div class="trip-card-img">
                            <img src="<?= htmlspecialchars($cover_img) ?>" alt="<?= htmlspecialchars($t['name']) ?>">
                            <div class="trip-overlay">
                                <div class="trip-meta">
                                    <h3 class="trip-title"><?= htmlspecialchars($t['name']) ?></h3>
                                    <p class="trip-desc"><?= htmlspecialchars($t['description']) ?></p>
                                    <span class="explore-btn">See Journey <i class="fas fa-arrow-right ms-2"></i></span>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
            <?php } ?>
            
            <?php if (empty($trips)) { ?>
                <div class="col-12 text-center py-5">
                    <i class="fas fa-mountain fa-3x text-secondary opacity-25 mb-3"></i>
                    <p class="text-secondary">Adventure stories coming soon...</p>
                </div>
            <?php } ?>
        </div>
    </div>
</div>

<!--=================================
    Office Culture & Rituals Section -->
<div class="culture-section bg-black py-5 border-top border-dark border-opacity-25">
    <div class="container-fluid px-4">
        <div class="text-center mb-5">
            <h2 class="text-white tour-header">Office <span class="txt-gradient">Culture & Rituals</span></h2>
            <p class="hero-subtext mx-auto mt-2">Daily studio life, celebrations, and collaborative moments.</p>
        </div>
        
        <div class="trip-masonry-grid">
            <?php
            $general_images = $grouped_gallery[0] ?? [];
            foreach ($general_images as $img) {
                $span = $img['grid_span'] ?: 15;
                $img_path = str_replace('../', '', $img['image_path']);
                $grid_class = 'span-15';
                if ($span == 12) {
                    $grid_class = 'span-12';
                } elseif ($span == 15) {
                    $grid_class = 'span-15';
                } elseif ($span == 30) {
                    $grid_class = 'span-30';
                } else {
                    if ($span < 15) {
                        $grid_class = 'span-12';
                    } elseif ($span < 30) {
                        $grid_class = 'span-15';
                    } else {
                        $grid_class = 'span-30';
                    }
                }
            ?>
                <div class="gallery-item-v2 <?= $grid_class ?>">
                    <a href="<?= htmlspecialchars($img_path) ?>" class="gallery-link-popup" title="<?= htmlspecialchars($img['caption']) ?>">
                        <img src="<?= htmlspecialchars($img_path) ?>" alt="<?= htmlspecialchars($img['caption']) ?>">
                    </a>
                </div>
            <?php } ?>
            
            <?php if (empty($general_images)) { ?>
                <div class="col-12 text-center py-5">
                    <i class="fas fa-camera-retro fa-3x text-secondary opacity-25 mb-3"></i>
                    <p class="text-secondary">Studio memories coming soon...</p>
                </div>
            <?php } ?>
        </div>
    </div>
</div>

<?php } else { ?>
<!--=================================
    Direct Trip Gallery (Specific Trip) -->
<div class="trip-gallery-view bg-black py-5">
    <div class="container-fluid px-4">
        <div class="text-center mb-5">
            <a href="office-gallery.php" class="btn-outline-premium mb-4">
                <i class="fas fa-chevron-left me-2"></i> Back to All Journeys
            </a>
            <h2 class="text-white tour-header mt-3"><?= htmlspecialchars($selected_trip['name']) ?> <span class="txt-gradient">Gallery</span></h2>
            <p class="hero-subtext mx-auto mt-2"><?= htmlspecialchars($selected_trip['description']) ?></p>
        </div>

        <div class="trip-masonry-grid">
            <?php foreach ($trip_images as $img) {
                $span = $img['grid_span'] ?: 15; // Default to Medium (15/60 = 4 per row)
                $img_path = str_replace('../', '', $img['image_path'] ?? '');
                $grid_class = 'span-15';
                if ($span == 12) {
                    $grid_class = 'span-12'; // Small (5 per row)
                } elseif ($span == 15) {
                    $grid_class = 'span-15'; // Medium (4 per row)
                } elseif ($span == 30) {
                    $grid_class = 'span-30'; // Large (2 per row)
                } else {
                    // Fallback for any legacy values
                    if ($span < 15) {
                        $grid_class = 'span-12';
                    } elseif ($span < 30) {
                        $grid_class = 'span-15';
                    } else {
                        $grid_class = 'span-30';
                    }
                }
            ?>
                <div class="gallery-item-v2 <?= $grid_class ?>">
                    <a href="<?= htmlspecialchars($img_path) ?>" class="gallery-link-popup" title="<?= htmlspecialchars($img['caption'] ?? '') ?>">
                        <img src="<?= htmlspecialchars($img_path) ?>" alt="<?= htmlspecialchars($img['caption'] ?? '') ?>">
                        <div class="item-overlay-v2">
                            <span class="caption-text"><?= htmlspecialchars($img['caption'] ?? '') ?></span>
                        </div>
                    </a>
                </div>
            <?php } ?>

            <?php if (empty($trip_images)) { ?>
                <div class="col-12 text-center py-5">
                    <i class="fas fa-images fa-3x text-secondary opacity-25 mb-3"></i>
                    <p class="text-secondary">No photos captured for this journey yet.</p>
                </div>
            <?php } ?>
        </div>
    </div>
</div>
<?php } ?>

<!-- Modal for Location Gallery -->
<div class="modal fade" id="tourGalleryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content tour-modal-content">
            <div class="modal-header border-0 p-4">
                <div class="d-flex align-items-center">
                    <div class="modal-title-pill">
                        <i class="fas fa-map-marked-alt text-info me-2"></i>
                        <h4 class="modal-title text-white d-inline-block" id="tourModalLabel">Location Name</h4>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <div id="collage-container" class="collage-mosaic">
                    <!-- Images will be injected via JS with specific grid-area assignments -->
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    /* Adaptive Gallery Grid (60-column system) */
    .trip-masonry-grid {
        display: grid;
        grid-template-columns: repeat(60, 1fr);
        gap: 15px;
        padding: 10px;
    }
    
    .gallery-item-v2 {
        position: relative;
        overflow: hidden;
        border-radius: 12px;
        height: 300px;
        background: #111;
    }
    
    .gallery-item-v2 img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.6s cubic-bezier(0.165, 0.84, 0.44, 1);
    }
    
    .gallery-item-v2:hover img { transform: scale(1.1); }
    
    .item-overlay-v2 {
        position: absolute; bottom: 0; left: 0; right: 0; padding: 20px;
        background: linear-gradient(transparent, rgba(0,0,0,0.8));
        opacity: 0; transition: opacity 0.3s;
    }
    .gallery-item-v2:hover .item-overlay-v2 { opacity: 1; }
    .caption-text { color: #fff; font-size: 0.85rem; font-weight: 500; }

    /* Grid Spans */
    .span-12 { grid-column: span 12; } /* 5 per row */
    .span-15 { grid-column: span 15; } /* 4 per row (Target) */
    .span-20 { grid-column: span 20; } /* 3 per row (Medium) */
    .span-30 { grid-column: span 30; } /* 2 per row (Big) */

    @media (max-width: 992px) {
        .span-12, .span-15 { grid-column: span 20; }
        .span-20 { grid-column: span 30; }
        .span-30 { grid-column: span 60; }
    }
    @media (max-width: 768px) {
        .gallery-item-v2 { height: 250px; }
        .span-12, .span-15, .span-20, .span-30 { grid-column: span 60; }
    }

    /* Hero V2 */
    .gallery-hero-v2 { height: 40vh; min-height: 350px; background: #000; position: relative; overflow: hidden; border-bottom: 2px solid #111; }
    .hero-overlay-grid { position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: radial-gradient(circle at center, transparent 0%, #000 80%), linear-gradient(to bottom, transparent, #000); z-index: 1; }
    .gallery-hero-v2 .container { position: relative; z-index: 2; }
    .hero-label { font-size: 0.8rem; letter-spacing: 4px; color: #0dcaf0; font-weight: 700; margin-bottom: 15px; display: flex; align-items: center; justify-content: center; gap: 15px; }
    .pulse-icon { width: 30px; height: 30px; background: rgba(13, 202, 240, 0.2); border: 1px solid #0dcaf0; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 0.7rem; animation: pulse-ring 2s infinite; }
    @keyframes pulse-ring { 0% { box-shadow: 0 0 0 0 rgba(13, 202, 240, 0.4); } 70% { box-shadow: 0 0 0 10px rgba(13, 202, 240, 0); } 100% { box-shadow: 0 0 0 0 rgba(13, 202, 240, 0); } }
    .hero-big-title { font-size: 3.2rem; font-weight: 800; color: #fff; margin-bottom: 15px; }
    .txt-gradient { background: linear-gradient(135deg, #0dcaf0 0%, #007bff 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
    .hero-subtext { font-size: 1rem; color: rgba(255,255,255,0.6); max-width: 700px; margin: 0 auto; }

    .animate-on-scroll { opacity: 1; transform: translateY(0); transition: all 0.8s ease-out; }
    .animate-on-scroll.visible { opacity: 1; transform: translateY(0); }

    /* Trip Grid Styles */
    .trip-card {
        display: block;
        border-radius: 20px;
        overflow: hidden;
        position: relative;
        aspect-ratio: 4/5;
        text-decoration: none !important;
        border: 1px solid #1a1a1a;
        transition: all 0.4s ease;
    }
    .trip-card-img { width: 100%; height: 100%; position: relative; }
    .trip-card-img img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.6s ease; }
    .trip-card:hover img { transform: scale(1.1); }
    
    .trip-overlay {
        position: absolute;
        bottom: 0; left: 0; right: 0; top: 0;
        background: linear-gradient(to top, rgba(0,0,0,0.9) 0%, rgba(0,0,0,0.4) 50%, transparent 100%);
        display: flex; align-items: flex-end; padding: 30px;
        transition: all 0.3s ease;
    }
    .trip-card:hover .trip-overlay { background: linear-gradient(to top, rgba(13, 202, 240, 0.4) 0%, rgba(0,0,0,0.6) 100%); }
    
    .trip-meta { transform: translateY(20px); transition: transform 0.4s ease; }
    .trip-card:hover .trip-meta { transform: translateY(0); }
    
    .trip-date { color: #0dcaf0; font-size: 0.8rem; font-weight: 700; letter-spacing: 2px; margin-bottom: 10px; display: block; }
    .trip-title { color: #fff; font-size: 1.8rem; font-weight: 800; margin-bottom: 10px; }
    .trip-desc { color: rgba(255,255,255,0.7); font-size: 0.95rem; margin-bottom: 20px; opacity: 0; transition: opacity 0.4s ease; }
    .trip-card:hover .trip-desc { opacity: 1; }
    
    .explore-btn { color: #fff; font-weight: 700; font-size: 0.9rem; border-bottom: 2px solid #0dcaf0; padding-bottom: 5px; }

    @media (max-width: 768px) {
        .collage-mosaic { grid-template-columns: repeat(2, 1fr); grid-auto-rows: 200px; }
        .span-2-2, .span-4-2, .span-3-1, .span-2-1, .span-1-2, .span-1-1 { grid-column: span 1 !important; grid-row: span 1 !important; }
        .hero-big-title { font-size: 2.5rem; }
        .tour-header { font-size: 2.2rem; }
        .trip-title { font-size: 1.4rem; }
    }
</style>

<script>
    const galleryData = <?= json_encode($grouped_gallery) ?>;
    const locationsData = <?= json_encode($locations) ?>;

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) entry.target.classList.add('visible');
        });
    }, { threshold: 0.1 });

    document.querySelectorAll('.animate-on-scroll').forEach(item => observer.observe(item));
</script>

<?php include_once 'footer.php'; // NOSONAR ?>
