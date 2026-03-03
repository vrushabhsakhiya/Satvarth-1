<?php
require_once __DIR__ . '/admin/config.php'; // NOSONAR

// --- MAINTENANCE MODE CHECK (must run before any HTML output) ---
$current_page = basename($_SERVER['PHP_SELF']);
try {
    if (isset($pdo)) {
        $stmt_maint = $pdo->query("SELECT maintenance_mode FROM settings WHERE id = 1");
        $is_maintenance = $stmt_maint->fetchColumn();
        if ($is_maintenance && !isset($_SESSION['admin_id']) && $current_page !== 'coming-soon.php' && strpos($_SERVER['PHP_SELF'], '/admin/') === false) {
            // Allow search engine crawlers even in maintenance mode for AdSense/SEO
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
            $is_crawler = preg_match('/Googlebot|AdsBot-Google|Mediapartners-Google|bingbot|slurp|duckduckgo/i', $user_agent);
            
            if (!$is_crawler) {
                header("Location: coming-soon.php");
                exit;
            }
        }
    }
} catch (Exception $e) { /* ignored */ }

// --- INTELLIGENT SEO BRAIN ---
// Detect if we are on a detail page and fetch specific data
$slug = $_GET['slug'] ?? '';
$cat = $_GET['cat'] ?? '';

