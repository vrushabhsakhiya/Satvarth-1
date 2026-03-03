<?php
require_once 'admin/config.php'; // NOSONAR
include_once 'header.php'; // NOSONAR
include_once 'sidepanel.php'; // NOSONAR
?>


<div class="site-content">
  <!--=================================
        Page Header -->
  <div class="inner-header bg-holder"
    style="background-image: url('<?= $site_root ?>/images/banner/inner-header/page-header-01.jpg'); position: relative; min-height: 450px; display: flex; align-items: center; padding-top: 100px;">
    <div class="header-overlay"
      style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 1;">
    </div>
    <div class="container" style="position: relative; z-index: 2;">
      <div class="row justify-content-center">
        <div class="col-md-12 text-center">
          <h1 class="title service-page-title" style="text-shadow: 0 4px 15px rgba(0,0,0,0.6); margin-bottom: 20px;">
            Services We Provided</h1>
          <p class="service-page-desc"
            style="color: #fff; max-width: 800px; margin: 0 auto 30px; opacity: 0.9; line-height: 1.6;">Award-winning
            website design & creative digital agency services</p>
          <a href="#products" class="btn-pill-gradient">
            <span>View Our Products</span>
            <i class="fas fa-arrow-right"></i>
          </a>
        </div>
      </div>
    </div>
  </div>

  <style>
    @media (max-width: 768px) {
      .service-page-title {
        font-size: 2.5rem !important;
      }

      .service-page-desc {
        font-size: 1rem !important;
      }
    }

    @media (min-width: 769px) {
      .service-page-title {
        font-size: 4.5rem !important;
      }

      .service-page-desc {
        font-size: 1.3rem !important;
      }
    }

    .btn-pill-gradient {
      display: inline-flex;
      align-items: center;
      padding: 15px 40px;
      background: linear-gradient(90deg, #77BEFF 0%, #3663D8 100%);
      color: #fff !important;
      border-radius: 50px;
      font-weight: 700;
      text-decoration: none !important;
      transition: all 0.4s ease;
      box-shadow: 0 10px 30px rgba(54, 99, 216, 0.3);
      gap: 15px;
      border: none;
      cursor: pointer;
    }

    .btn-pill-gradient:hover {
      transform: translateY(-5px);
      box-shadow: 0 15px 40px rgba(54, 99, 216, 0.5);
      background: linear-gradient(90deg, #3663D8 0%, #77BEFF 100%);
    }

    .btn-pill-gradient i {
      font-size: 18px;
      transition: transform 0.3s ease;
    }

    .btn-pill-gradient:hover i {
      transform: translateX(5px);
    }

    .product-card {
      position: relative;
      border-radius: 20px;
      overflow: hidden;
      box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
      transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
      cursor: pointer;
      display: block;
      text-decoration: none !important;
      background: #111111;
      border: 1px solid rgba(255, 255, 255, 0.05);
    }

    .product-card:hover {
      transform: translateY(-12px);
      box-shadow: 0 20px 50px rgba(119, 190, 255, 0.15);
      border-color: rgba(119, 190, 255, 0.3);
    }

    .product-img {
      height: 200px;
      width: 100%;
      object-fit: cover;
      transition: transform 0.6s ease;
    }

    .product-card:hover .product-img {
      transform: scale(1.1);
    }

    .product-img-wrapper {
      position: relative;
      overflow: hidden;
    }

    .product-badge {
      position: absolute;
      top: 20px;
      right: 20px;
      background: linear-gradient(130deg, #3663D8 0%, #77BEFF 100%);
      color: #fff;
      padding: 6px 16px;
      border-radius: 30px;
      font-size: 12px;
      font-weight: 700;
      z-index: 2;
      text-transform: uppercase;
      letter-spacing: 1px;
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
    }

    .product-content {
      padding: 20px;
      background: #111111;
      position: relative;
    }

    .product-content::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 2px;
      background: linear-gradient(90deg, transparent, #77BEFF, transparent);
      opacity: 0.3;
    }

    .product-title {
      color: #ffffff;
      font-weight: 700;
      font-size: 1.25rem;
      margin-bottom: 10px;
      transition: color 0.3s ease;
    }

    .product-card:hover .product-title {
      color: #77BEFF;
    }

    .product-desc {
      color: #b0b0b0;
      font-size: 14px;
      line-height: 1.6;
      margin-bottom: 0;
    }

    .product-footer {
      padding: 0 20px 20px;
      background: #111111;
      display: flex;
      align-items: center;
      color: #77BEFF;
      font-weight: 600;
      font-size: 14px;
      gap: 10px;
    }

    .product-footer i {
      transition: transform 0.3s ease;
    }

    .product-card:hover .product-footer i {
      transform: translateX(8px);
    }

    /* Custom styles for services section */
    .service-wrapper.service-style-1 {
      background: #0a0a0a !important;
      border: 1px solid rgba(255, 255, 255, 0.03) !important;
    }

    .service-wrapper.service-style-1:hover {
      border-color: #77BEFF !important;
    }

    .service-icon i {
      background: linear-gradient(130deg, #3663D8 0%, #77BEFF 100%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
    }
  </style>

  <div class="content-wrapper">

    <!--=================================
          Services -->
    <?php
    $stmt_check = $pdo->query("SELECT COUNT(*) FROM services");
    $has_services = $stmt_check->fetchColumn() > 0;
    if ($has_services):
      ?>

      <section class="space-pt ellipse-bottom">
        <div class="container">
          <div class="row justify-content-start">

            <div class="col-lg-12">
              <div class="col-12 text-center">
                <h2 class="title">Our Services</h2>
                <p>Explore the successful Services and platforms we've brought to life.</p>
              </div><br>
              <div class="services grid-wrapper grid-xl-4 grid-lg-3 grid-md-2 grid-sm-1">

                <?php
                // Connect to DB
                try {
                  $stmt = $pdo->query("SELECT * FROM services ORDER BY id DESC");
                  while ($row = $stmt->fetch()) {
                    $safe_title = htmlspecialchars($row['title']);
                    $safe_desc = htmlspecialchars($row['short_description']);
                    $safe_icon = htmlspecialchars($row['icon']);
                    // We use font-awesome icons or fallback logic since the original used SVGs.
                    // We'll inject a font-awesome icon instead of the SVG for dynamic ones.
                    ?>
                    <div class="service-wrapper service-style-1">
                      <div class="service-inner">
                        <div class="service-icon" style="font-size: 3rem; margin-bottom:15px; display:inline-block;">
                          <i class="fas <?= $safe_icon ?>"></i>
                        </div>
                        <div class="service-content">
                          <h5 class="service-title"><?= $safe_title ?></h5>
                          <p><?= $safe_desc ?></p>
                          <div class="service-links">
                            <a class="btn-arrow" href="service/<?= urlencode($row['slug'] ?? '') ?>"><svg width="17" height="16" viewBox="0 0 17 16" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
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
                    </div>
                    <?php
                  }
                } catch (Exception $e) {
                  echo "<p>Error loading services: " . $e->getMessage() . "</p>";
                }
                ?>


              </div>
            </div>
          </div>
        </div>
      </section>
    <?php endif; ?>
    <!--=================================
          Products Section -->
    <section id="products" class="space-medium-ptb bg-dark">
      <div class="container">
        <div class="row mb-5">
          <div class="col-12 text-center">
            <h2 class="title">Our Products</h2>
            <p>Explore the successful products and platforms we've brought to life.</p>
          </div>
        </div>
        <div class="row">
          <?php
          try {
            $stmt_products = $pdo->query("SELECT * FROM case_studies WHERE is_product = 1 ORDER BY id DESC");
            $products = $stmt_products->fetchAll();

            if (count($products) > 0) {
              foreach ($products as $prod) {
                // Determine link logic
                $href = (!empty($prod['link']) && $prod['link'] != '#') ? htmlspecialchars($prod['link']) : 'javascript:void(0)';
                $target = (!empty($prod['link']) && $prod['link'] != '#') ? 'target="_blank"' : '';
                ?>
                <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
                  <a href="<?= $href ?>" <?= $target ?> class="product-card">
                    <div class="product-img-wrapper">
                      <span class="product-badge"><?= htmlspecialchars($prod['category']) ?></span>
                      <img src="<?= htmlspecialchars($prod['image']) ?>" class="product-img"
                        alt="<?= htmlspecialchars($prod['title']) ?>">
                    </div>
                    <div class="product-content">
                      <h4 class="product-title"><?= htmlspecialchars($prod['title']) ?></h4>
                      <p class="product-desc"><?= htmlspecialchars(substr($prod['description'], 0, 100)) ?>...</p>
                    </div>
                    <?php if (!empty($prod['link']) && $prod['link'] != '#'): ?>
                      <div class="product-footer">
                        Explore Live Product <i class="fas fa-arrow-right"></i>
                      </div>
                    <?php endif; ?>
                  </a>
                </div>
                <?php
              }
            } else {
              echo "<p class='text-center w-100 text-muted'>No products currently featured.</p>";
            }
          } catch (Exception $e) {
            echo "<p>Error loading products: " . $e->getMessage() . "</p>";
          }
          ?>
        </div>
      </div>
    </section>
    <!--=================================
          Products Section -->

  </div>
</div>
<?php include_once 'footer.php'; // NOSONAR ?>
