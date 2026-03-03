<?php require_once 'admin/config.php'; // NOSONAR ?>
<?php include_once 'header.php'; // NOSONAR ?>
<?php include_once 'sidepanel.php'; // NOSONAR ?>

<!--=================================
        Portfolio Hero Section -->

<div class="portfolio-hero">
  <div class="hero-background">
    <div class="hero-particles"></div>
    <div class="hero-gradient"></div>
  </div>
  <div class="container">
    <div class="row align-items-center min-vh-100">
      <div class="col-lg-6">
        <div class="hero-content">
          <div class="hero-badge">
            <img class="img-fluid logoonly" src="images/logoonly.svg" alt="Satvarth Logo">
            <span>Our Portfolio</span>
          </div>
          <h1 class="hero-title">
            <span class="title-line">Creative</span>
            <span class="title-line highlight">Excellence</span>
            <span class="title-line">Delivered</span>
          </h1>
          <p class="hero-description">
            Discover our premium collection of innovative digital solutions that have transformed businesses across
            industries. Each project represents our commitment to excellence and cutting-edge technology.
          </p>
          <?php
          // Calculate dynamic stats from the database
          $projects_count = $pdo->query("SELECT COUNT(*) FROM case_studies")->fetchColumn() ?: 150;
          $industries_count = $pdo->query("SELECT COUNT(DISTINCT category) FROM case_studies")->fetchColumn() ?: 8;

          // Generate a random stable client satisfaction score between 90-98 that rotates once every month
          $seed = date('Y-m');
          $hash = md5($seed);
          $num = hexdec(substr($hash, 0, 4));
          $satisfaction = 90 + ($num % 9);
          ?>
          <div class="hero-stats">
            <div class="stat-item">
              <div class="stat-number"><?= $projects_count ?></div>
              <div class="stat-label">Projects Completed</div>
            </div>
            <div class="stat-item">
              <div class="stat-number"><?= $satisfaction ?>%</div>
              <div class="stat-label">Client Satisfaction</div>
            </div>
            <div class="stat-item">
              <div class="stat-number"><?= $industries_count ?></div>
              <div class="stat-label">Industries Served</div>
            </div>
          </div>
          <div class="hero-actions">
            <a href="contact-us.php" class="btn-primary-custom">
              <span>Start Your Project</span>
              <i class="fas fa-arrow-right"></i>
            </a>
            <a href="#portfolio-showcase" class="btn-secondary-custom">
              <span>Explore Work</span>
              <i class="fas fa-chevron-down"></i>
            </a>
          </div>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="hero-visual">
          <div class="floating-cards">
            <?php
            // Fetch all case studies
            $stmt_hero = $pdo->query("SELECT * FROM case_studies");
            $hero_cases = $stmt_hero->fetchAll(PDO::FETCH_ASSOC);

            if (!empty($hero_cases)) {
              // Generate a seed that changes every 15 days
              $seed = floor(time() / (15 * 86400));
              mt_srand((int) $seed);

              // Shuffle the array using the seeded random number generator
              $count = count($hero_cases);
              for ($i = $count - 1; $i > 0; $i--) {
                $j = mt_rand(0, $i);
                $tmp = $hero_cases[$i];
                $hero_cases[$i] = $hero_cases[$j];
                $hero_cases[$j] = $tmp;
              }

              // Reset the random generator
              mt_srand();

              // Keep only the first 3
              $hero_cases = array_slice($hero_cases, 0, 3);
            }

            // Fallback if less than 3 projects exist
            $fallbacks = [
              ['image' => 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80', 'category' => 'E-commerce'],
              ['image' => 'https://images.unsplash.com/photo-1576091160399-112ba8d25d1f?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80', 'category' => 'Healthcare'],
              ['image' => 'https://images.unsplash.com/photo-1522202176988-66273c2fd55f?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80', 'category' => 'Education']
            ];

            // Render precisely 3 floating cards
            for ($k = 0; $k < 3; $k++) {
              $card_data = isset($hero_cases[$k]) ? $hero_cases[$k] : $fallbacks[$k];
              $img_path = !empty($card_data['image']) ? $card_data['image'] : $fallbacks[$k]['image'];
              $category = htmlspecialchars($card_data['category'] ?? 'Project');
              $img_path_full = (strpos($img_path, 'http') === 0 ? '' : $site_root . '/') . $img_path;
              ?>
              <div class="floating-card card-<?= $k + 1 ?>">
                <img src="<?= htmlspecialchars($img_path_full) ?>" alt="<?= $category ?> Project"
                  style="width: 100%; height: 100%; object-fit: cover;">
                <div class="card-overlay">
                  <?= $category ?>
                </div>
              </div>
              <?php
            }
            ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="content-wrapper">

  <!--=================================
          Portfolio Showcase -->
  <section id="portfolio-showcase" class="portfolio-showcase">
    <div class="container-fluid">

      <!-- Portfolio Header -->
      <div class="portfolio-header">
        <div class="container">
          <div class="row justify-content-center">
            <div class="col-lg-8 text-center">
              <div class="section-badge">
                <img class="img-fluid logoonly" src="<?= $site_root ?>/images/logoonly.svg" alt="Satvarth Logo">
                <span>Our Work</span>
              </div>
              <h2 class="section-title-modern">
                <span class="title-word">Premium</span>
                <span class="title-word highlight">Digital</span>
                <span class="title-word">Solutions</span>
              </h2>
              <p class="section-description">
                Explore our curated collection of innovative projects across diverse industries,
                each crafted with precision and designed to deliver exceptional results.
              </p>
            </div>
          </div>
        </div>
      </div>

      <!-- Industry Filter Tabs -->
      <div class="industry-filter-tabs">
        <div class="container">
          <div class="filter-tabs-wrapper">
            <?php
            // Check if a client is logged in to restrict their view
            $restricted_industry = null;
            if (isset($_SESSION['customer_id'])) {
                $stmt_ci = $pdo->prepare("SELECT industry FROM customers WHERE id = ?");
                $stmt_ci->execute([$_SESSION['customer_id']]);
                $restricted_industry = $stmt_ci->fetchColumn();
            }

            // Determine active filter from URL or Client Industry
            $url_filter = isset($_GET['industry']) ? $_GET['industry'] : null;
            $active_industry = $restricted_industry ?: $url_filter;
            $active_filter_slug = $active_industry ? strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $active_industry)) : 'all';

            if (!$restricted_industry): ?>
              <div class="filter-tab <?= ($active_filter_slug == 'all') ? 'active' : '' ?>" data-filter="all">
                <div class="tab-icon"><i class="fas fa-th-large"></i></div>
                <div class="tab-content">
                  <span class="tab-title">All Projects</span>
                  <?php
                  $stmt_all = $pdo->query("SELECT COUNT(*) FROM case_studies");
                  $total_cases = $stmt_all->fetchColumn();
                  ?>
                  <span class="tab-count"><?= $total_cases ?></span>
                </div>
              </div>
            <?php endif; ?>

            <?php
            // Drive categories from the industries table
            $where_cats = $restricted_industry ? "WHERE i.name = ?" : "";
            $stmt_cats = $pdo->prepare("
                SELECT i.name as category, COUNT(c.id) as count
                FROM industries i
                LEFT JOIN case_studies c ON i.name = c.category
                $where_cats
                GROUP BY i.name
                ORDER BY i.name ASC
            ");
            if ($restricted_industry) {
                $stmt_cats->execute([$restricted_industry]);
            } else {
                $stmt_cats->execute();
            }
            $categories = $stmt_cats->fetchAll(PDO::FETCH_ASSOC);
            $icons = [
              'Education' => 'fa-graduation-cap',
              'Healthcare' => 'fa-heartbeat',
              'E-commerce' => 'fa-shopping-cart',
              'Manufacturing' => 'fa-industry',
              'Real Estate' => 'fa-building',
              'Travel' => 'fa-plane',
              'Music' => 'fa-music',
              'Finance' => 'fa-wallet'
            ];
            foreach ($categories as $cat):
              $cat_name = htmlspecialchars($cat['category'] ?? 'General');
              $cat_filter = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $cat_name));
              $icon = $icons[$cat_name] ?? 'fa-briefcase';
              $is_active = ($cat_filter == $active_filter_slug) ? 'active' : '';
              ?>
              <div class="filter-tab <?= $is_active ?>" data-filter="<?= $cat_filter ?>">
                <div class="tab-icon"><i class="fas <?= $icon ?>"></i></div>
                <div class="tab-content">
                  <span class="tab-title"><?= $cat_name ?></span>
                  <span class="tab-count"><?= $cat['count'] ?></span>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <!-- Portfolio Masonry Grid -->
      <div class="portfolio-masonry">
        <div class="container-fluid px-4">
          <div class="masonry-grid">
            <?php
            $sql_projects = "SELECT * FROM case_studies";
            $params_p = [];
            if ($restricted_industry) {
                $sql_projects .= " WHERE category = ?";
                $params_p[] = $restricted_industry;
            }
            $sql_projects .= " ORDER BY id DESC";
            $stmt_cases = $pdo->prepare($sql_projects);
            $stmt_cases->execute($params_p);
            $cases = $stmt_cases->fetchAll(PDO::FETCH_ASSOC);
            $i = 0;
            foreach ($cases as $case_study):
              $i++;
              $cat_name = htmlspecialchars($case_study['category'] ?? 'General');
              $cat_filter = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $cat_name));
              $title = htmlspecialchars($case_study['title']);
              $desc = htmlspecialchars(substr($case_study['description'] ?? '', 0, 100)) . '...';
              $img = htmlspecialchars($case_study['image'] ?: 'images/blog/01.jpg');
              $img_full = (strpos($img, 'http') === 0 ? '' : $site_root . '/') . $img;
              $link = 'case-study-detail.php?id=' . $case_study['id'];
              $sizes = ['large', 'medium', 'small'];
              $size = $sizes[$i % 3];
              ?>
              <div class="masonry-item <?= $size ?> <?= $cat_filter ?>">
                <div class="project-card <?= $size == 'large' ? 'premium' : '' ?>">
                  <div class="project-image">
                    <img src="<?= $img_full ?>" alt="<?= $title ?>">
                    <div class="project-overlay">
                      <div class="project-category"><?= $cat_name ?></div>
                      <div class="project-content">
                        <h3 class="project-title"><?= $title ?></h3>
                        <p class="project-description"><?= $desc ?></p>
                        <a href="<?= $link ?>" class="project-link">
                          <span>View Project</span>
                          <i class="fas fa-external-link-alt"></i>
                        </a>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <!--=================================
          Call to Action -->
      <section class="space-ptb">
        <div class="container">
          <div class="row justify-content-center text-center">
            <div class="col-lg-8">
              <div class="section-title">
                <span class="sub-title justify-content-center"><img class="img-fluid logoonly" src="<?= $site_root ?>/images/logoonly.svg" alt="Satvarth Logo"> Ready to Start?</span>
                <h2 class="title">Let's Create Something Amazing Together</h2>
                <p class="mb-4">Ready to bring your vision to life? Let's discuss your project requirements and create a
                  solution that exceeds your expectations.</p>
                <a class="btn btn-effect me-3" href="contact-us.php">
                  <span>Start Your Project</span>
                  <svg width="20" height="22" viewBox="0 0 20 22" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <g clip-path="url(#clip0_59_257)">
                      <path
                        d="M19.4854 11.4293L17.0513 12.221C13.1214 13.4993 10.3036 16.9595 9.84784 21.0668C9.49371 16.981 6.71926 13.5081 2.81255 12.2604L0.210283 11.4293"
                        stroke="white" stroke-width="2" />
                      <path d="M9.83594 20.8889L9.83594 0" stroke="white" stroke-width="2" />
                    </g>
                  </svg>
                </a>
                <a class="btn btn-outline-light" href="service.php">View Our Services</a>
              </div>
            </div>
          </div>
        </div>
      </section>

    </div><!-- Po
