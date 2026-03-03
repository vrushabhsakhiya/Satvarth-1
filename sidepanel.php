<?php
$global_settings = [];
try {
  $db_path = __DIR__ . '/admin/database.sqlite';
  if (file_exists($db_path)) {
    $pdo_sys = new PDO("sqlite:" . $db_path);
    $pdo_sys->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $stmt_sys = $pdo_sys->query("SELECT * FROM settings WHERE id = 1");
    $global_settings = $stmt_sys->fetch(PDO::FETCH_ASSOC);
  }
} catch (Exception $e) { /* ignored */
}
?>
<!--=================================
      Header Side Panel -->
<div class="offcanvas offcanvas-end sidepanel-offcanvas" tabindex="-1" id="offcanvasRight">
  <div class="offcanvas-header d-flex justify-content-between align-items-center">
    <div class="mobile-logo">
      <a href="<?= $site_root ?: '/' ?>"><img class="img-fluid logos" src="<?= $site_root ?>/images/logo6.svg" alt="logo" /></a>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"><i
        class="fa-solid fa-xmark"></i></button>
  </div>

  <div class="offcanvas-body lenis-scroll-disable">
    <div class="body-inner">
      <!-- Mobile Navigation Menu (Only visible on small screens to replace the top navbar) -->
      <div class="mobile-nav-panel d-block d-xl-none mb-5 pt-3 px-3">
        <ul class="list-unstyled mobile-menu-list">
          <li class="mb-4"><a href="<?= $site_root ?: '/' ?>" class="text-white fw-bold"
              style="font-size: 1.3rem; text-decoration: none;">Home</a></li>
          <li class="mb-4"><a href="<?= $site_root ?>/about-us" class="text-white fw-bold"
              style="font-size: 1.3rem; text-decoration: none;">About Us</a></li>
          <li class="mb-4"><a href="<?= $site_root ?>/service" class="text-white fw-bold"
              style="font-size: 1.3rem; text-decoration: none;">Service</a></li>
          <li class="mb-4"><a href="<?= $site_root ?>/portfolio" class="text-white fw-bold"
              style="font-size: 1.3rem; text-decoration: none;">Portfolio</a></li>
          <li class="mb-4">
            <button type="button" data-bs-toggle="collapse" data-bs-target="#mobileIndustries" aria-expanded="false"
              aria-controls="mobileIndustries"
              class="text-white fw-bold d-flex justify-content-between align-items-center w-100 bg-transparent border-0 text-start"
              style="font-size: 1.3rem; text-decoration: none;">
              Industries <i class="fas fa-chevron-down" style="font-size: 0.9rem;"></i>
            </button>
            <div class="collapse mt-3" id="mobileIndustries">
              <ul class="list-unstyled ms-4 border-start border-light ps-3 mobile-submenu-scroll">
                <?php
                // $dynamic_categories is populated in header.php which is included before sidepanel.php
                if (isset($dynamic_categories) && is_array($dynamic_categories)) {
                  foreach ($dynamic_categories as $cat):
                    $cat_url = $site_root . '/industry/' . urlencode($cat);
                    ?>
                    <li class="mb-3"><a href="<?= $cat_url ?>" class="text-white fw-bold"
                        style="text-decoration: none; font-size: 1.1rem;"
                        aria-label="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></a></li>
                    <?php
                  endforeach;
                }
                ?>
              </ul>
            </div>
          </li>
          <li class="mb-4"><a href="<?= $site_root ?>/blog" class="text-white fw-bold"
              style="font-size: 1.3rem; text-decoration: none;">Blog</a></li>
          <li class="mb-4"><a href="<?= $site_root ?>/contact-us" class="text-white fw-bold"
              style="font-size: 1.3rem; text-decoration: none;">Contact</a></li>
        </ul>
        <!-- Mobile Menu Footer Logo -->
        <div class="mobile-menu-footer mt-5 pt-4">
          <div class="d-flex align-items-center opacity-75">
            <img src="<?= $site_root ?>/images/logoonly.svg" class="logoonly" alt="" style="margin-right: 12px;" />
            <span class="text-white fw-bold" style="letter-spacing: 1.5px; font-size: 1.1rem;">SATVARTH</span>
          </div>
        </div>
      </div>
      <!-- Desktop Sidebar Content (Hidden on Mobile) -->
      <div class="d-none d-xl-block">
        <div class="about-info">
          <h4 class="title mb-3">
            <?= htmlspecialchars($global_settings['sidebar_title'] ?? 'Designing Success, Delivering Delight, Living the Process.') ?>
          </h4>
          <p>
            <?= nl2br(htmlspecialchars($global_settings['sidebar_description'] ?? 'At Satvarth, we blend innovation with functionality to craft seamless digital experiences across platforms. Our full-stack team turns ideas into high-performing solutions.')) ?>
          </p>
        </div>
        <div class="socail-info">
          <ul class="socail-list-item">
            <li><a href="<?= htmlspecialchars($global_settings['facebook_link'] ?? '#') ?>"><i
                  class="fa-brands fa-facebook-f"></i>Facebook</a></li>
            <li><a href="<?= htmlspecialchars($global_settings['instagram_link'] ?? '#') ?>"><i
                  class="fa-brands fa-instagram"></i>Instagram</a></li>
            <li><a href="<?= htmlspecialchars($global_settings['twitter_link'] ?? '#') ?>"><i
                  class="fa-brands fa-x-twitter"></i>Twitter</a></li>
            <li><a href="<?= htmlspecialchars($global_settings['google_link'] ?? '#') ?>"><i
                  class="fa-brands fa-google"></i>Google</a></li>
          </ul>
        </div>
        <div class="contact-info">
          <span class="number">
            <?= htmlspecialchars($global_settings['phone_number'] ?? '+91 9327429653') ?>
          </span>
          <a class="mail"
            href="mailto:<?= htmlspecialchars($global_settings['email_address'] ?? 'info@satvarthsolutions.com') ?>"><i
              class="fa-regular fa-envelope"></i>
            <?= htmlspecialchars($global_settings['email_address'] ?? 'info@satvarthsolutions.com') ?>
          </a>
          <span class="text">
            <?= htmlspecialchars($global_settings['sidebar_footer_text'] ?? 'Looking for collaboration for your next creative project?') ?>
          </span>
        </div>
      </div>
    </div>
  </div>
</div>


<div class="site-content">

  <div class="container-fluid">
    <div class="item-efftect">
      <div class="efftect overflow-hidden"></div>
      <div class="efftect overflow-hidden"></div>
      <div class="efftect overflow-hidden"></div>
      <div class="efftect overflow-hidden"></div>
      <div class="efftect overflow-hidden"></div>
    </div>
  </div>
