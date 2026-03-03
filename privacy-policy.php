<?php
require_once 'admin/config.php'; // NOSONAR
include_once 'header.php'; // NOSONAR
?>
<?php include_once 'sidepanel.php'; // NOSONAR ?>

<div class="site-content">
  <!--=================================
        Page Header -->
  <div class="inner-header bg-holder" style="background-image: url('<?= $site_root ?>/images/banner/inner-header/page-header-01.jpg');">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-md-12 text-center">
          <h1 class="title">Privacy Policy</h1>
          <p>Your privacy is important to us.</p>
        </div>
      </div>
    </div>
  </div>

  <div class="content-wrapper">
    <section class="space-ptb">
      <div class="container">
        <div class="row justify-content-center">
          <div class="col-lg-10">
            <div class="privacy-content">
              <?php
              $stmt_legal = $pdo->query(SQL_SETTINGS_BY_ID);
              $legal_content = $stmt_legal->fetch(PDO::FETCH_ASSOC);
              echo $legal_content['privacy_policy'] ?? "<h3>Introduction</h3><p>Privacy policy content coming soon.</p>";
              ?>
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>
</div>

<?php include_once 'footer.php'; // NOSONAR ?>
