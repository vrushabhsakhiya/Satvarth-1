<?php
require_once 'admin/config.php'; // NOSONAR
include_once 'header.php'; // NOSONAR

// Fetch Vision & Mission
$vision_data = [];
$mission_data = [];
$stmt_vm = $pdo->query("SELECT * FROM vision_mission");
$vm_items = $stmt_vm->fetchAll(PDO::FETCH_ASSOC);
foreach ($vm_items as $vm) {
  if ($vm['type'] === 'vision') {
    $vision_data = $vm;
  }
  if ($vm['type'] === 'mission') {
    $mission_data = $vm;
  }
}

// Fetch Global Settings for counters
$stmt_settings = $pdo->query("SELECT * FROM settings WHERE id = 1");
$global_settings = $stmt_settings->fetch(PDO::FETCH_ASSOC);

function getCounterNumber($val) {
    return (int)filter_var($val, FILTER_SANITIZE_NUMBER_INT);
}

include_once 'sidepanel.php'; // NOSONAR ?>



<!--=================================
        Main Banner -->
<div class="main-banner main-banner-2">
  <div class="banner-inner">
    <img class="img-fluid banner-bg" src="<?= $site_root ?>/images/banner/banner-02/bg.jpg" alt="#">
    <div class="container">
      <div class="row">
        <div class="col-md-12">
          <div class="banner-conent">
            <span class="sub-title"><img class="img-fluid logoonly" src="<?= $site_root ?>/images/logoonly.svg" alt="Satvarth Logo"> Satvarth</span>
            <h1 class="title mb-2 mb-md-4">Creativity is</h1>
            <div class="conent">
              <p class="small-text">We are committed to delivering seamless support and ensuring your journey with us is
                smooth and valuable. Every suggestion, concern, or feedback you share helps us serve you better every
                day.

              </p>
              <h1 class="title"> <img class="img-fluid banner-icon" src="<?= $site_root ?>/images/banner/banner-02/01.png" alt="#">
                Collective</h1>
            </div>

            <div class="row justify-content-start align-items-center">
              <div class="col-lg-3 col-md-4 col-sm-4 order-sm-0 order-2">
                <a class="btn btn-effect" href="portfolio.php">
                  <span>Our Work</span>
                    <svg width="20" height="22" viewBox="0 0 20 22" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <g clip-path="url(#clip0_59_253)">
                      <path
                        d="M19.4854 11.4293L17.0513 12.221C13.1214 13.4993 10.3036 16.9595 9.84784 21.0668C9.49371 16.981 6.71926 13.5081 2.81255 12.2604L0.210283 11.4293"
                        stroke="white" stroke-width="2" />
                      <path d="M9.83594 20.8889L9.83594 0" stroke="white" stroke-width="2" />
                    </g>
                    <defs>
                      <clipPath id="clip0_59_253">
                        <rect width="21.3333" height="20" fill="white" transform="translate(20) rotate(90)" />
                      </clipPath>
                    </defs>
                  </svg>
                </a>
              </div>
              <div class="col-lg-3 col-md-4 col-sm-5 order-sm-0 order-1">
                <div class="counter counter-style-1 pt-0">
                  <div class="counter-number"><span class="timer mb-0" data-to="100" data-speed="2000">100</span><span
                      class="suffix">%</span></div>
                  <div class="counter-info"><span class="counter-title">Customer Satisfaction</span></div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="content-wrapper">

  <!--=================================
          WHAT WE DO -->
  <section class="space-ptb">
    <div class="container">
      <div class="row">
        <div class="col-xxl-7 col-lg-8">
          <div class="section-title mb-lg-0">
            <span class="sub-title"><img class="img-fluid logoonly" src="<?= $site_root ?>/images/logoonly.svg" alt="Satvarth Logo"> WHAT WE DO - INDIA'S BEST IT PRODUCT COMPANY</span>
            <h2 class="title mb-0">Built with passion. Delivered with precision as India's Top IT Service.</h2>
          </div>
        </div>
        <div class="col-xxl-5 col-lg-4 align-self-end">
          <p class="mb-0 ps-xxl-5">This is where mastery meets dedication. From concept to completion, perfection guides
            every step of our process.</p>
        </div>
      </div>

      <div class="row">
        <div class="col-md-12">
          <div class="services grid-wrapper grid-xl-4 grid-md-2 grid-sm-1 grid-gap-0 mt-5 pt-lg-4">
            <?php
            try {
                if (isset($pdo)) {
                    $stmt = $pdo->query("SELECT * FROM services ORDER BY id ASC LIMIT 4");

                $counter = 0;
                while ($row = $stmt->fetch()) {
                  $safe_title = htmlspecialchars($row['title']);
                  $safe_desc = htmlspecialchars($row['description']);
                  $safe_short = htmlspecialchars($row['short_description'] ?? '');
                  $safe_features = htmlspecialchars($row['features'] ?? '');
                  if (empty($safe_features)) {
                    $safe_features = $safe_desc; // fallback for older data
                  }
                  $safe_icon = htmlspecialchars($row['icon']);

                  $space_class = ($counter % 2 == 0) ? 'service-bottom-space' : 'service-top-space';
                  ?>
                  <div class="service-wrapper service-style-2 <?= $space_class ?>">
                    <div class="service-inner">
                      <div class="service-icon"
                        style="font-size: 3rem; color:#0d6efd; margin-bottom:15px; display:inline-block;">
                        <i class="fas <?= $safe_icon ?>"></i>
                      </div>
                      <div class="service-content">
                        <h5 class="service-title"><a href="service/<?= urlencode($row['slug'] ?? '') ?>" aria-label="<?= $safe_title ?>"><?= $safe_title ?></a>
                        </h5>
                        <?php if (!empty($safe_short)): ?>
                          <p class="mb-3"><?= nl2br($safe_short) ?></p>
                        <?php endif; ?>
                        <div class="list-wrapper">
                          <ul class="step-list list">
                            <?php
                            $lines = explode("\n", $safe_features);
                            $line_count = 0;
                            foreach ($lines as $line) {
                              $line = trim($line);
                              if (!empty($line) && $line_count < 3) {
                                echo '<li><img class="img-fluid" src="' . $site_root . '/images/arrow-right.png" alt="">' . $line . '</li>';
                                $line_count++;
                              }
                            }
                            ?>
                          </ul>
                        </div>
                        <div style="margin-top: 15px;">
                          <a class="btn-arrow" href="service/<?= urlencode($row['slug'] ?? '') ?>"><svg width="17" height="16"
                              viewBox="0 0 17 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                              <path
                                d="M8.70801 0.959961L9.29825 2.7665C10.2512 5.68321 12.8308 7.77453 15.8928 8.1128C12.8468 8.37564 10.2578 10.4348 9.3276 13.3343L8.70801 15.2657"
                                stroke="inherit" stroke-width="2" />
                              <path d="M15.7602 8.12158H0.1875" stroke="inherit" stroke-width="2" />
                            </svg></a>
                        </div>
                      </div>
                    </div>
                  </div>
                  <?php
                  $counter++;
                }
              }
            } catch (Exception $e) {
              echo "<p>Error loading services.</p>";
            }
            ?>
          </div>

        </div>
      </div>

    </div>
  </section>
  <!--=================================
          WHAT WE DO -->

  <!--=================================
          About Info -->
  <section class="space-pt">
    <div class="container">

      <div class="row">
        <div class="col-xxl-7 col-lg-8">
          <div class="section-title mb-lg-0">

            <span class="sub-title"><img class="img-fluid logoonly" src="<?= $site_root ?>/images/logoonly.svg" alt="Satvarth Logo">About
              Satvarth - Top Rated IT Solutions in India</span>
            <h2 class="title mb-0">Experience Excellence with India's Premier IT Product Hub</h2>
          </div>
        </div>
        <div class="col-xxl-5 col-lg-4 align-self-end">
          <p class="mb-0 ps-xxl-5">You’re not just a user you’re at the heart of everything we do. Our team works
            tirelessly to deliver service you can trust and enjoy. If something’s off, we’ll make it right — because
            your experience matters most.</p>
        </div>
      </div>

      <div class="row justify-content-between mt-5 pt-2">
        <div class="col-lg-5 mb-5 mb-lg-0">
          <img class="img-fluid pe-5" src="images/about/about-07.jpg" alt="">
        </div>
        <div class="col-lg-4 col-sm-6">
          <div class="about-details">
            <div class="rated-reviews-2">
              <h6>
                <span>5<i class="fa-solid fa-star"></i></span>
                <span class="review-detail">Rated 4.90 out of 5 based on over <a href="#"> 1000+ reviews</a></span>
              </h6>
            </div>
            <div class="list-wrapper">
              <ul class="list">
                <li><img class="img-fluid" src="images/arrow-right.png" alt="">Web Design</li>
                <li><img class="img-fluid" src="images/arrow-right.png" alt="">Web Development</li>
                <li><img class="img-fluid" src="images/arrow-right.png" alt="">Mobile App developement</li>
                <li><img class="img-fluid" src="images/arrow-right.png" alt="">UI/UX Design</li>
              </ul>
            </div>
            <div class="row">
              <div class="col-xxl-9">
                <div class="counter counter-style-1">
                  <div class="counter-number"><span class="timer mb-0" data-to="160" data-speed="5000">160</span><span
                      class="suffix">+</span></div>
                  <div class="counter-info"><span class="counter-title">Business Peoples</span></div>
                </div>
              </div>
              <div class="col-xxl-9">
                <div class="counter counter-style-1">
                  <div class="counter-number"><span class="timer mb-0" data-to="100" data-speed="5000">100</span><span
                      class="suffix">%</span></div>
                  <div class="counter-info"><span class="counter-title">Customer Satisfaction</span></div>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="col-lg-3 col-md-4 col-sm-5">
          <div class="about-right">
            <div class="about-img">
              <img class="img-fluid" src="images/about/about-08.png" alt="">
            </div>
            <div class="d-flex justify-content-end">
              <a class="btn btn-effect" href="about-us">
                <span>About Us</span>
                <svg width="20" height="22" viewBox="0 0 20 22" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                  <g clip-path="url(#clip0_59_256)">
                    <path
                      d="M19.4854 11.4293L17.0513 12.221C13.1214 13.4993 10.3036 16.9595 9.84784 21.0668C9.49371 16.981 6.71926 13.5081 2.81255 12.2604L0.210283 11.4293"
                      stroke="white" stroke-width="2" />
                    <path d="M9.83594 20.8889L9.83594 0" stroke="white" stroke-width="2" />
                  </g>
                  <defs>
                    <clipPath id="clip0_59_256">
                      <rect width="21.3333" height="20" fill="white" transform="translate(20) rotate(90)" />
                    </clipPath>
                  </defs>
                </svg>
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
  <!--=================================
          About Info -->
  <!--=================================
          Client Logo -->
  <div class="space-ptb">
    <div class="container-fluid p-0">
      <div class="row g-0">
        <div class="col-md-12">
          <div class="marquee-bg">
            <div class="marquee-wrapper">
              <div class="marquee-inner">
                <div class="marquee-item">
                  <span class="icon"><img class="img-fluid" src="images/client-logo/brand-icon77.png" alt="" /></span>
                  <span class="title">UI/UX Design</span>
                </div>
                <div class="marquee-item">
                  <span class="icon"><img class="img-fluid" src="images/client-logo/brand-icon33.png" alt="" /></span>
                  <span class="title">Python</span>
                </div>
                <div class="marquee-item">
                  <span class="icon"><img class="img-fluid" src="images/client-logo/brand-icon66.png" alt="" /></span>
                  <span class="title">NextJS </span>
                </div>
                <div class="marquee-item">
                  <span class="icon"><img class="img-fluid" src="images/client-logo/brand-icon22.png" alt="" /></span>
                  <span class="title">ReactJS</span>
                </div>
                <div class="marquee-item">
                  <span class="icon"><img class="img-fluid" src="images/client-logo/brand-icon88.png" alt="" /></span>
                  <span class="title">ThreeJS </span>
                </div>
                <div class="marquee-item">
                  <span class="icon"><img class="img-fluid" src="images/client-logo/brand-icon44.png" alt="" /></span>
                  <span class="title">Django</span>
                </div>
                <div class="marquee-item">
                  <span class="icon"><img class="img-fluid" src="images/client-logo/brand-icon55.png" alt="" /></span>
                  <span class="title">Graphic Design</span>
                </div>
                <div class="marquee-item">
                  <span class="icon"><img class="img-fluid" src="images/client-logo/brand-icon22.png" alt="" /></span>
                  <span class="title">React-Native</span>
                </div>
                <div class="marquee-item">
                  <span class="icon"><img class="img-fluid" src="images/client-logo/brand-icon11.png" alt="" /></span>
                  <span class="title">Flutter </span>
                </div>
                <div class="marquee-item">
                  <span class="icon"><img class="img-fluid" src="images/client-logo/brand-icon99.png" alt="" /></span>
                  <span class="title">Shopify </span>
                </div>

              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <!--=================================
          Client Logo -->

  <!--=================================
          Case Studies -->
  <section class="space-pt ellipse-top bg-black z-index-2">
    <div class="space-pb ellipse-bottom">
      <div class="container">
        <div class="row justify-content-center">
          <div class="col-md-10">
            <div class="section-title text-center">
              <span class="sub-title justify-content-center"><img class="img-fluid logoonly" src="images/logoonly.svg"
                  alt="Satvarth Logo">Target Industries</span>
              <h2 class="title">Technologies & Industries<br> We Specialize In</h2>
            </div>
          </div>
        </div>
      </div>
      <div class="container-fluid g-md-0">
        <div class="row g-0">
          <div class="col-lg-12">
            <div class="case-study-fancy-wrapper">
              <?php
              try {
                if (isset($pdo)) {
                  $stmt = $pdo->query("SELECT * FROM case_studies ORDER BY id DESC LIMIT 7");
                  $first = true;
                  while ($cs = $stmt->fetch()) {
                    $active_class = $first ? 'active' : '';
                    $first = false;
                    ?>
                    <div class="case-studies-wrapper case-studies-style-1 <?= $active_class ?>">
                      <div class="case-studies-img">
                        <img class="img-fluid" src="<?= htmlspecialchars($cs['image'] ?? 'images/case-studies/01.png') ?>"
                          alt="">
                        <a href="<?= htmlspecialchars($cs['link'] ?? '#') ?>"
                          class="category" aria-label="<?= htmlspecialchars($cs['category']) ?>"><?= htmlspecialchars($cs['category']) ?></a>
                      </div>
                      <div class="case-studies-info">
                        <div class="case-studies-info-inner">
                          <h3 class="case-studies-title"><a
                              href="case-study/<?= urlencode($cs['slug'] ?? '') ?>" aria-label="<?= htmlspecialchars($cs['title']) ?>"><?= htmlspecialchars($cs['title']) ?></a>
                          </h3>
                          <div class="case-studies-content">
                            <div class="case-studies-description"><?= htmlspecialchars($cs['description']) ?></div>
                          </div>
                          <div class="case-study-link">
                            <a class="btn-arrow" aria-label="View Case Study" href="case-study/<?= urlencode($cs['slug'] ?? '') ?>"><svg width="17" height="16"
                                viewBox="0 0 17 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <g clip-path="url(#clip0_923_136_1_step)">
                                  <path
                                    d="M8.70801 0.959961L9.29825 2.7665C10.2512 5.68321 12.8308 7.77453 15.8928 8.1128C12.8468 8.37564 10.2578 10.4348 9.3276 13.3343L8.70801 15.2657"
                                    stroke="inherit" stroke-width="2"></path>
                                  <path d="M15.7602 8.12158H0.1875" stroke="inherit" stroke-width="2"></path>
                                </g>
                                <defs>
                                  <clipPath id="clip0_923_136_2_step">
                                    <rect width="15.904" height="14.8437" fill="inherit"
                                      transform="translate(0.1875 0.578125)"></rect>
                                  </clipPath>
                                </defs>
                              </svg></a>
                          </div>
                        </div>
                      </div>
                    </div>
                    <?php
                  }
                }
              } catch (Exception $e) {
                echo "<p>Error loading industries.</p>";
              }
              ?>
            </div>
          </div>
        </div>
        <div class="text-center mt-5 pt-4">
          <a class="btn btn-effect" href="case-studies">
            <span>All Case Study</span>
            <svg width="20" height="22" viewBox="0 0 20 22" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
              <g clip-path="url(#clip0_59_257_1_b)">
                <path
                  d="M19.4854 11.4293L17.0513 12.221C13.1214 13.4993 10.3036 16.9595 9.84784 21.0668C9.49371 16.981 6.71926 13.5081 2.81255 12.2604L0.210283 11.4293"
                  stroke="white" stroke-width="2" />
                <path d="M9.83594 20.8889L9.83594 0" stroke="white" stroke-width="2" />
              </g>
              <defs>
                <clipPath id="clip0_59_257_2_b">
                  <rect width="21.3333" height="20" fill="white" transform="translate(20) rotate(90)" />
                </clipPath>
              </defs>
            </svg>
          </a>
        </div>
      </div>
    </div>
  </section>
  <!--=================================
          Case Studies -->


  <!--=================================
          Steps -->
  <section class="space-ptb  z-index-2 bg-black ellipse-top">
    <div class="container">
      <div class="row">
        <div class="col-lg-7">
          <div class="sticky-top" style="top: 80px;">
            <div class="section-title mb-0">
              <span class="sub-title"><img class="img-fluid logoonly" src="images/logoonly.svg" alt="Satvarth Logo"> How It
                Works</span>
              <h2 class="title">Focused strategy, high impact performance</h2>
            </div>
            <div class="ps-xxl-5 ms-0 ms-md-5 pb-5 pb-lg-0">
              <p class="mb-5">Our environment taught us more than just values it taught us limits.Most people never
                question the rules written by others.</p>
              <a class="btn btn-effect" href="service.php">
                <span>Get Started</span>
                <svg width="20" height="22" viewBox="0 0 20 22" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                  <g clip-path="url(#clip0_59_255)">
                    <path
                      d="M19.4854 11.4293L17.0513 12.221C13.1214 13.4993 10.3036 16.9595 9.84784 21.0668C9.49371 16.981 6.71926 13.5081 2.81255 12.2604L0.210283 11.4293"
                      stroke="white" stroke-width="2" />
                    <path d="M9.83594 20.8889L9.83594 0" stroke="white" stroke-width="2" />
                  </g>
                  <defs>
                    <clipPath id="clip0_59_255">
                      <rect width="21.3333" height="20" fill="white" transform="translate(20) rotate(90)" />
                    </clipPath>
                  </defs>
                </svg>
              </a>
            </div>
          </div>
        </div>
        <div class="col-lg-5">
          <div class="steps-wrapper">
            <div class="steps-item">
              <div class="step-arrow">
                <a class="btn-arrow" href="#"><svg width="17" height="16" viewBox="0 0 17 16" fill="none"
                    xmlns="http://www.w3.org/2000/svg">
                    <g clip-path="url(#clip0_923_136_3_step)">
                      <path
                        d="M8.70801 0.959961L9.29825 2.7665C10.2512 5.68321 12.8308 7.77453 15.8928 8.1128C12.8468 8.37564 10.2578 10.4348 9.3276 13.3343L8.70801 15.2657"
                        stroke="inherit" stroke-width="2" />
                      <path d="M15.7602 8.12158H0.1875" stroke="inherit" stroke-width="2" />
                    </g>
                    <defs>
                      <clipPath id="clip0_923_136_4_step">
                        <rect width="15.904" height="14.8437" fill="inherit" transform="translate(0.1875 0.578125)" />
                      </clipPath>
                    </defs>
                  </svg></a>
              </div>
              <div class="step-info">
                <span class="step-number">Step 01</span>
                <h3 class="step-title">Let us know your need</h3>
                <p>The bottom line is that we must shed the bad and replace with good beliefs.</p>
                <div class="list-wrapper">
                  <ul class="step-list list col-2">
                    <li><img class="img-fluid" src="images/arrow-right.png" alt="" />E-commerce strategy</li>
                    <li><img class="img-fluid" src="images/arrow-right.png" alt="" />Business intelligence</li>
                    <li><img class="img-fluid" src="images/arrow-right.png" alt="" />Custom design</li>
                    <li><img class="img-fluid" src="images/arrow-right.png" alt="" />App Development</li>
                    <li><img class="img-fluid" src="images/arrow-right.png" alt="" />Brand collateral</li>
                    <li><img class="img-fluid" src="images/arrow-right.png" alt="" />Front-End development</li>
                  </ul>
                </div>
                <div class="step-image"><img class="img-fluid" src="images/steps/01.png" alt=""></div>
              </div>
            </div>
            <div class="steps-item">
              <div class="step-arrow">
                <a class="btn-arrow" href="#"><svg width="17" height="16" viewBox="0 0 17 16" fill="none"
                    xmlns="http://www.w3.org/2000/svg">
                    <g clip-path="url(#clip0_923_137)">
                      <path
                        d="M8.70801 0.959961L9.29825 2.7665C10.2512 5.68321 12.8308 7.77453 15.8928 8.1128C12.8468 8.37564 10.2578 10.4348 9.3276 13.3343L8.70801 15.2657"
                        stroke="inherit" stroke-width="2" />
                      <path d="M15.7602 8.12158H0.1875" stroke="inherit" stroke-width="2" />
                    </g>
                    <defs>
                      <clipPath id="clip0_923_137">
                        <rect width="15.904" height="14.8437" fill="inherit" transform="translate(0.1875 0.578125)" />
                      </clipPath>
                    </defs>
                  </svg></a>
              </div>
              <div class="step-info">
                <span class="step-number">Step 02</span>
                <h3 class="step-title">Meet the team</h3>
                <p>Progress begins the moment you take the first step.
                  Without movement, dreams remain just ideas.</p>
                <div class="list-wrapper">
                  <ul class="step-list list col-2">
                    <li><img class="img-fluid" src="images/arrow-right.png" alt="" />Work strategy</li>
                    <li><img class="img-fluid" src="images/arrow-right.png" alt="" />Implementation</li>
                  </ul>
                </div>
                <div class="step-image"><img class="img-fluid" src="images/steps/02.png" alt=""></div>
              </div>
            </div>
            <div class="steps-item">
              <div class="step-arrow">
                <a class="btn-arrow" href="#"><svg width="17" height="16" viewBox="0 0 17 16" fill="none"
                    xmlns="http://www.w3.org/2000/svg">
                    <g clip-path="url(#clip0_923_138)">
                      <path
                        d="M8.70801 0.959961L9.29825 2.7665C10.2512 5.68321 12.8308 7.77453 15.8928 8.1128C12.8468 8.37564 10.2578 10.4348 9.3276 13.3343L8.70801 15.2657"
                        stroke="inherit" stroke-width="2" />
                      <path d="M15.7602 8.12158H0.1875" stroke="inherit" stroke-width="2" />
                    </g>
                    <defs>
                      <clipPath id="clip0_923_138">
                        <rect width="15.904" height="14.8437" fill="inherit" transform="translate(0.1875 0.578125)" />
                      </clipPath>
                    </defs>
                  </svg></a>
              </div>
              <div class="step-info">
                <span class="step-number">Step 03</span>
                <h3 class="step-title">Personalize Your Potential with Satvarth</h3>
                <p> Dreams don’t work unless you do.
                  Execution separates thinkers from achievers.</p>
                <div class="list-wrapper">
                  <ul class="step-list list col-2">
                    <li><img class="img-fluid" src="images/arrow-right.png" alt="" />Digital PR</li>
                    <li><img class="img-fluid" src="images/arrow-right.png" alt="" />Technical Operations</li>
                    <li><img class="img-fluid" src="images/arrow-right.png" alt="" />Accounting Outsourcing</li>
                  </ul>
                </div>
                <div class="step-image"><img class="img-fluid" src="images/steps/03.png" alt=""></div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="row mt-5 pt-lg-5 justify-content-center">
        <?php
          $exp_devs = $global_settings['expert_developers'] ?? '16+';
          $proj_comp = $global_settings['projects_completed'] ?? '300+';
          $happy_cust = $global_settings['happy_customers'] ?? '100+';
        ?>
        <div class="col-md-4 col-sm-6 mb-4 mb-md-0">
          <div class="counter counter-style-2 h-100">
            <div class="counter-number">
                <span class="timer mb-0" data-to="<?= getCounterNumber($exp_devs) ?>" data-speed="2000"><?= getCounterNumber($exp_devs) ?></span>
                <span class="suffix"><?= strpos($exp_devs, '+') !== false ? '+' : '' ?></span>
            </div>
            <div class="counter-info"><span class="counter-title text-white">Expert Developers</span></div>
          </div>
        </div>
        <div class="col-md-4 col-sm-6  mb-4 mb-md-0">
          <div class="counter counter-style-2 h-100">
            <div class="counter-number">
                <span class="timer mb-0" data-to="<?= getCounterNumber($proj_comp) ?>" data-speed="2000"><?= getCounterNumber($proj_comp) ?></span>
                <span class="suffix"><?= strpos($proj_comp, '+') !== false ? '+' : '' ?></span>
            </div>
            <div class="counter-info"><span class="counter-title text-white">Project completed</span></div>
          </div>
        </div>
        <div class="col-md-4 col-sm-6">
          <div class="counter counter-style-2 h-100">
            <div class="counter-number">
                <span class="timer mb-0" data-to="<?= getCounterNumber($happy_cust) ?>" data-speed="2000"><?= getCounterNumber($happy_cust) ?></span>
                <span class="suffix"><?= strpos($happy_cust, '+') !== false ? '+' : '' ?></span>
            </div>
            <div class="counter-info"><span class="counter-title text-white">Happy Customers</span></div>
          </div>
        </div>
      </div>
    </div>
  </section>
  <!--=================================
          Steps -->

  <!--=================================
          FAQ -->
  <section class="space-pt ellipse-top">
    <div class="space-pb ellipse-bottom">
      <div class="container">
        <div class="row">
          <div class="col-md-12 text-center">
            <div class="section-title">
              <span class="sub-title justify-content-center"><img class="img-fluid logoonly" src="images/logoonly.svg"
                  alt="Satvarth Logo"> FAQ</span>
              <h2 class="title mb-0">Frequently Asked Questions</h2>
            </div>
          </div>
        </div>

        <div class="row">
          <?php
          try {
              if (isset($pdo)) {
                  $stmt = $pdo->query("SELECT * FROM faqs WHERE status=1 ORDER BY sort_order ASC, id DESC");
              $faqs = $stmt->fetchAll();
              $total = count($faqs);
              $half = ceil($total / 2);
              $col1 = array_slice($faqs, 0, $half);
              $col2 = array_slice($faqs, $half);
          ?>
          <div class="col-md-6">
            <div class="accordion" id="pgsaccordion">
              <?php foreach ($col1 as $index => $faq): ?>
              <div class="accordion-item">
                <h5 class="accordion-header" id="heading_col1_<?= $faq['id'] ?>">
                  <button class="accordion-button <?= $index === 0 ? '' : 'collapsed' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_col1_<?= $faq['id'] ?>"
                    aria-expanded="<?= $index === 0 ? 'true' : 'false' ?>" aria-controls="collapse_col1_<?= $faq['id'] ?>"><?= htmlspecialchars($faq['question']) ?></button>
                </h5>
                <div id="collapse_col1_<?= $faq['id'] ?>" class="accordion-collapse collapse <?= $index === 0 ? 'show' : '' ?>" aria-labelledby="heading_col1_<?= $faq['id'] ?>"
                  data-bs-parent="#pgsaccordion">
                  <div class="accordion-body"><?= nl2br(htmlspecialchars($faq['answer'])) ?></div>
                </div>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
          <div class="col-md-6 mt-4 mt-md-0">
            <div class="accordion" id="pgsaccordion1">
              <?php foreach ($col2 as $index => $faq): ?>
              <div class="accordion-item">
                <h5 class="accordion-header" id="heading_col2_<?= $faq['id'] ?>">
                  <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_col2_<?= $faq['id'] ?>"
                    aria-expanded="false" aria-controls="collapse_col2_<?= $faq['id'] ?>"><?= htmlspecialchars($faq['question']) ?></button>
                </h5>
                <div id="collapse_col2_<?= $faq['id'] ?>" class="accordion-collapse collapse" aria-labelledby="heading_col2_<?= $faq['id'] ?>"
                  data-bs-parent="#pgsaccordion1">
                  <div class="accordion-body"><?= nl2br(htmlspecialchars($faq['answer'])) ?></div>
                </div>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
          <?php
              }
          } catch(Exception $e) {
              echo '<div class="col-12"><p class="text-white text-center">FAQs currently unavailable.</p></div>';
          }
          ?>
        </div>
      </div>
    </div>
  </section>
  <!--=================================
          FAQ -->

  <!--=================================
          Our Services -->
  <section class="space-pb">
    <div class="container">
      <div class="row gy-4">
        <div class="col-xxl-6 col-lg-8 ">
          <div class="section-title">
            <span class="sub-title"><img class="img-fluid logoonly" src="images/logoonly.svg" alt="Satvarth Logo"> Our Goals</span>
            <h2 class="title"> Our Commitment to the Future</h2>
          </div>
          <div class="ps-xxl-5 ms-0 ms-md-5">
            <p>We all know that nothing moves until someone makes a decision. The first action is always in making the
              decision to proceed. which most people overlook, we don’t do it intentionally or with malice.</p>
          </div>
        </div>
        <div class="col-xxl-3 col-lg-4 col-sm-6">
          <div class="service-wrapper service-style-1">
            <div class="service-inner">
              <div class="service-icon">
                <img class="img-fluid" src="images/svg/services/Process-Automation.svg" alt="">
              </div>
              <div class="bg-icon">
                <img class="img-fluid" src="images/svg/services/color-icon/Process-Automation.svg" alt="">
              </div>
              <div class="service-content">
                <h5 class="service-title"><?= htmlspecialchars($vision_data['title'] ?? 'Our Vision') ?></h5>
                <p>
                  <?= htmlspecialchars($vision_data['content'] ?? 'We strive to innovate, evolve, and deliver solutions that shape a better tomorrow.') ?>
                </p>
                <div class="service-links">
                  <a class="btn-arrow" href="our-vision.php"><svg width="17" height="16" viewBox="0 0 17 16" fill="none"
                      xmlns="http://www.w3.org/2000/svg">
                      <g clip-path="url(#clip0_923_130)">
                        <path
                          d="M8.70801 0.959961L9.29825 2.7665C10.2512 5.68321 12.8308 7.77453 15.8928 8.1128C12.8468 8.37564 10.2578 10.4348 9.3276 13.3343L8.70801 15.2657"
                          stroke="inherit" stroke-width="2" />
                        <path d="M15.7602 8.12158H0.1875" stroke="inherit" stroke-width="2" />
                      </g>
                      <defs>
                        <clipPath id="clip0_923_130">
                          <rect width="15.904" height="14.8437" fill="inherit" transform="translate(0.1875 0.578125)" />
                        </clipPath>
                      </defs>
                    </svg></a>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="col-xxl-3 col-lg-4 col-sm-6">
          <div class="service-wrapper service-style-1">
            <div class="service-inner">
              <div class="service-icon">
                <img class="img-fluid" src="images/svg/services/Mobile-Platforms.svg" alt="">
              </div>
              <div class="bg-icon">
                <img class="img-fluid" src="images/svg/services/color-icon/Mobile-Platforms.svg" alt="">
              </div>
              <div class="service-content">
                <h5 class="service-title"><?= htmlspecialchars($mission_data['title'] ?? 'Our Mission') ?></h5>
                <p>
                  <?= htmlspecialchars($mission_data['content'] ?? 'At Satvarth, our mission is to empower startups, enterprises, and agencies with world-class solutions.') ?>
                </p>
                <div class="service-links">
                  <a class="btn-arrow" href="our-mission.php"><svg width="17" height="16" viewBox="0 0 17 16"
                      fill="none" xmlns="http://www.w3.org/2000/svg">
                      <g clip-path="url(#clip0_923_131)">
                        <path
                          d="M8.70801 0.959961L9.29825 2.7665C10.2512 5.68321 12.8308 7.77453 15.8928 8.1128C12.8468 8.37564 10.2578 10.4348 9.3276 13.3343L8.70801 15.2657"
                          stroke="inherit" stroke-width="2" />
                        <path d="M15.7602 8.12158H0.1875" stroke="inherit" stroke-width="2" />
                      </g>
                      <defs>
                        <clipPath id="clip0_923_131">
                          <rect width="15.904" height="14.8437" fill="inherit" transform="translate(0.1875 0.578125)" />
                        </clipPath>
                      </defs>
                    </svg></a>
                </div>
              </div>
            </div>
          </div>
        </div>

      </div>
    </div>
  </section>


  <!--=================================
          Blog -->
  <section class="space-ptb ellipse-bottom">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-md-10">
          <div class="section-title text-center">
            <span class="sub-title justify-content-center"><img class="img-fluid logoonly" src="images/logoonly.svg"
                alt="">Blog</span>
            <h2 class="title"> Latest news and inspirational stories</h2>
          </div>
        </div>
      </div>
      <div class="row justify-content-center">
        <div class="blog-items grid-wrapper grid-xl-4 grid-md-2 grid-sm-1">
          <?php
          $stmt = $pdo->query("SELECT * FROM blogs ORDER BY id DESC LIMIT 4");
          $latest_blogs = $stmt->fetchAll();
          foreach ($latest_blogs as $blog_item):
            $blog_category = $blog_item['category'] ?? 'General';
            $blog_date = date('F d, Y', strtotime($blog_item['created_at']));
            $blog_image = $blog_item['image'] ? $blog_item['image'] : 'images/blog/01.jpg';
            $blog_id = $blog_item['id'];
            ?>
            <div class="blog-post-wrapper blog-style-1">
              <div class="blog-post-info">
                <div class="post-meta">
                  <div class="post-meta-date"><?= htmlspecialchars($blog_date) ?></div>
                </div>
                <h5 class="post-title" style="font-size: 18px;"><a
                    href="blog/post/<?= urlencode($blog_item['slug'] ?? '') ?>" aria-label="<?= htmlspecialchars($blog_item['title']) ?>"><?= htmlspecialchars($blog_item['title']) ?></a></h5>
              </div>
              <div class="blog-post-img">
                <a href="blog/post/<?= urlencode($blog_item['slug'] ?? '') ?>">
                  <img class="img-fluid" src="<?= htmlspecialchars($blog_image) ?>"
                    alt="<?= htmlspecialchars($blog_item['title']) ?>"
                    style="height: 250px; width: 100%; object-fit: cover;" />
                </a>
              </div>
              <div class="blog-action-info">
                <h5 class="post-category"><a
                    href="blog/post/<?= urlencode($blog_item['slug'] ?? '') ?>" aria-label="<?= htmlspecialchars($blog_category) ?>"><?= htmlspecialchars($blog_category) ?></a></h5>
                <div class="post-link">
                  <a class="btn-arrow" href="blog/post/<?= urlencode($blog_item['slug'] ?? '') ?>"><svg width="17" height="16"
                      viewBox="0 0 17 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                      <g clip-path="url(#clip0_923_144)">
                        <path
                          d="M8.70801 0.959961L9.29825 2.7665C10.2512 5.68321 12.8308 7.77453 15.8928 8.1128C12.8468 8.37564 10.2578 10.4348 9.3276 13.3343L8.70801 15.2657"
                          stroke="inherit" stroke-width="2" />
                        <path d="M15.7602 8.12158H0.1875" stroke="inherit" stroke-width="2" />
                      </g>
                      <defs>
                        <clipPath id="clip0_923_144">
                          <rect width="15.904" height="14.8437" fill="inherit" transform="translate(0.1875 0.578125)" />
                        </clipPath>
                      </defs>
                    </svg></a>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="row mt-5">
        <div class="col-12 text-center">
          <a class="btn btn-effect" href="blog">
            <span>Read More Blogs</span>
            <svg width="20" height="22" viewBox="0 0 20 22" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
              <g clip-path="url(#clip0_59_257_3_b)">
                <path
                  d="M19.4854 11.4293L17.0513 12.221C13.1214 13.4993 10.3036 16.9595 9.84784 21.0668C9.49371 16.981 6.71926 13.5081 2.81255 12.2604L0.210283 11.4293"
                  stroke="white" stroke-width="2" />
                <path d="M9.83594 20.8889L9.83594 0" stroke="white" stroke-width="2" />
              </g>
              <defs>
                <clipPath id="clip0_59_257_4_b">
                  <rect width="21.3333" height="20" fill="white" transform="translate(20) rotate(90)" />
                </clipPath>
              </defs>
            </svg>
          </a>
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
