<?php
require_once 'admin/config.php'; // NOSONAR
include_once 'header.php'; // NOSONAR
include_once 'sidepanel.php'; // NOSONAR
?>
<div class="site-content">
  <!--=================================
         Page Header -->
  <div class="inner-header bg-holder" style="background-image: url(<?= $site_root ?>/images/banner/inner-header/page-header-01.jpg);">
    <div class="container">
      <div class="row  justify-content-center">
        <div class="col-md-12 text-center">
          <h1 class="title">Blog</h1>
          <p>When asked the question</p>
        </div>
      </div>
    </div>
  </div>

  <div class="content-wrapper">

    <!--=================================
          Blog -->
    <section class="space-ptb ellipse-top ellipse-bottom">
      <div class="container">
        <div class="row justify-content-start">
          <div class="col-lg-12">
            <div class="row mb-5">
              <div class="col-12 text-center">
                <style>
                  .blog-filter-btn {
                    background: transparent;
                    border: 2px solid #3366ff;
                    color: #fff;
                    padding: 8px 25px;
                    margin: 5px;
                    border-radius: 50px;
                    cursor: pointer;
                    transition: all 0.3s ease;
                    text-decoration: none;
                    display: inline-block;
                    font-size: 14px;
                    font-weight: 500;
                  }
                  .blog-filter-btn:hover, .blog-filter-btn.active {
                    background: #3366ff !important;
                    border-color: #3366ff !important;
                    color: #fff !important;
                  }
                  .post-title-small {
                    font-size: 18px !important;
                    margin-bottom: 15px !important;
                  }
                </style>
                <a href="<?= $site_root ?>/blog"
          class="blog-filter-btn <?= !isset($_GET['cat']) ? 'active' : '' ?>">
   All
</a>
                <?php
                try {
                  $cats = $pdo->query("SELECT name FROM blog_categories ORDER BY name ASC")->fetchAll(PDO::FETCH_COLUMN);
                  foreach ($cats as $cat) {
                    $isActive = (isset($_GET['cat']) && rawurldecode($_GET['cat']) === $cat) ? 'active' : '';
                    echo '<a href="' . $site_root . '/blog/category/' . rawurlencode($cat) . '" class="blog-filter-btn ' . $isActive . '">' . htmlspecialchars($cat) . '</a>';
                  }
                } catch (Exception $e) { /* silent */ }
                ?>
              </div>
            </div>

            <div class="blog-items grid-wrapper grid-xl-4 grid-lg-3 grid-md-2 grid-sm-1">
              <?php
              try {
                  $cat_filter = isset($_GET['cat']) ? rawurldecode($_GET['cat']) : null;
                  
                  if ($cat_filter) {
                      $stmt = $pdo->prepare("SELECT * FROM blogs WHERE category = ? ORDER BY id DESC");
                      $stmt->execute([$cat_filter]);
                  } else {
                      $stmt = $pdo->query("SELECT * FROM blogs ORDER BY id DESC");
                  }
                  
                  $has_blogs = false;
                  while ($row = $stmt->fetch()) {
                    $has_blogs = true;
                    $id = $row['id'];
                    $title = htmlspecialchars($row['title']);
                    $image = htmlspecialchars($row['image'] ?? 'images/blog/01.jpg');
                    $image = $image ?: 'images/blog/01.jpg'; // default
                    ?>
                    <div class="blog-post-wrapper blog-style-1">
                      <div class="blog-post-info">
                        <div class="post-meta">
                          <div class="post-meta-date"><i class="fas fa-heart text-danger"></i> <?= (int) $row['likes'] ?> Likes
                          </div>
                        </div>
                        <h5 class="post-title post-title-small"><a href="<?= $site_root ?>/blog/post/<?= urlencode($row['slug'] ?? '') ?>" aria-label="Read blog post: <?= $title ?: 'Untitled' ?>"><?= $title ?: 'Untitled' ?></a></h5>
                      </div>
                      <div class="blog-post-img" style="background: #000;">
                        <?php $image_src = strpos($image, 'http') === 0 ? $image : $site_root . '/' . ltrim($image, '/'); ?>
                        <img class="img-fluid w-100" src="<?= htmlspecialchars($image_src) ?>" alt="<?= $title ?: 'Blog post thumbnail' ?>"
                          style="object-fit:cover; height:200px;" />
                      </div>
                      <div class="blog-action-info">
                        <h5 class="post-category"><a href="<?= $site_root ?>/blog/post/<?= urlencode($row['slug'] ?? '') ?>">Read More</a></h5>
                        <div class="post-link">
                          <a class="btn-arrow" href="<?= $site_root ?>/blog/post/<?= urlencode($row['slug'] ?? '') ?>" aria-label="Read more about <?= $title ?: 'this blog post' ?>"><svg width="17" height="16"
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
                  
                  if (!$has_blogs) {
                    echo "<div class='col-12 text-center py-5'><div class='alert alert-dark' style='background: #111; border: 1px solid #333; color: #888;'>No blogs found in this category.</div></div>";
                  }
              } catch (Exception $e) {
                echo "<p>Error loading blogs.</p>";
              }
              ?>

            </div>
          </div>
        </div>
      </div>
    </section>
    <!--=================================
          Blog -->

  </div>
</div>

<?php include_once 'footer.php'; // NOSONAR ?>
