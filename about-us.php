<?php include_once 'header.php'; // NOSONAR ?>
<?php include_once 'sidepanel.php'; // NOSONAR ?>

<style>
  /* Custom horizontal scroll styling for Team section */
  .team-horizontal-scroll {
    display: flex;
    overflow-x: auto;
    gap: 25px;
    padding: 20px 10px 40px 10px;
    scrollbar-width: thin;
    scrollbar-color: #0d6efd #111;
    -webkit-overflow-scrolling: touch;
  }

  .team-horizontal-scroll::-webkit-scrollbar {
    height: 6px;
  }

  .team-horizontal-scroll::-webkit-scrollbar-track {
    background: #111;
    border-radius: 10px;
  }

  .team-horizontal-scroll::-webkit-scrollbar-thumb {
    background: #0d6efd;
    border-radius: 10px;
  }

  .team-scroll-item {
    flex: 0 0 300px;
    transition: transform 0.3s ease;
  }

  .team-scroll-item:hover {
    transform: translateY(-10px);
  }

  .btn-premium-team {
    position: relative;
    padding: 15px 40px;
    background: linear-gradient(45deg, #0d6efd, #00d4ff);
    color: white !important;
    border-radius: 50px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    transition: all 0.4s ease;
    box-shadow: 0 10px 20px rgba(13, 110, 253, 0.3);
    border: none;
    overflow: hidden;
    display: inline-flex;
    align-items: center;
    gap: 12px;
  }

  .btn-premium-team:hover {
    box-shadow: 0 15px 30px rgba(13, 110, 253, 0.5);
    transform: scale(1.05);
  }

  .btn-premium-team i {
    font-size: 1.2rem;
    transition: transform 0.3s ease;
  }

  .btn-premium-team:hover i {
    transform: rotate(90deg);
  }
</style>

<!--=================================
        Page Header -->
<div class="inner-header bg-holder" style="background-image: url('<?= $site_root ?>/images/banner/inner-header/page-header-02.jpg');">
  <div class="container">
    <div class="row  justify-content-center">
      <div class="col-md-12 text-center">
        <h1 class="title">About Satvarth</h1>
        <p>Explore the services we deliver with precision and passion.</p>
      </div>
    </div>
  </div>
</div>

<div class="content-wrapper">

  <!--=================================
          About Info -->
  <section class="space-pt z-index-2">
    <div class="container">
      <div class="row justify-content-between">
        <div class="col-lg-7 mb-5 mb-lg-0">
          <div class="section-title pb-0 pb-lg-4">
            <span class="sub-title"><img class="img-fluid logoonly" src="<?= $site_root ?>/images/logoonly.svg" alt=""> About Us</span>
            <h2 class="title"> Your experience is everything to us </h2>
          </div>
          <div class="row">
            <div class="col-sm-4">
              <img class="img-fluid" src="<?= $site_root ?>/images/about/about-03.jpg" alt="#">
            </div>
            <div class="col-sm-8">
              <p class="ps-lg-3 mt-4 mt-sm-0">You’re not just a user you’re at the heart of everything we do.
                Our team works tirelessly to deliver service you can trust and enjoy.
                If something’s off, we’ll make it right — because your experience matters most.</p>
              <div class="d-flex justify-content-center mt-5 ms-sm-5 ms-0">
                <a class="btn btn-effect" href="team.php">
                  <span>Our Team</span>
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
            </div>
          </div>
          <div class="row mt-4 mt-sm-5">
            <div class="col-sm-6">
              <div class="counter counter-style-1">
                <div class="counter-number"><span class="timer mb-0" data-to="160" data-speed="2000">160</span><span
                    class="suffix">+</span></div>
                <div class="counter-info"><span class="counter-title">Business Peoples</span></div>
              </div>
            </div>
            <div class="col-sm-6">
              <div class="counter counter-style-1">
                <div class="counter-number"><span class="timer mb-0" data-to="100" data-speed="2000">100</span><span
                    class="suffix">%</span></div>
                <div class="counter-info"><span class="counter-title">Customer Satisfaction</span></div>
              </div>
            </div>
          </div>
        </div>
        <div class="col-lg-5">
          <img class="img-fluid ps-lg-5" src="<?= $site_root ?>/images/about/about-01.jpg" alt="#">
        </div>
      </div>
    </div>
  </section>

  <!--=================================
          Client Logo -->
  <div class="space-medium-ptb">
    <div class="container-fluid p-0">
      <div class="row g-0">
        <div class="col-md-12">
          <div class="marquee-wrapper">
            <div class="marquee-inner">
              <div class="marquee-item">
                <span class="icon"><img class="img-fluid" src="<?= $site_root ?>/images/client-logo/brand-icon77.png" alt="" /></span>
                <span class="title">UI/UX Design</span>
              </div>
              <div class="marquee-item">
                <span class="icon"><img class="img-fluid" src="<?= $site_root ?>/images/client-logo/brand-icon33.png" alt="" /></span>
                <span class="title">Python</span>
              </div>
              <div class="marquee-item">
                <span class="icon"><img class="img-fluid" src="<?= $site_root ?>/images/client-logo/brand-icon66.png" alt="" /></span>
                <span class="title">NextJS </span>
              </div>
              <div class="marquee-item">
                <span class="icon"><img class="img-fluid" src="<?= $site_root ?>/images/client-logo/brand-icon44.png" alt="" /></span>
                <span class="title">Accounting </span>
              </div>
              <div class="marquee-item">
                <span class="icon"><img class="img-fluid" src="<?= $site_root ?>/images/client-logo/brand-icon55.png" alt="" /></span>
                <span class="title">ReactJS</span>
              </div>
              <div class="marquee-item">
                <span class="icon"><img class="img-fluid" src="<?= $site_root ?>/images/client-logo/brand-icon22.png" alt="" /></span>
                <span class="title">Web Development </span>
              </div>
              <div class="marquee-item">
                <span class="icon"><img class="img-fluid" src="<?= $site_root ?>/images/client-logo/brand-icon11.png" alt="" /></span>
                <span class="title">Android </span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!--=================================
          History -->
  <section class="space-ptb bg-black ellipse-top overflow-hidden">
    <div class="space-pb ellipse-bottom">
      <div class="container">
        <div class="row">
          <div class="col-lg-5 mb-5 mb-lg-0">
            <div class="sticky-top" style="top: 80px;">
              <div class="section-title">
                <span class="sub-title"><img class="img-fluid logoonly" src="<?= $site_root ?>/images/logoonly.svg" alt=""> Our
                  History</span>
                <h2 class="title">Our Journey</h2>
              </div>
              <p class="mb-5 mb-lg-0 ms-lg-5">True progress begins with a purpose rooted in optimism. While challenges
                shape us, it’s the vision of positive outcomes that drives real, lasting change. Blending resilience
                with aspiration fuels every step of our growth.</p>
            </div>
          </div>
          <div class="col-lg-7">
            <!-- History Items -->
            <div class="history-wrapper">
              <div class="history-year-sm">2021</div>
              <div class="history-info">
                <div class="history-year-lg">2021</div>
                <div class="history-content">
                  <blockquote> <b>The Year of Awakening</b></blockquote>
                  <p>A time of realization. Seed of change were planted.</p>
                </div>
              </div>
            </div>
            <div class="history-wrapper mt-4 mb-4">
              <div class="history-year-sm">2022</div>
              <div class="history-info">
                <div class="history-year-lg">2022</div>
                <div class="history-content">
                  <blockquote><b>The Year of Foundation</b></blockquote>
                  <p>Laying solid groundwork for long term success.</p>
                </div>
              </div>
            </div>
            <div class="history-wrapper mt-4 mb-4">
              <div class="history-year-sm">2023</div>
              <div class="history-info">
                <div class="history-year-lg">2023</div>
                <div class="history-content">
                  <blockquote><b>The Year of Momentum</b></blockquote>
                  <p>Acceleration and growing visibility of wins.</p>
                </div>
              </div>
            </div>
            <div class="history-wrapper">
              <div class="history-year-sm">2024</div>
              <div class="history-info">
                <div class="history-year-lg">2024</div>
                <div class="history-content">
                  <blockquote><b>The Year of Transformation</b></blockquote>
                  <p>Bold action and stepping into authenticity.</p>
                </div>
              </div>
            </div>
            <div class="history-wrapper">
              <div class="history-year-sm">2025</div>
              <div class="history-info">
                <div class="history-year-lg">2025</div>
                <div class="history-content">
                  <blockquote><b>The Year of Alignment and Expansion</b></blockquote>
                  <p>The convergence of choice, discipline and belief.</p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!--=================================
          Our Staff -->
  <section class="space-ptb bg-black z-index-2 overflow-hidden">
    <div class="container">
      <div class="row">
        <div class="col-xxl-6 col-lg-8">
          <div class="section-title mb-lg-4">
            <span class="sub-title"><img class="img-fluid logoonly" src="<?= $site_root ?>/images/logoonly.svg" alt=""> Our Staff</span>
            <h2 class="title mb-0">Driven by passion, defined by excellence.</h2>
          </div>
        </div>
        <div class="col-xxl-6 col-lg-4 align-self-end">
          <p class="mb-0 ps-xxl-5 text-muted">A dedicated group of professionals working seamlessly to bring your vision
            to life.</p>
        </div>
      </div>

      <!-- Side by Side Horizontal Scroll for Full Team -->
      <div class="mt-5">
        <div class="team-horizontal-scroll">
          <?php
          try {
            $db_path = __DIR__ . '/admin/database.sqlite';
            if (file_exists($db_path)) {
              $pdo = new PDO("sqlite:" . $db_path);
              $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
              $stmt = $pdo->query("SELECT * FROM users WHERE show_on_team = 1 ORDER BY id ASC");
              while ($member = $stmt->fetch()):
                $member_id = $member['id'];
                $member_name = htmlspecialchars($member['full_name'] ?: ($member['username'] ?: ''));
                $display_name = !empty($member_name) ? $member_name : 'Team Member';
                $member_pos = htmlspecialchars($member['position'] ?: '--');
                // --- Avatar Pool Logic (Dynamic) ---
                static $male_avatars = null;
                static $female_avatars = null;

                if ($male_avatars === null) {
                  $male_avatars = glob('images/avatar/male/*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE) ?: ['images/profiles/male.png'];
                }
                if ($female_avatars === null) {
                  $female_avatars = glob('images/avatar/female/*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE) ?: ['images/profiles/female.png'];
                }

                if (!empty($member['profile_image']) && filter_var($member['profile_image'], FILTER_VALIDATE_URL) === false && !file_exists($member['profile_image'])) {
                  $image_path = '';
                } else {
                  $image_path = htmlspecialchars($member['profile_image'] ?? '');
                }

                if (empty($image_path)) {
                  if ($member['gender'] == 'female') {
                    $image_path = $female_avatars[$member['id'] % count($female_avatars)];
                  } else {
                    $image_path = $male_avatars[$member['id'] % count($male_avatars)];
                  }
                }

                $fallback_avatar = ($member['gender'] == 'female')
                  ? $female_avatars[0]
                  : $male_avatars[0];
                ?>
                <div class="team-scroll-item">
                  <div class="team-item team-style-1 shadow-sm">
                    <a href="team-single.php?id=<?= $member_id ?>" class="team-img"
                      style="display: block; position: relative; width: 100%; height: 380px; overflow: hidden; background: #111;"
                      aria-label="View profile of <?= $display_name ?>">
                      <img src="<?= $image_path ?>" alt="<?= $display_name ?>"
                        style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover; object-position: center top; display: block;"
                        data-fallback="<?= $fallback_avatar ?>"
                        class="team-member-avatar" />
                      <div class="image-overlay"
                        style="position: absolute; bottom: 0; left: 0; right: 0; pointer-events: none;"><img class="img-fluid"
                          src="<?= $site_root ?>/images/team/symbol1.png" alt="" /></div>
                    </a>
                    <div class="team-info">
                      <a href="team-single.php?id=<?= $member_id ?>" class="team-title" aria-label="View profile of <?= $display_name ?>"><?= $display_name ?></a>
                      <span class="team-destination"><?= $member_pos ?></span>
                    </div>
                  </div>
                </div>
                <?php
              endwhile;
            }
          } catch (Exception $e) {
            echo "Error fetching team.";
          }
          ?>
        </div>

        <!-- Perfect Button for Full Team -->
        <div class="text-center mt-2">
          <a class="btn-premium-team" href="team.php">
            <span>View Full Team</span>
            <i class="fas fa-arrow-right" aria-hidden="true"></i>
          </a>
        </div>
      </div>
    </div>
  </section>

  <!--=================================
          Our Testimonial -->
  <section class="space-pt testimonial-section overflow-hidden bg-black ellipse-top">
    <div class="space-pb ellipse-bottom">
      <div class="container">
        <div class="row justify-content-center">
          <div class="col-md-10">
            <div class="section-title text-center">
              <span class="sub-title justify-content-center"><img class="img-fluid logoonly" src="<?= $site_root ?>/images/logoonly.svg"
                  alt="">Our Testimonial</span>
              <h2 class="title"> Over 50+ clients and 200+ projects across the globe.</h2>
            </div>
          </div>
        </div>
        <div class="row justify-content-start">
          <div class="col-md-11">
            <div class="owl-carousel slider-overflow" data-cursor-type="text" data-custom-text="Drag"
              data-nav-arrow="false" data-items="2" data-lg-items="1" data-md-items="1" data-sm-items="1"
              data-space="50">
              <?php
              try {
                $db_path = __DIR__ . '/admin/database.sqlite';
                if (file_exists($db_path)) {
                  $pdo = new PDO("sqlite:" . $db_path);
                  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                  $stmt = $pdo->query("SELECT * FROM testimonials ORDER BY id DESC");
                  while ($t = $stmt->fetch()):
                    $client = htmlspecialchars($t['client_name']);
                    $pos = htmlspecialchars($t['position']);
                    $content = htmlspecialchars($t['content']);
                    $rating = (int) $t['rating'];
                    ?>
                    <div class="item">
                      <div class="testimonial-wrapper testimonial-style-2">
                        <div class="testimonial-ratings">
                          <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="fa-<?= $i <= $rating ? 'solid' : 'regular' ?> fa-star"></i>
                          <?php endfor; ?>
                        </div>
                        <div class="testimonial-quote"><img class="img-fluid" src="<?= $site_root ?>/images/quote-icon-01.png" alt="" /></div>
                        <div class="testimonial-content">
                          <p><?= $content ?></p>
                        </div>
                        <div class="testimonial-author">
                          <div class="author-info">
                            <h6 class="author-name"><?= $client ?></h6>
                            <span class="author-position"><?= $pos ?></span>
                          </div>
                        </div>
                      </div>
                    </div>
                    <?php
                  endwhile;
                }
              } catch (Exception $e) {
                echo "Error fetching testimonials.";
              }
              ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

</div>

<?php include_once 'footer.php'; // NOSONAR ?>
<script>
  // Handle team avatar errors without inline event listeners
  document.addEventListener('error', function (e) {
    if (e.target.tagName === 'IMG' && e.target.classList.contains('team-member-avatar')) {
      const fallback = e.target.getAttribute('data-fallback');
      if (fallback && e.target.src !== fallback) {
        e.target.src = fallback;
      }
    }
  }, true);
</script>
