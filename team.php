<?php include_once 'header.php'; // NOSONAR ?>
<?php include_once 'sidepanel.php'; // NOSONAR ?>

<div class="site-content">
  <!--=================================
    Page Header -->
  <div class="inner-header bg-holder" style="background-image: url('<?= $site_root ?>/images/banner/inner-header/page-header-01.jpg');">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-md-12 text-center">
          <h1 class="title">Meet Our Team</h1>
          <p>Building excellence through collaboration and expertise.</p>
        </div>
      </div>
    </div>
  </div>

  <div class="content-wrapper">
    <!--=================================
        Our Staff -->
    <section class="space-ptb">
      <div class="container">
        <div class="row">
          <div class="col-xxl-6 col-lg-8">
            <div class="section-title mb-lg-0">
              <span class="sub-title"><img class="img-fluid logoonly" src="<?= $site_root ?>/images/logoonly.svg" alt="Satvarth Logo"> Our Staff</span>
              <h2 class="title mb-0">Our team is professional, highly skilled, and fully reliable.</h2>
            </div>
          </div>
          <div class="col-xxl-6 col-lg-4 align-self-end">
            <p class="mb-0 ps-xxl-5">We believe that great achievements are born from the synergy of diverse talents
              working towards a common goal.</p>
          </div>
        </div>

        <div class="row mt-xl-5 pt-5">
          <div class="col-md-12">
            <div class="team-boxs grid-wrapper grid-xl-4 grid-lg-3 grid-md-2 grid-sm-2 grid-xs-1">
              <?php
              try {
                $db_path = __DIR__ . '/admin/database.sqlite';
                if (file_exists($db_path)) {
                  $pdo = new PDO("sqlite:" . $db_path);
                  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

                  // Fetch all users marked to show on team page
                  $stmt = $pdo->query("SELECT * FROM users WHERE show_on_team = 1 ORDER BY id ASC");
                  while ($member = $stmt->fetch()):
                    $member_id = $member['id'];
                    $member_name = htmlspecialchars($member['full_name'] ?: ($member['username'] ?: '--'));
                    $member_pos = htmlspecialchars($member['position'] ?: '--');
                    $facebook = htmlspecialchars($member['facebook'] ?? '');
                    $twitter = htmlspecialchars($member['twitter'] ?? ''); // LinkedIN/X
                    $instagram = htmlspecialchars($member['instagram'] ?? '');
                    $github = htmlspecialchars($member['github'] ?? '');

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
                         // The image path exists in DB but not on disk, fallback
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
                    // (already inside <?php block from line 39 - no repeated tag needed)
                    ?>
                    <div class="team-item team-style-1">
                      <div class="team-img"
                        style="cursor: pointer; position: relative; width: 100%; height: 320px; overflow: hidden; background: #111;"
                        onclick="window.location='team-single.php?id=<?= $member_id ?>';">
                        <img src="<?= $image_path ?>" alt="<?= $member_name ?>"
                          style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover; object-position: center top; display: block;"
                          onerror="this.onerror=null; this.src='<?= $fallback_avatar ?>';" />
                        <div class="image-overlay"
                          style="position: absolute; bottom: 0; left: 0; right: 0; pointer-events: none;"><img
                            class="img-fluid" src="<?= $site_root ?>/images/team/symbol1.png" alt="" /></div>
                      </div>
                      <div class="team-info">
                        <a href="team-single.php?id=<?= $member_id ?>" class="team-title"><?= $member_name ?></a>
                        <span class="team-destination"><?= $member_pos ?></span>
                        <div class="team-social">
                          <ul>
                            <?php if (!empty($facebook) && $facebook !== '#'): ?>
                              <li><a href="<?= $facebook ?>"><i class="fab fa-facebook-f"></i></a></li>
                            <?php endif; ?>
                            <?php if (!empty($twitter) && $twitter !== '#'): ?>
                              <li><a href="<?= $twitter ?>"><i class="fab fa-linkedin-in"></i></a></li>
                            <?php endif; ?>
                            <?php if (!empty($instagram) && $instagram !== '#'): ?>
                              <li><a href="<?= $instagram ?>"><i class="fab fa-instagram"></i></a></li>
                            <?php endif; ?>
                            <?php if (!empty($github) && $github !== '#'): ?>
                              <li><a href="<?= $github ?>"><i class="fab fa-github"></i></a></li>
                            <?php endif; ?>
                          </ul>
                        </div>
                      </div>
                    </div>
                    <?php
                  endwhile;
                }
              } catch (Exception $e) {
                echo "<div class='alert alert-danger'>Error loading team members.</div>";
              }
              ?>
            </div>
          </div>
        </div>
      </div>
    </section>
    <!--=================================
        Our Staff -->
  </div>
</div><?php include_once 'footer.php'; // NOSONAR ?>