// Default values
$_seo_title = 'Satvarth Solutions - Premium IT Products & Services';
$_seo_desc = 'Innovative software solutions, web development, and mobile apps for the global IT industry.';
$_seo_keywords = 'IT Company, Software Development, Web Design, AI, Cloud Solutions, Satvarth';
$_seo_og_image = $site_root . '/images/og-default.jpg';
$_seo_canonical = (isset($_SERVER['HTTPS']) ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";
$_seo_noindex = 0;

try {
    if (isset($pdo)) {
        // 1. Check override table first
        $stmt = $pdo->prepare("SELECT * FROM seo_meta WHERE page_slug = ?");
        $stmt->execute([$current_page]);
        $custom_seo = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($custom_seo) {
            $_seo_title = $custom_seo['page_title'] ?: $_seo_title;
            $_seo_desc = $custom_seo['meta_description'] ?: $_seo_desc;
            $_seo_keywords = $custom_seo['meta_keywords'] ?: $_seo_keywords;
            $_seo_og_image = $custom_seo['og_image'] ?: $_seo_og_image;
            $_seo_noindex = $custom_seo['noindex'] ?? 0;
        }
        // 2. Specific Logic for Detail Pages if no manual SEO override
        elseif (!empty($slug)) {
            if ($current_page === 'blog-detail.php') {
                $stmt = $pdo->prepare("SELECT title, short_description, image FROM blogs WHERE slug = ?");
                $stmt->execute([$slug]);
                $item = $stmt->fetch();
                if ($item) {
                    $_seo_title = $item['title'] . " | Satvarth Blog";
                    $_seo_desc = strip_tags($item['short_description']);
                    $_seo_og_image = $item['image'];
                }
            } elseif ($current_page === 'service-detail.php') {
                $stmt = $pdo->prepare("SELECT title, short_description, image FROM services WHERE slug = ?");
                $stmt->execute([$slug]);
                $item = $stmt->fetch();
                if ($item) {
                    $_seo_title = $item['title'] . " - Best IT Services";
                    $_seo_desc = strip_tags($item['short_description']);
                    $_seo_og_image = $item['image'];
                }
            }
        }
    }
} catch (Exception $e) { /* Fallback to defaults */ }
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-2293272220346993"
     crossorigin="anonymous"></script>
  <meta name="keywords" content="<?= htmlspecialchars($_seo_keywords) ?>">
  <meta name="author" content="Satvarth Solutions">
  <meta name="description" content="<?= htmlspecialchars($_seo_desc) ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title><?= htmlspecialchars($_seo_title) ?></title>
  <?php if ($_seo_noindex): ?>
  <meta name="robots" content="noindex, nofollow">
  <?php endif; ?>
  <?php if (!empty($_seo_canonical)): ?>
  <link rel="canonical" href="<?= htmlspecialchars($_seo_canonical) ?>">
  <?php endif; ?>
  <!-- Open Graph -->
  <meta property="og:type" content="website">
  <meta property="og:title" content="<?= htmlspecialchars($_seo_title) ?>">
  <meta property="og:description" content="<?= htmlspecialchars($_seo_desc) ?>">
  <?php if (!empty($_seo_og_image)): ?>
  <meta property="og:image" content="<?= htmlspecialchars($_seo_og_image) ?>">
  <?php endif; ?>
  <meta property="og:site_name" content="Satvarth Solutions">
  <!-- Favicon -->
  <link rel="shortcut icon" href="<?= $site_root ?>/images/favicon.ico">
  <!-- Google Font -->
  <link
    href="https://fonts.googleapis.com/css2?family=Jost:ital,wght@0,100..900;1,100..900&family=Russo+One&display=swap"
    rel="stylesheet">

  <!-- CSS Global Compulsory (Do not remove)-->
  <link rel="stylesheet" href="<?= $site_root ?>/css/font-awesome/all.min.css">
  <link rel="stylesheet" href="<?= $site_root ?>/css/bootstrap/bootstrap.min.css">
  <!-- Page CSS Implementing Plugins (Remove the plugin CSS here if site does not use that feature)-->
  <link rel="stylesheet" href="<?= $site_root ?>/css/owl-carousel/owl.carousel.min.css">
  <link rel="stylesheet" href="<?= $site_root ?>/css/swiper/swiper.min.css">
  <link rel="stylesheet" href="<?= $site_root ?>/css/magnific-popup/magnific-popup.css">
  <!-- Template Style -->
  <link rel="stylesheet" href="<?= $site_root ?>/css/style.css">
  <link rel="preload" href="<?= $site_root ?>/js/jquery-3.7.1.min.js" as="script">
  <link rel="preload" href="<?= $site_root ?>/css/style.css" as="style">
  <style>
    /* Prevent image dragging and selection */
    img {
      -webkit-user-drag: none;
      -khtml-user-drag: none;
      -moz-user-drag: none;
      -o-user-drag: none;
      user-drag: none;
      user-select: none;
    }
  </style>
  <?php
  // Fetch global settings for schema
  $gs = [];
  try {
      if (isset($pdo)) {
          $stmt_gs = $pdo->query("SELECT * FROM settings WHERE id = 1");
          $gs = $stmt_gs->fetch(PDO::FETCH_ASSOC) ?: [];
      }
  } catch (Exception $e) { /* ignored */ }
  
  $schema_phone = $gs['phone_number'] ?? '+91-9327429653';
  $schema_email = $gs['email_address'] ?? 'Info@satvarthsolutions.com';
  $schema_addr = $gs['address'] ?? 'Ahmedabad, India';
  $schema_fb = $gs['facebook_link'] ?? 'https://www.facebook.com/satvarth';
  $schema_tw = $gs['twitter_link'] ?? 'https://twitter.com/satvarth';
  $schema_li = $gs['linkedin_link'] ?? 'https://www.linkedin.com/company/satvarth';
  ?>
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@type": "Organization",
    "name": "Satvarth Solutions",
    "url": "https://www.satvarth.com/",
    "logo": "https://www.satvarth.com/images/logo6.svg",
    "contactPoint": {
      "@type": "ContactPoint",
      "telephone": "<?= htmlspecialchars($schema_phone) ?>",
      "contactType": "customer service",
      "areaServed": "IN",
      "availableLanguage": "en"
    },
    "sameAs": [
      "<?= htmlspecialchars($schema_fb) ?>",
      "<?= htmlspecialchars($schema_tw) ?>",
      "<?= htmlspecialchars($schema_li) ?>"
    ]
  }
  </script>
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@type": "ProfessionalService",
    "name": "Satvarth Solutions",
    "image": "https://www.satvarth.com/images/logo6.svg",
    "@id": "",
    "url": "https://www.satvarth.com/",
    "telephone": "<?= htmlspecialchars($schema_phone) ?>",
    "address": {
      "@type": "PostalAddress",
      "streetAddress": "<?= htmlspecialchars($schema_addr) ?>",
      "addressLocality": "India",
      "addressCountry": "IN"
    },
    "geo": {
      "@type": "GeoCoordinates",
      "latitude": 23.0225,
      "longitude": 72.5714
    },
    "openingHoursSpecification": {
      "@type": "OpeningHoursSpecification",
      "dayOfWeek": ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday"],
      "opens": "09:00",
      "closes": "18:00"
    }
  }
  </script>
  <style>

    /* Premium Scaling Progress Bar */
    #page-progress {
      position: fixed;
      top: 0;
      left: 0;
      height: 4px;
      background: linear-gradient(90deg, #0dcaf0, #0d6efd);
      z-index: 9999;
      width: 0%;
      transition: width 0.1s ease-out;
    }
  </style>
  <script>
    window.addEventListener('scroll', () => {
      const winScroll = document.body.scrollTop || document.documentElement.scrollTop;
      const height = document.documentElement.scrollHeight - document.documentElement.clientHeight;
      const scrolled = (winScroll / height) * 100;
      document.getElementById('page-progress').style.width = scrolled + "%";
    });
  </script>
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@type": "BreadcrumbList",
    "itemListElement": [{
      "@type": "ListItem",
      "position": 1,
      "name": "Home",
      "item": "https://www.satvarth.com/index.php"
    },{
      "@type": "ListItem",
      "position": 2,
      "name": "<?= htmlspecialchars(str_replace('.php', '', ucfirst($current_page))) ?>",
      "item": "https://www.satvarth.com/<?= $current_page ?>"
    }]
  }
  </script>
