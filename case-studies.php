<?php
require_once 'admin/config.php'; // NOSONAR
include_once 'header.php'; // NOSONAR
include_once 'sidepanel.php'; // NOSONAR
?>
<div class="site-content">
  <!--=================================
         Page Header -->
  <div class="inner-header bg-holder" style="background-image: url('<?= $site_root ?>/images/banner/inner-header/page-header-01.jpg');">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-md-12 text-center">
          <h1 class="title">All Case Studies</h1>
          <p>Technologies & Industries We Specialize In</p>
        </div>
      </div>
    </div>
  </div>

  <div class="content-wrapper">

    <!--=================================
          Case Studies -->
    <section class="space-ptb ellipse-top ellipse-bottom">
      <div class="container">

        <!-- Industry Filter Tabs -->
        <div class="row mb-5">
          <div class="col-12 text-center">
            <style>
              .cs-filter-btn {
                background: transparent;
                border: 2px solid #3366ff;
                color: #fff;
                padding: 10px 20px;
                margin: 5px;
                border-radius: 30px;
                cursor: pointer;
                transition: all 0.3s ease;
              }

              .cs-filter-btn:hover,
              .cs-filter-btn.active {
                background: #3366ff;
                color: #fff;
              }
            </style>
            <?php
            try {
              $stmt = $pdo->query("SELECT name as category FROM industries ORDER BY name ASC");
              $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (Exception $e) {
              $categories = [];
            }
            ?>
            <button class="cs-filter-btn active" data-filter="all">All Industries</button>
            <?php foreach ($categories as $cat):
              $safe_cat = htmlspecialchars($cat['category']);
              $filter_name = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $safe_cat));
              ?>
              <button class="cs-filter-btn" data-filter="<?= $filter_name ?>"><?= $safe_cat ?></button>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="row justify-content-start">
          <div class="col-lg-12">
            <div class="blog-items grid-wrapper grid-xl-3 grid-md-2 grid-sm-1">
              <?php
              try {
                  $stmt = $pdo->query("SELECT id, title, slug, category, image FROM case_studies ORDER BY id DESC");
                  while ($row = $stmt->fetch()) {
                    $id = $row['id'];
                    $title = htmlspecialchars($row['title']);
                    $category = htmlspecialchars($row['category']);
                    $filter_name = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $category));

                    $image = htmlspecialchars($row['image'] ?? 'images/case-studies/01.png');
                    $image = $image ?: 'images/case-studies/01.png'; // default
                    $image_full = (strpos($image, 'http') === 0 ? '' : $site_root . '/') . $image;
                    ?>
                    <div class="blog-post-wrapper blog-style-1 cs-item" data-category="<?= $filter_name ?>">
                      <div class="blog-post-info">
                        <div class="post-meta">
                          <div class="post-meta-date"><i class="fas fa-industry text-primary"></i> <?= $category ?>
                          </div>
                        </div>
                        <h5 class="post-title"><a href="case-study-detail.php?slug=<?= urlencode($row['slug'] ?? '') ?>" aria-label="View case study: <?= $title ?: 'Untitled' ?>"><?= $title ?: 'Untitled' ?></a></h5>
                      </div>
                      <div class="blog-post-img"><img class="img-fluid" src="<?= $image_full ?>" alt="<?= $title ?: 'Case Study' ?>"
                          style="object-fit:cover; height:250px; width:100%;" /></div>
                      <div class="blog-action-info">
                        <h5 class="post-category"><a href="case-study-detail.php?slug=<?= urlencode($row['slug'] ?? '') ?>">View Detail</a></h5>
                        <div class="post-link">
                          <a class="btn-arrow" href="case-study-detail.php?slug=<?= urlencode($row['slug'] ?? '') ?>" aria-label="View more details for <?= $title ?: 'this case study' ?>"><svg width="17" height="16"
                              viewBox="0 0 17 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                              <g clip-path="url(#clip0_923_133)">
                                <path
                                  d="M8.70801 0.959961L9.29825 2.7665C10.2512 5.68321 12.8308 7.77453 15.8928 8.1128C12.8468 8.37564 10.2578 10.4348 9.3276 13.3343L8.70801 15.2657"
                                  stroke="inherit" stroke-width="2" />
                                <path d="M15.7602 8.12158H0.1875" stroke="inherit" stroke-width="2" />
                              </g>
                              <defs>
                                <clipPath id="clip0_923_133">
                                  <rect width="15.904" height="14.8437" fill="inherit"
                                    transform="translate(0.1875 0.578125)" />
                                </clipPath>
                              </defs>
                            </svg></a>
                        </div>
                      </div>
                    </div>
                    <?php
                  }
              } catch (Exception $e) {
                echo "<p>Error loading case studies.</p>";
              }
              ?>

            </div>
          </div>
        </div>
      </div>
    </section>
    <!--=================================
          Case Studies End -->

  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    const filterBtns = document.querySelectorAll('.cs-filter-btn');
    const csItems = document.querySelectorAll('.cs-item');

    filterBtns.forEach(btn => {
      btn.addEventListener('click', () => {
        // Remove active class from all buttons
        filterBtns.forEach(b => b.classList.remove('active'));
        // Add active class to clicked button
        btn.classList.add('active');

        const filterValue = btn.getAttribute('data-filter');

        csItems.forEach(item => {
          if (filterValue === 'all' || item.getAttribute('data-category') === filterValue) {
            item.style.display = 'block';
          } else {
            item.style.display = 'none';
          }
        });
      });
    });
  });
</script>

<?php include_once 'footer.php'; // NOSONAR ?>
