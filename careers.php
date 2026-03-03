
<?php include_once 'header.php'; // NOSONAR ?>

<?php include_once 'sidepanel.php'; // NOSONAR ?>


      <div class="site-content">
        <!--=================================
        Page Header -->
        <div class="inner-header bg-holder" style="background-image: url(images/banner/inner-header/page-header-01.jpg);">
          <div class="container">
            <div class="row  justify-content-center">
              <div class="col-md-12 text-center">
                <h1 class="title">Careers</h1>
                <p>Give yourself the power of responsibility.</p>
              </div>
            </div>
          </div>
        </div>

        <div class="content-wrapper">

          <!--  -->

          <!--=================================
          Open positions -->
          <section class="space-ptb">
            <div class="container">
              <div class="row justify-content-center">
                <div class="col-md-10">
                  <div class="section-title text-center">
                    <span class="sub-title justify-content-center"><img class="img-fluid" src="images/subtitle-icon.png" alt="Icon"> Open positions</span>
                    <h2 class="title"> Find Your Job Here</h2>
                  </div>
                </div>
                  <div class="row">
                   <div class="col-lg-12">
                    <div class="find-job-wrapper">
                       <?php
                       require_once 'admin/config.php'; // NOSONAR
                       $stmt_j = $pdo->prepare("SELECT * FROM jobs WHERE status = 1 ORDER BY id DESC");
                       $stmt_j->execute();
                       $career_jobs = $stmt_j->fetchAll();
                       
                       if (count($career_jobs) > 0):
                           foreach ($career_jobs as $cj):
                       ?>
                       <div class="find-job-item">
                          <div class="job-title"><h4 class="awards-name"><?= htmlspecialchars($cj['title']) ?></h4></div>
                          <div class="job-details">
                             <div class="job-image">
                                <?php
                                $job_img = !empty($cj['image']) && file_exists(__DIR__ . '/' . $cj['image']) ? $cj['image'] : 'images/jobs/default.jpg';
                                ?>
                                <img class="img-fluid" src="<?= htmlspecialchars($job_img) ?>" alt="<?= htmlspecialchars($cj['title']) ?>" />
                             </div>
                             <div class="job-content">
                                <div class="job-time"><?= htmlspecialchars($cj['type']) ?></div>
                                <div class="job-location">Location : <span><?= htmlspecialchars($cj['location']) ?></span></div>
                                <div class="job-desc"><?= htmlspecialchars($cj['description']) ?></div>
                                <div class="job-info">
                                   <div class="info-item info-experience">Experience : <span><?= htmlspecialchars($cj['experience'] ?: 'Not Specified') ?></span></div>
                                   <div class="info-item info-salary">Salary : <span><?= htmlspecialchars($cj['salary'] ?: 'Competitive') ?></span></div>
                                   <div class="info-item info-deadline">Deadline : <span><?= $cj['deadline'] ? date('d M Y', strtotime($cj['deadline'])) : 'Open' ?></span></div>
                                </div>
                             </div>
                             <div class="job-action">
                                <a class="btn btn-effect" href="contact-us.php?subject=Job Application: <?= urlencode($cj['title']) ?>">
                                   <span>Apply Now</span>
                                   <svg width="20" height="22" viewBox="0 0 20 22" fill="none" xmlns="http://www.w3.org/2000/svg"><g clip-path="url(#clip0_59_253)_j"><path d="M19.4854 11.4293L17.0513 12.221C13.1214 13.4993 10.3036 16.9595 9.84784 21.0668C9.49371 16.981 6.71926 13.5081 2.81255 12.2604L0.210283 11.4293" stroke="white" stroke-width="2"/><path d="M9.83594 20.8889L9.83594 0" stroke="white" stroke-width="2"/></g><defs><clipPath id="clip0_59_253)_j"><rect width="21.3333" height="20" fill="white" transform="translate(20) rotate(90)"/></clipPath></defs></svg>
                                </a>
                             </div>
                          </div>
                       </div>
                       <?php endforeach; else: ?>
                       <div class="text-center py-5">
                           <h5 class="text-muted">Currently, no open positions are available. Please check back later!</h5>
                       </div>
                       <?php endif; ?>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </section>
          <!--=================================
          Open positions -->

        </div>
      </div>

<?php include_once 'footer.php'; // NOSONAR ?>