</head>

<body class="it-infinite">
  <div id="page-progress"></div>

  <!--=================================
    cursor -->
  <div id="cursor">
    <div class="cursor__circle"></div>
  </div>
  <!--=================================
    cursor -->

  <div id="page" class="main">

    <!--=================================
      Header -->
    <header class="header header-default header-sticky header-absolute">
      <div class="header-inner">
        <div class="site-logo">
          <a class="navbar-brand" href="<?= $site_root ?: '/' ?>"><img class="img-fluid logos" src="<?= $site_root ?>/images/logo6.svg" alt="logo" /></a>
        </div>
        <div class="site-menu d-none d-xl-block">

          <ul class="main-menu">
            <li class="nav-item <?php echo ($current_page == 'index.php' || $current_page == '') ? 'active' : ''; ?>">
              <a class="nav-link" href="<?= $site_root ?: '/' ?>">Home</a>
            </li>
            <li class="nav-item <?php echo $current_page == 'about-us.php' ? 'active' : ''; ?>">
              <a class="nav-link" href="<?= $site_root ?>/about-us">About Us</a>
            </li>
            <li class="nav-item <?php echo ($current_page == 'service.php' || $current_page == 'service-detail.php') ? 'active' : ''; ?>">
              <a class="nav-link" href="<?= $site_root ?>/service">Service</a>
            </li>
            <li class="nav-item <?php echo ($current_page == 'portfolio.php' || $current_page == 'case-study-detail.php' || $current_page == 'case-studies.php') ? 'active' : ''; ?>">
              <a class="nav-link" href="<?= $site_root ?>/portfolio">Portfolio</a>
            </li>
            <!-- Industries dropdown -->
            <?php
            $dynamic_categories = [];
            try {
              // Reuse existing connection if available to prevent slow loading
              if (!isset($pdo)) {
                  $db_path = __DIR__ . '/admin/database.sqlite';
                  if (file_exists($db_path)) {
                    $pdo = new PDO("sqlite:" . $db_path);
                    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                  }
              }
              
              if (isset($pdo)) {
                  $stmt_cats = $pdo->query("SELECT name FROM industries ORDER BY name ASC LIMIT 15");
                  $dynamic_categories = $stmt_cats->fetchAll(PDO::FETCH_COLUMN);
              }
            } catch (Exception $e) {
              error_log("Database error in header: " . $e->getMessage());
            }
            ?>
            <li
              class="nav-item <?php echo (isset($_GET['cat']) || $current_page == 'industry.php') ? 'active' : ''; ?>">
              <a class="nav-link" href="javascript:void(0)">Industries <i class="fa-solid fa-chevron-down"></i></a>
              <ul class="submenu">