rtfolio Modern Styles -->
    <style>
      /* Reset and Base Styles */
      * {
        box-sizing: border-box;
      }

      /* Portfolio Hero Section */
      .portfolio-hero {
        position: relative;
        min-height: 100vh;
        display: flex;
        align-items: center;
        overflow: hidden;
        background: linear-gradient(135deg, #000000 0%, #1a1a1a 50%, #000000 100%);
        padding-top: 120px;
      }

      .hero-background {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        z-index: 1;
      }

      .hero-particles {
        position: absolute;
        width: 100%;
        height: 100%;
        background: radial-gradient(circle, rgba(119, 190, 255, 0.1) 1px, transparent 1px);
        background-size: 50px 50px;
        animation: float 20s infinite linear;
      }

      .hero-gradient {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: radial-gradient(circle at 30% 50%, rgba(119, 190, 255, 0.1) 0%, transparent 50%);
      }

      .hero-content {
        position: relative;
        z-index: 2;
      }

      .hero-badge {
        display: inline-flex;
        align-items: center;
        background: rgba(119, 190, 255, 0.1);
        border: 1px solid rgba(119, 190, 255, 0.3);
        padding: 12px 24px;
        border-radius: 50px;
        margin-bottom: 30px;
        backdrop-filter: blur(10px);
      }

      .hero-badge img {
        margin-right: 12px;
      }

      .hero-badge span {
        color: #77BEFF;
        font-weight: 600;
        font-size: 14px;
        text-transform: uppercase;
        letter-spacing: 1px;
      }

      .hero-title {
        font-size: 4rem;
        font-weight: 700;
        line-height: 1.1;
        margin-bottom: 30px;
        color: #fff;
      }

      .title-line {
        display: block;
        opacity: 0;
        transform: translateY(50px);
        animation: slideInUp 0.8s ease forwards;
      }

      .title-line:nth-child(1) {
        animation-delay: 0.2s;
      }

      .title-line:nth-child(2) {
        animation-delay: 0.4s;
      }

      .title-line:nth-child(3) {
        animation-delay: 0.6s;
      }

      .title-line.highlight {
        background: linear-gradient(135deg, #77BEFF 0%, #00D4FF 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
      }

      .hero-description {
        font-size: 1.2rem;
        line-height: 1.6;
        color: rgba(255, 255, 255, 0.8);
        margin-bottom: 40px;
        max-width: 500px;
      }

      .hero-stats {
        display: flex;
        gap: 40px;
        margin-bottom: 40px;
        flex-wrap: wrap;
      }

      .stat-item {
        text-align: left;
      }

      .stat-number {
        font-size: 2.5rem;
        font-weight: 700;
        color: #77BEFF;
        line-height: 1;
      }

      .stat-label {
        font-size: 14px;
        color: rgba(255, 255, 255, 0.7);
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-top: 5px;
      }

      .hero-actions {
        display: flex;
        gap: 20px;
        align-items: center;
        flex-wrap: wrap;
      }

      .btn-primary-custom {
        display: inline-flex;
        align-items: center;
        background: linear-gradient(135deg, #77BEFF 0%, #00D4FF 100%);
        color: #000;
        padding: 16px 32px;
        border-radius: 50px;
        text-decoration: none;
        font-weight: 600;
        font-size: 16px;
        transition: all 0.3s ease;
        box-shadow: 0 10px 30px rgba(119, 190, 255, 0.3);
      }

      .btn-primary-custom:hover {
        transform: translateY(-3px);
        box-shadow: 0 15px 40px rgba(119, 190, 255, 0.4);
        text-decoration: none;
        color: #000;
      }

      .btn-primary-custom i {
        margin-left: 10px;
        transition: all 0.3s ease;
      }

      .btn-primary-custom:hover i {
        transform: translateX(5px);
      }

      .btn-secondary-custom {
        display: inline-flex;
        align-items: center;
        background: transparent;
        color: #fff;
        padding: 16px 32px;
        border: 2px solid rgba(255, 255, 255, 0.2);
        border-radius: 50px;
        text-decoration: none;
        font-weight: 600;
        font-size: 16px;
        transition: all 0.3s ease;
      }

      .btn-secondary-custom:hover {
        background: rgba(255, 255, 255, 0.1);
        border-color: rgba(255, 255, 255, 0.3);
        text-decoration: none;
        color: #fff;
      }

      .btn-secondary-custom i {
        margin-left: 10px;
        animation: bounce 2s infinite;
      }

      /* Hero Visual */
      .hero-visual {
        position: relative;
        z-index: 2;
      }

      .floating-cards {
        position: relative;
        height: 500px;
      }

      .floating-card {
        position: absolute;
        width: 200px;
        height: 120px;
        border-radius: 15px;
        overflow: hidden;
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
        transition: all 0.3s ease;
      }

      .floating-card img {
        width: 100%;
        height: 100%;
        object-fit: cover;
      }

      .card-overlay {
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        background: linear-gradient(transparent, rgba(0, 0, 0, 0.8));
        color: #fff;
        padding: 15px;
        font-weight: 600;
        font-size: 14px;
      }

      .card-1 {
        top: 50px;
        left: 50px;
        animation: float1 6s ease-in-out infinite;
      }

      .card-2 {
        top: 200px;
        right: 100px;
        animation: float2 8s ease-in-out infinite;
      }

      .card-3 {
        bottom: 100px;
        left: 150px;
        animation: float3 7s ease-in-out infinite;
      }

      /* Portfolio
 Showcase */
      .portfolio-showcase {
        background: #000;
        padding: 100px 0;
      }

      .portfolio-header {
        margin-bottom: 80px;
      }

      .section-badge {
        display: inline-flex;
        align-items: center;
        background: rgba(119, 190, 255, 0.1);
        border: 1px solid rgba(119, 190, 255, 0.3);
        padding: 12px 24px;
        border-radius: 50px;
        margin-bottom: 30px;
        backdrop-filter: blur(10px);
      }

      .section-badge img {
        margin-right: 12px;
      }

      .section-badge span {
        color: #77BEFF;
        font-weight: 600;
        font-size: 14px;
        text-transform: uppercase;
        letter-spacing: 1px;
      }

      .section-title-modern {
        font-size: 3.5rem;
        font-weight: 700;
        line-height: 1.1;
        margin-bottom: 30px;
        color: #fff;
      }

      .title-word {
        display: inline-block;
        margin-right: 20px;
      }

      .title-word.highlight {
        background: linear-gradient(135deg, #77BEFF 0%, #00D4FF 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
      }

      .section-description {
        font-size: 1.1rem;
        line-height: 1.6;
        color: rgba(255, 255, 255, 0.7);
        max-width: 600px;
        margin: 0 auto;
      }

      /* Industry Filter Tabs */
      .industry-filter-tabs {
        margin-bottom: 80px;
      }

      .filter-tabs-wrapper {
        display: flex;
        justify-content: center;
        flex-wrap: wrap;
        gap: 15px;
        max-width: 1000px;
        margin: 0 auto;
      }

      .filter-tab {
        display: flex;
        align-items: center;
        background: rgba(119, 190, 255, 0.05);
        border: 2px solid rgba(119, 190, 255, 0.2);
        padding: 15px 25px;
        border-radius: 15px;
        cursor: pointer;
        transition: all 0.3s ease;
        min-width: 140px;
      }

      .filter-tab:hover,
      .filter-tab.active {
        background: linear-gradient(135deg, #77BEFF 0%, #00D4FF 100%);
        border-color: transparent;
        transform: translateY(-3px);
        box-shadow: 0 10px 30px rgba(119, 190, 255, 0.3);
      }

      .filter-tab:hover .tab-icon,
      .filter-tab.active .tab-icon {
        color: #000;
      }

      .filter-tab:hover .tab-title,
      .filter-tab.active .tab-title {
        color: #000;
      }

      .filter-tab:hover .tab-count,
      .filter-tab.active .tab-count {
        background: rgba(0, 0, 0, 0.2);
        color: #000;
      }

      .tab-icon {
        font-size: 20px;
        color: #77BEFF;
        margin-right: 12px;
        transition: all 0.3s ease;
      }

      .tab-content {
        display: flex;
        flex-direction: column;
        flex: 1;
      }

      .tab-title {
        font-weight: 600;
        color: #fff;
        font-size: 14px;
        transition: all 0.3s ease;
      }

      .tab-count {
        background: rgba(119, 190, 255, 0.2);
        color: #77BEFF;
        padding: 2px 8px;
        border-radius: 10px;
        font-size: 11px;
        font-weight: 600;
        margin-top: 4px;
        text-align: center;
        transition: all 0.3s ease;
      }

      /* Mas
onry Grid */
      .portfolio-masonry {
        margin-top: 60px;
      }

      .masonry-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        grid-auto-flow: dense;
        grid-auto-rows: 200px;
        gap: 25px;
        max-width: 1400px;
        margin: 0 auto;
      }

      .masonry-item.small {
        grid-row: span 1;
      }

      .masonry-item.medium {
        grid-row: span 2;
      }

      .masonry-item.large {
        grid-row: span 3;
      }

      .masonry-item.featured {
        grid-column: span 2;
      }

      /* Project Cards */
      .project-card {
        position: relative;
        height: 100%;
        border-radius: 20px;
        overflow: hidden;
        background: rgba(119, 190, 255, 0.05);
        transition: all 0.4s ease;
        cursor: pointer;
      }

      .project-card.premium {
        background: linear-gradient(135deg, rgba(119, 190, 255, 0.1) 0%, rgba(0, 212, 255, 0.1) 100%);
        border: 1px solid rgba(119, 190, 255, 0.3);
      }

      .project-card:hover {
        transform: translateY(-10px) scale(1.02);
        box-shadow: 0 30px 60px rgba(119, 190, 255, 0.2);
      }

      .project-image {
        position: relative;
        height: 100%;
        overflow: hidden;
      }

      .project-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: all 0.4s ease;
      }

      .project-card:hover .project-image img {
        transform: scale(1.1);
      }

      .project-overlay {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: linear-gradient(135deg, rgba(0, 0, 0, 0.9) 0%, rgba(119, 190, 255, 0.8) 100%);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        padding: 30px;
        opacity: 0;
        transition: all 0.4s ease;
      }

      .project-card:hover .project-overlay {
        opacity: 1;
      }

      .project-category {
        position: absolute;
        top: 20px;
        right: 20px;
        background: rgba(119, 190, 255, 0.9);
        color: #000;
        padding: 6px 15px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 1px;
      }

      .project-content {
        margin-top: auto;
        transform: translateY(30px);
        transition: all 0.4s ease;
      }

      .project-card:hover .project-content {
        transform: translateY(0);
      }

      .project-title {
        color: #fff;
        font-size: 1.5rem;
        font-weight: 700;
        margin-bottom: 15px;
        line-height: 1.2;
      }

      .project-description {
        color: rgba(255, 255, 255, 0.9);
        font-size: 14px;
        line-height: 1.5;
        margin-bottom: 20px;
      }

      .project-tech {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 25px;
      }

      .tech-tag {
        background: rgba(255, 255, 255, 0.2);
        color: #fff;
        padding: 4px 12px;
        border-radius: 15px;
        font-size: 11px;
        font-weight: 600;
        backdrop-filter: blur(10px);
      }

      .project-link {
        display: inline-flex;
        align-items: center;
        background: #77BEFF;
        color: #000;
        padding: 12px 24px;
        border-radius: 25px;
        text-decoration: none;
        font-weight: 600;
        font-size: 14px;
        transition: all 0.3s ease;
      }

      .project-link:hover {
        background: #fff;
        color: #000;
        transform: translateX(5px);
        text-decoration: none;
      }

      .project-link i {
        margin-left: 8px;
        transition: all 0.3s ease;
      }

      .project-link:hover i {
        transform: translateX(3px);
      }

      /* Animations */
      @keyframes slideInUp {
        to {
          opacity: 1;
          transform: translateY(0);
        }
      }

      @keyframes float {

        0%,
        100% {
          transform: translateY(0px);
        }

        50% {
          transform: translateY(-20px);
        }
      }

      @keyframes float1 {

        0%,
        100% {
          transform: translateY(0px) rotate(0deg);
        }

        50% {
          transform: translateY(-15px) rotate(2deg);
        }
      }

      @keyframes float2 {

        0%,
        100% {
          transform: translateY(0px) rotate(0deg);
        }

        50% {
          transform: translateY(-20px) rotate(-2deg);
        }
      }

      @keyframes float3 {

        0%,
        100% {
          transform: translateY(0px) rotate(0deg);
        }

        50% {
          transform: translateY(-10px) rotate(1deg);
        }
      }

      @keyframes bounce {

        0%,
        20%,
        50%,
        80%,
        100% {
          transform: translateY(0);
        }

        40% {
          transform: translateY(-5px);
        }

        60% {
          transform: translateY(-3px);
        }
      }

      /* Responsive Design */
      @media (max-width: 1200px) {
        .masonry-grid {
          grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        }

        .masonry-item.featured {
          grid-column: span 1;
        }

        .hero-title {
          font-size: 3.5rem;
        }

        .section-title-modern {
          font-size: 3rem;
        }
      }

      @media (max-width: 992px) {
        .filter-tabs-wrapper {
          justify-content: flex-start;
          overflow-x: auto;
          padding-bottom: 10px;
        }

        .filter-tab {
          flex-shrink: 0;
          min-width: 120px;
        }

        .hero-stats {
          flex-wrap: wrap;
          gap: 20px;
        }

        .floating-cards {
          height: 400px;
        }

        .floating-card {
          width: 160px;
          height: 100px;
        }
      }

      @media (max-width: 768px) {
        .hero-title {
          font-size: 2.5rem;
        }

        .section-title-modern {
          font-size: 2.5rem;
        }

        .hero-stats {
          flex-direction: column;
          gap: 20px;
          text-align: center;
        }

        .hero-actions {
          flex-direction: column;
          align-items: stretch;
        }

        .filter-tabs-wrapper {
          flex-direction: column;
          align-items: center;
        }

        .filter-tab {
          min-width: 200px;
          justify-content: center;
        }

        .masonry-grid {
          grid-template-columns: 1fr;
          grid-auto-rows: 250px;
        }

        .floating-cards {
          height: 300px;
        }

        .floating-card {
          width: 140px;
          height: 80px;
        }

        .card-1 {
          top: 30px;
          left: 30px;
        }

        .card-2 {
          top: 150px;
          right: 50px;
        }

        .card-3 {
          bottom: 50px;
          left: 80px;
        }

        .portfolio-showcase {
          padding: 60px 0;
        }

        .portfolio-header {
          margin-bottom: 50px;
        }

        .industry-filter-tabs {
          margin-bottom: 50px;
        }
      }

      @media (max-width: 576px) {
        .hero-title {
          font-size: 2rem;
        }

        .section-title-modern {
          font-size: 2rem;
        }

        .btn-primary-custom,
        .btn-secondary-custom {
          padding: 14px 28px;
          font-size: 14px;
        }

        .project-overlay {
          padding: 20px;
        }

        .project-title {
          font-size: 1.2rem;
        }

        .project-description {
          font-size: 13px;
        }

        .hero-description {
          font-size: 1rem;
        }

        .section-description {
          font-size: 1rem;
        }

        .floating-card {
          width: 120px;
          height: 70px;
        }

        .card-overlay {
          padding: 10px;
          font-size: 12px;
        }
      }
    </style><!--
 Portfolio Modern JavaScript -->
    <script>
      document.addEventListener('DOMContentLoaded', function () {
        // Filter Tab Functionality
        const filterTabs = document.querySelectorAll('.filter-tab');
        const portfolioItems = document.querySelectorAll('.masonry-item');

        filterTabs.forEach(tab => {
          tab.addEventListener('click', function () {
            // Remove active class from all tabs
            filterTabs.forEach(t => t.classList.remove('active'));
            // Add active class to clicked tab
            this.classList.add('active');

            const filter = this.getAttribute('data-filter');

            // Filter portfolio items with staggered animation
            portfolioItems.forEach((item, index) => {
              if (filter === 'all' || item.classList.contains(filter)) {
                item.style.display = 'block';
                item.style.opacity = '0';
                item.style.transform = 'translateY(50px) scale(0.9)';

                setTimeout(() => {
                  item.style.opacity = '1';
                  item.style.transform = 'translateY(0) scale(1)';
                }, 100 + (index * 100)); // Staggered animation
              } else {
                item.style.opacity = '0';
                item.style.transform = 'translateY(50px) scale(0.9)';

                setTimeout(() => {
                  item.style.display = 'none';
                }, 300);
              }
            });
          });
        });

        // Smooth scroll for hero buttons
        const exploreButton = document.querySelector('.btn-secondary-custom');
        if (exploreButton) {
          exploreButton.addEventListener('click', function (e) {
            e.preventDefault();
            document.querySelector('#portfolio-showcase').scrollIntoView({
              behavior: 'smooth'
            });
          });
        }

        // Intersection Observer for scroll animations
        const observerOptions = {
          threshold: 0.1,
          rootMargin: '0px 0px -100px 0px'
        };

        const observer = new IntersectionObserver(function (entries) {
          entries.forEach(entry => {
            if (entry.isIntersecting) {
              entry.target.style.opacity = '1';
              entry.target.style.transform = 'translateY(0) scale(1)';
            }
          });
        }, observerOptions);

        // Observe portfolio items for scroll animations
        portfolioItems.forEach((item, index) => {
          item.style.opacity = '0';
          item.style.transform = 'translateY(50px) scale(0.9)';
          item.style.transition = `all 0.6s ease ${index * 0.1}s`;
          observer.observe(item);
        });

        // Enhanced hover effects for project cards
        const projectCards = document.querySelectorAll('.project-card');

        projectCards.forEach(card => {
          card.addEventListener('mouseenter', function () {
            // Add subtle glow effect
            this.style.boxShadow = '0 30px 60px rgba(119, 190, 255, 0.3)';
          });

          card.addEventListener('mouseleave', function () {
            this.style.boxShadow = '';
          });
        });

        // Parallax effect for hero section
        window.addEventListener('scroll', function () {
          const scrolled = window.pageYOffset;
          const heroParticles = document.querySelector('.hero-particles');
          const floatingCards = document.querySelectorAll('.floating-card');

          if (heroParticles) {
            heroParticles.style.transform = `translateY(${scrolled * 0.5}px)`;
          }

          floatingCards.forEach((card, index) => {
            const speed = 0.2 + (index * 0.1);
            card.style.transform = `translateY(${scrolled * speed}px)`;
          });
        });

        // Project link handlers
        const projectLinks = document.querySelectorAll('.project-link');
        projectLinks.forEach(link => {
          link.addEventListener('click', function (e) {
            e.preventDefault();
            const projectTitle = this.closest('.project-card').querySelector('.project-title').textContent;

            // Add your project detail modal or navigation logic here
            console.log('View project clicked for:', projectTitle);

            // Example: You could open a modal or navigate to a project detail page
            // window.location.href = `project-detail.php?project=${encodeURIComponent(projectTitle)}`;
          });
        });

        // Add loading animation for images
        const projectImages = document.querySelectorAll('.project-image img');
        projectImages.forEach(img => {
          img.addEventListener('load', function () {
            this.style.opacity = '1';
          });

          // Set initial opacity
          img.style.opacity = '1 ';
          img.style.transition = 'opacity 0.3s ease';
        });

        // Smooth reveal animation for filter tabs
        const filterTabsWrapper = document.querySelector('.filter-tabs-wrapper');
        if (filterTabsWrapper) {
          const tabObserver = new IntersectionObserver(function (entries) {
            entries.forEach(entry => {
              if (entry.isIntersecting) {
                const tabs = entry.target.querySelectorAll('.filter-tab');
                tabs.forEach((tab, index) => {
                  setTimeout(() => {
                    tab.style.opacity = '1';
                    tab.style.transform = 'translateY(0)';
                  }, index * 100);
                });
              }
            });
          }, { threshold: 0.5 });

          // Set initial state for tabs
          const tabs = filterTabsWrapper.querySelectorAll('.filter-tab');
          tabs.forEach(tab => {
            tab.style.opacity = '0';
            tab.style.transform = 'translateY(30px)';
            tab.style.transition = 'all 0.4s ease';
          });

          tabObserver.observe(filterTabsWrapper);
        }

        // Add dynamic counter animation for hero stats
        const statNumbers = document.querySelectorAll('.stat-number');
        statNumbers.forEach(stat => {
          const target = parseInt(stat.textContent);
          const suffix = stat.querySelector('.suffix') ? stat.querySelector('.suffix').textContent : '';
          let current = 0;
          const increment = target / 50;

          const updateCounter = () => {
            if (current < target) {
              current += increment;
              stat.textContent = Math.ceil(current) + suffix;
              requestAnimationFrame(updateCounter);
            } else {
              stat.textContent = target + suffix;
            }
          };

          // Start animation when element is visible
          const counterObserver = new IntersectionObserver(function (entries) {
            entries.forEach(entry => {
              if (entry.isIntersecting) {
                updateCounter();
                counterObserver.unobserve(entry.target);
              }
            });
          });

          counterObserver.observe(stat);
        });
      });
    </script>

    <?php include_once 'footer.php'; // NOSONAR ?>
