<?php
require_once 'admin/config.php'; // NOSONAR
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
// Fetch from unified users table
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$member = $stmt->fetch();

if (!$member) {
  header("Location: about-us.php");
  exit;
}
define('DISABLED_URL', 'javascript:void(0)');
define('DISABLED_SOCIAL_CLASS', 'text-muted opacity-50');
?>
<?php include_once 'header.php'; // NOSONAR ?>
<?php include_once 'sidepanel.php'; // NOSONAR ?>

<div class="site-content">
  <!--=================================
        Page Header -->
  <section class="vision-hero-section inner-header"
    style="background-image: url('images/banner/inner-header/page-header-01.jpg'); position: relative; color: #fff;">
    <div class="overlay"
      style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5);"></div>
    <div class="container" style="position: relative; z-index: 1;">
      <br><br>
      <div class="row justify-content-center">
        <div class="col-md-12 text-center">
          <h1 class="title text-white"><?= htmlspecialchars($member['full_name'] ?: ($member['username'] ?: '--')) ?>
          </h1>
          <p><?= htmlspecialchars($member['position'] ?: '--') ?></p>
        </div>
      </div>
    </div>
  </section>

  <div class="content-wrapper">
    <!--=================================
          Team -->
    <section class="space-ptb ellipse-bottom bg-black text-white">
      <div class="container mt-5">
        <div class="row justify-content-center">
          <div class="col-lg-10">
            <div class="section-title mb-4">
              <h3 class="title mb-2 text-primary">
                <?= htmlspecialchars($member['full_name'] ?: ($member['username'] ?: '--')) ?></h3>
              <p><?= htmlspecialchars($member['position'] ?: '--') ?></p>
            </div>
          </div>
        </div>
        <div class="row justify-content-center">
          <div class="col-lg-4 col-md-5 mb-5 mb-md-0">
            <div class="team-style-1">
              <?php
              static $male_avatars = null;
              static $female_avatars = null;

              if ($male_avatars === null) {
                $male_avatars = glob('images/avatar/male/*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE) ?: ['images/profiles/male.png'];
              }
              if ($female_avatars === null) {
                $female_avatars = glob('images/avatar/female/*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE) ?: ['images/profiles/female.png'];
              }

              if (!empty($member['profile_image']) && filter_var($member['profile_image'], FILTER_VALIDATE_URL) === false && !file_exists($member['profile_image'])) {
                $display_img = '';
              } else {
                $display_img = $member['profile_image'] ?? '';
              }

              if (empty($display_img)) {
                if ($member['gender'] == 'female') {
                  $display_img = $female_avatars[$member['id'] % count($female_avatars)];
                } else {
                  $display_img = $male_avatars[$member['id'] % count($male_avatars)];
                }
              }

              $fallback_avatar = ($member['gender'] == 'female') ? $female_avatars[0] : $male_avatars[0];

              // Validate image exists server-side to avoid inline onerror handler
              $is_url = filter_var($display_img, FILTER_VALIDATE_URL);
              if (!$is_url && !file_exists($display_img)) {
                $display_img = $fallback_avatar;
              }
              ?>
              <img class="img-fluid rounded w-100" src="<?= htmlspecialchars($display_img) ?>" alt="Member Profile"
                style="min-height: 400px; object-fit: cover;" />

              <div class="team-social d-flex justify-content-end mt-2">
                <ul class="list-inline mb-0">
                  <?php
                  $fb = !empty($member['facebook']) && $member['facebook'] !== '#' ? $member['facebook'] : '';
                  $tw = !empty($member['twitter']) && $member['twitter'] !== '#' ? $member['twitter'] : '';
                  $in = !empty($member['instagram']) && $member['instagram'] !== '#' ? $member['instagram'] : '';
                  $gh = !empty($member['github']) && $member['github'] !== '#' ? $member['github'] : '';
                  ?>
                  <li class="list-inline-item"><a href="<?= $fb ? htmlspecialchars($fb) : DISABLED_URL ?>"
                      class="fs-5 <?= $fb ? 'text-primary' : DISABLED_SOCIAL_CLASS ?>"><i
                        class="fa-brands fa-facebook-f"></i></a></li>
                  <li class="list-inline-item"><a href="<?= $tw ? htmlspecialchars($tw) : DISABLED_URL ?>"
                      class="fs-5 <?= $tw ? 'text-info' : DISABLED_SOCIAL_CLASS ?>"><i
                        class="fa-brands fa-linkedin-in"></i></a></li>
                  <li class="list-inline-item"><a href="<?= $in ? htmlspecialchars($in) : DISABLED_URL ?>"
                      class="fs-5 <?= $in ? 'text-danger' : DISABLED_SOCIAL_CLASS ?>"><i
                        class="fa-brands fa-instagram"></i></a></li>
                  <li class="list-inline-item"><a href="<?= $gh ? htmlspecialchars($gh) : DISABLED_URL ?>"
                      class="fs-5 <?= $gh ? 'text-light' : DISABLED_SOCIAL_CLASS ?>"><i
                        class="fa-brands fa-github"></i></a></li>
                </ul>
              </div>
            </div>
          </div>
          <div class="col-lg-6 col-md-7 ps-3 ps-md-5 mt-5 mt-md-0">
            <?php
            $skills = [];
            if (!empty($member['skills'])) {
              $skills = json_decode($member['skills'], true) ?: [];
            }
            ?>
            <div class="skill-wrapper mb-5">
              <h4 class="title mb-4 text-primary"><i class="fas fa-swatchbook me-2"></i> Professional Expertise</h4>
              <?php if (!empty($skills)): ?>
                <?php foreach ($skills as $skill):
                  $percent = (int) ($skill['rating'] ?? 0);
                  ?>
                  <div class="skill skill-style-2 mb-4">
                    <div class="skill-title fw-bold mb-2 text-white"><?= htmlspecialchars($skill['name']) ?>
                      (<?= $percent ?>%)</div>
                    <div class="skill-bar" style="background: #333; height: 10px; border-radius: 5px; position: relative;">
                      <div style="width: <?= $percent ?>%; background: #0d6efd; height: 100%; border-radius: 5px;"></div>
                    </div>
                  </div>
                <?php endforeach; ?>
              <?php else: ?>
                <p class="lead fw-bold text-white">--</p>
              <?php endif; ?>
            </div>

            <div class="biography-content">
              <h4 class="title mb-3 text-primary"><i class="fas fa-user-circle me-2"></i> Biography</h4>
              <p class="text-white"><?= !empty($member['bio']) ? nl2br(htmlspecialchars($member['bio'])) : '--' ?>
              </p>

              <div class="mt-4 p-4 rounded border-start border-primary border-4 shadow-sm"
                style="background: rgba(255,255,255,0.05);">
                <p class="mb-0 text-white"><strong>Experience:</strong> <span
                    class="text-primary fw-bold"><?= htmlspecialchars($member['experience'] ?: '--') ?></span></p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>
</div>

<?php include_once 'footer.php'; // NOSONAR ?>