<?php foreach ($dynamic_categories as $cat):
    $cat_safe = htmlspecialchars($cat);
    $cat_url  = 'industry.php?cat=' . urlencode($cat);
    $isActive = (isset($_GET['cat']) && $_GET['cat'] === $cat) ? 'active' : '';
?>
    <li>
        <a
            class="nav-link <?= $isActive ?>"
            href="<?= $site_root ?>/industry/<?= urlencode($cat) ?>"
            aria-label="View industry category <?= $cat_safe ?>"
            title="View <?= $cat_safe ?> category"
        >
            <?= $cat_safe ?: 'Category' ?>
        </a>
    </li>
<?php endforeach; ?>
</ul>
            </li>

            <li class="nav-item <?php echo ($current_page == 'blog.php' || $current_page == 'blog-detail.php') ? 'active' : ''; ?>">
              <a class="nav-link" href="<?= $site_root ?>/blog">Blog</a>
            </li>
            <li class="nav-item <?php echo $current_page == 'careers.php' ? 'active' : ''; ?>">
              <a class="nav-link" href="<?= $site_root ?>/careers">Careers</a>
            </li>
            <?php
            $show_office_gallery = 0;
            try {
              if (isset($pdo)) {
                  $stmt_settings_check = $pdo->query("SELECT show_office_gallery FROM settings WHERE id = 1");
                  $show_office_gallery = $stmt_settings_check->fetchColumn() ?? 0;
              }
            } catch (Exception $e) { /* ignored */ }
            ?>
            <?php if ($show_office_gallery): ?>
              <li class="nav-item <?php echo $current_page == 'office-gallery.php' ? 'active' : ''; ?>">
                <a class="nav-link" href="<?= $site_root ?>/office-gallery">Office Gallery</a>
              </li>
            <?php endif; ?>

            <li class="nav-item <?php echo $current_page == 'contact-us.php' ? 'active' : ''; ?>">
              <a class="nav-link" href="<?= $site_root ?>/contact-us">Contact</a>
            </li>
          </ul>
        </div>

        <div class="site-action d-none d-xl-block">
          <div class="action-hamburger">
            <a class="hamburger" aria-label="Toggle Navigation Menu" href="#" data-bs-toggle="offcanvas" data-bs-target="#offcanvasRight"
              aria-controls="offcanvasRight">
              <span class="hamburger-container">
                <span class="hamburger-inner"></span>
                <span class="hamburger-hidden"></span>
              </span>
            </a>
          </div>
        </div>

        <div class="mobile-action d-block d-xl-none">
          <div class="mobile-hamburger">
            <a class="hamburger" aria-label="Toggle Mobile Menu" href="#" data-bs-toggle="offcanvas" data-bs-target="#offcanvasRight"
              aria-controls="offcanvasRight">
              <span class="hamburger-container">
                <span class="hamburger-inner"></span>
                <span class="hamburger-hidden"></span>
              </span>
            </a>
          </div>
        </div>
      </div>
    </header>



