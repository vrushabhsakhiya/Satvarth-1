<?php
require_once 'admin/config.php'; // NOSONAR

// Support both slug and id URLs
$slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if (empty($slug) && $id === 0) {
  header("Location: service.php");
  exit;
}

// Fetch by slug or id
if (!empty($slug)) {
    $stmt = $pdo->prepare("SELECT * FROM services WHERE slug = ?");
    $stmt->execute([$slug]);
    $service = $stmt->fetch();
    if ($service) { $id = $service['id']; }
} else {
    $stmt = $pdo->prepare("SELECT * FROM services WHERE id = ?");
    $stmt->execute([$id]);
    $service = $stmt->fetch();
}

// Redirect old ?id= URLs to slug URLs for SEO
if ($service && !empty($service['slug']) && empty($slug)) {
    header("Location: service-detail.php?slug=" . urlencode($service['slug']), true, 301);
    exit;
}

if (!$service) {
  echo "Service not found.";
  exit;
}

?>
<?php include_once 'header.php'; // NOSONAR ?>
<?php include_once 'sidepanel.php'; // NOSONAR ?>

<div class="site-content">
  <!--=================================
  Page Header -->
  <div class="inner-header bg-holder" style="background-image: url(<?= $site_root ?>/images/banner/inner-header/page-header-01.jpg);">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-md-12 text-center">
          <h1 class="title"><?= htmlspecialchars($service['title']) ?></h1>
          <p>Service Details</p>
        </div>
      </div>
    </div>
  </div>

  <div class="content-wrapper">
    <!--=================================
    Service Detail -->
    <section class="space-ptb">
      <div class="container">
        <div class="row justify-content-center">
          <div class="col-lg-10">
            <div class="service-single">
              <div class="post-content-header text-center mb-5">
                <div class="service-icon mb-4" style="font-size: 5rem; color:#0d6efd;">
                  <i class="fas <?= htmlspecialchars($service['icon']) ?>"></i>
                </div>
                <h3 class="post-title"><?= htmlspecialchars($service['title']) ?></h3>
                <?php if (!empty($service['image'])): ?>
                  <div class="service-image mt-4 mb-4 text-center">
                    <img class="img-fluid rounded shadow-sm" src="<?= htmlspecialchars($service['image']) ?>" alt="<?= htmlspecialchars($service['title']) ?>" style="max-height: 450px; width: 100%; object-fit: cover;">
                  </div>
                <?php endif; ?>
              </div>

              <div class="post-content mt-4">
                <?php
                $short_desc = $service['short_description'] ?? '';
                $features = $service['features'] ?? '';
                $desc = $service['description'] ?? '';

                // Fallback for older data if features is empty but description is not
                if (empty($features) && !empty($desc)) {
                  $features = $desc;
                }
                ?>

                <!-- Show Short Description -->
                <?php if (!empty($short_desc)): ?>
                  <p class="mb-4" style="font-size: 1.1rem; color: #555;">
                    <strong><?= nl2br(htmlspecialchars($short_desc)) ?></strong></p>
                <?php endif; ?>

                <!-- Show Sub-features if they exist -->
                <?php
                $lines = explode("\n", $features);
                $has_features = false;
                foreach ($lines as $l) {
                  if (!empty(trim($l))) {
                    $has_features = true;
                  }
                }

                if ($has_features):
                  ?>
                  <h5 class="mt-4 mb-3">Key Highlights:</h5>
                  <div class="list-wrapper mb-4">
                    <ul class="step-list list">
                      <?php
                      foreach ($lines as $line) {
                        $line = trim($line);
                        if (!empty($line)) {
                          echo '<li><img class="img-fluid" src="' . $site_root . '/images/arrow-right.png" alt=""> ' . htmlspecialchars($line) . '</li>';
                        }
                      }
                      ?>
                    </ul>
                  </div>
                <?php endif; ?>

                <!-- Show Full Description details -->
                <?php if (!empty($desc) && $desc !== $features): ?>
                  <div class="service-full-description mt-5">
                    <p><?= nl2br(htmlspecialchars($desc)) ?></p>
                  </div>
                <?php endif; ?>

              </div>

              <div class="mt-5 text-center">
                <a class="btn btn-m btn-effect text-white" style="background-color: #0d6efd;" href="<?= $site_root ?>/contact-us">
                  <span>Request This Service</span>
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>
</div>

<?php include_once 'footer.php'; // NOSONAR ?>
