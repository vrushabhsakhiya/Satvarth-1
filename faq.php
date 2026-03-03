
<?php include_once 'header.php'; // NOSONAR ?>

<?php include_once 'sidepanel.php'; // NOSONAR ?>

      <div class="site-content">

      <div class="container-fluid">
        <div class="item-efftect">
           <div class="efftect overflow-hidden"></div>
           <div class="efftect overflow-hidden"></div>
           <div class="efftect overflow-hidden"></div>
           <div class="efftect overflow-hidden"></div>
           <div class="efftect overflow-hidden"></div>
        </div>
      </div>

        <!--=================================
        Page Header -->
        <div class="inner-header bg-holder" style="background-image: url(images/banner/inner-header/page-header-01.jpg);">
          <div class="container">
            <div class="row  justify-content-center">
              <div class="col-md-12 text-center">
                <h1 class="title">Faq</h1>
                <p>Our Expertise. Know more about what we do</p>
              </div>
            </div>
          </div>
        </div>

        <div class="content-wrapper">

          <!--=================================
          Faq -->
          <section class="space-ptb z-index-2 ellipse-bottom">
            <div class="container">
              <div class="row justify-content-center">
                <div class="col-md-10 text-center">
                  <div class="section-title">
                    <h2 class="title">Frequently Asked Questions</h2>
                    <p>When asked the question, responses will be superficial at best, and at worst, will be what someone else wants for them.</p>
                  </div>
                </div>
              </div>
              <div class="row justify-content-center">
                <div class="col-md-10">
                  <div class="accordion" id="pgsaccordion">
                    <?php
                    try {
                        if (!isset($pdo)) {
                            $db_path = __DIR__ . '/admin/database.sqlite';
                            $pdo = new PDO("sqlite:" . $db_path);
                        }
                        $stmt = $pdo->query("SELECT * FROM faqs WHERE status=1 ORDER BY sort_order ASC, id DESC");
                        $all_faqs = $stmt->fetchAll();
                        if (count($all_faqs) > 0) {
                            foreach ($all_faqs as $index => $faq):
                    ?>
                    <div class="accordion-item">
                      <h5 class="accordion-header" id="headingFAQ_<?= $faq['id'] ?>">
                        <button class="accordion-button <?= $index === 0 ? '' : 'collapsed' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFAQ_<?= $faq['id'] ?>" aria-expanded="<?= $index === 0 ? 'true' : 'false' ?>" aria-controls="collapseFAQ_<?= $faq['id'] ?>">
                          <?= htmlspecialchars($faq['question']) ?>
                        </button>
                      </h5>
                      <div id="collapseFAQ_<?= $faq['id'] ?>" class="accordion-collapse collapse <?= $index === 0 ? 'show' : '' ?>" aria-labelledby="headingFAQ_<?= $faq['id'] ?>" data-bs-parent="#pgsaccordion">
                        <div class="accordion-body"><?= nl2br(htmlspecialchars($faq['answer'])) ?></div>
                      </div>
                    </div>
                    <?php
                            endforeach;
                        } else {
                            echo '<p>No FAQs available at the moment.</p>';
                        }
                    } catch (Exception $e) {
                        echo '<p>FAQs currently unavailable.</p>';
                    }
                    ?>
                  </div>
                </div>
              </div>
            </div>
          </section>
          <!--=================================
          Faq -->

          <!--=================================
          Client Logo -->
          <div class="space-small-ptb z-index-2 bg-black">
            <div class="container-fluid p-0">
              <div class="row g-0">
                <div class="col-md-12">
                  <div class="marquee-wrapper">
                    <div class="marquee-inner">
                      <div class="marquee-item">
                        <span class="icon"><img class="img-fluid" src="images/client-logo/brand-icon1.png" alt="Brand Icon 1" /></span>
                        <span class="title">Web Design</span>
                      </div>
                      <div class="marquee-item">
                        <span class="icon"><img class="img-fluid" src="images/client-logo/brand-icon2.png" alt="Brand Icon 2" /></span>
                        <span class="title">UI/UX Design</span>
                      </div>
                      <div class="marquee-item">
                        <span class="icon"><img class="img-fluid" src="images/client-logo/brand-icon3.png" alt="Brand Icon 3" /></span>
                        <span class="title">Developer</span>
                      </div>
                      <div class="marquee-item">
                        <span class="icon"><img class="img-fluid" src="images/client-logo/brand-icon4.png" alt="Brand Icon 4" /></span>
                        <span class="title">ISO Developer</span>
                      </div>
                      <div class="marquee-item">
                        <span class="icon"><img class="img-fluid" src="images/client-logo/brand-icon5.png" alt="Brand Icon 5" /></span>
                        <span class="title">Digital Agency</span>
                      </div>
                      <div class="marquee-item">
                        <span class="icon"><img class="img-fluid" src="images/client-logo/brand-icon1.png" alt="Brand Icon 1" /></span>
                        <span class="title">Web Design</span>
                      </div>
                      <div class="marquee-item">
                        <span class="icon"><img class="img-fluid" src="images/client-logo/brand-icon2.png" alt="Brand Icon 2" /></span>
                        <span class="title">UI/UX Design</span>
                      </div>
                      <div class="marquee-item">
                        <span class="icon"><img class="img-fluid" src="images/client-logo/brand-icon3.png" alt="Brand Icon 3" /></span>
                        <span class="title">Developer</span>
                      </div>
                      <div class="marquee-item">
                        <span class="icon"><img class="img-fluid" src="images/client-logo/brand-icon4.png" alt="Brand Icon 4" /></span>
                        <span class="title">ISO Developer</span>
                      </div>
                      <div class="marquee-item">
                        <span class="icon"><img class="img-fluid" src="images/client-logo/brand-icon5.png" alt="Brand Icon 5" /></span>
                        <span class="title">Digital Agency</span>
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
          Pricing & Testimonial -->
          <section class="space-pt ellipse-top bg-black z-index-2">
            <div class="space-pb ellipse-bottom">
              <div class="container">
                <div class="row">
                  <div class="col-lg-5">
                    <div class="section-title"><h2 class="title">Choose the plan that’s right for you</h2></div>
                    <div class="ps-xxl-5 ms-0 ms-md-5">
                      <p class="mb-4">It is truly amazing the damage that we, as parents, can inflict on our children. So why do we do it? For the most part, we don’t do it intentionally or with malice.</p>
                        <a class="btn btn-effect" href="#">
                          <span>View All Plan</span>
                          <svg width="20" height="22" viewBox="0 0 20 22" fill="none" xmlns="http://www.w3.org/2000/svg"><g clip-path="url(#clip0_59_253)"><path d="M19.4854 11.4293L17.0513 12.221C13.1214 13.4993 10.3036 16.9595 9.84784 21.0668C9.49371 16.981 6.71926 13.5081 2.81255 12.2604L0.210283 11.4293" stroke="white" stroke-width="2"/><path d="M9.83594 20.8889L9.83594 0" stroke="white" stroke-width="2"/></g><defs><clipPath id="clip0_59_253"><rect width="21.3333" height="20" fill="white" transform="translate(20) rotate(90)"/></clipPath></defs></svg>
                         </a>
                    </div>
                  </div>
                  <div class="col-lg-7 ps-xxl-5">
                    <div class="pgs-accordion pgs-pricing ps-0 ps-lg-5 mt-5 mt-lg-0">
                      <div class="accordion-item">
                        <div class="accordion-header">
                          <div class="package-info">
                            <span class="package-check"><i class="fa-solid fa-check"></i></span>
                            <div class="package-name">
                              <h5 class="package-title">Weekly Package</h5><span class="package-discount">10% Discount</span>
                            </div>
                          </div>
                          <div class="package-price">
                            <h5 class="price">$19</h5><span class="period">/Monthly</span>
                          </div>
                        </div>
                        <div class="accordion-content">
                          <div class="content-inner">
                            <div class="pricing-lists">
                              <ul class="pricing-lists">
                                <li><i class="fa-regular fa-circle-check"></i> Unlimited updates</li>
                                <li><i class="fa-regular fa-circle-check"></i> Custom infrastructure</li>
                                <li><i class="fa-regular fa-circle-check"></i> Custom permissions</li>
                                <li><i class="fa-regular fa-circle-check"></i> Custom infrastructure</li>
                              </ul>
                            </div>
                            <div class="pricing-link">
                              <a href="#"><svg width="17" height="16" viewBox="0 0 17 16" fill="none" xmlns="http://www.w3.org/2000/svg"><g clip-path="url(#clip0_923_1331)"><path d="M8.70801 0.959961L9.29825 2.7665C10.2512 5.68321 12.8308 7.77453 15.8928 8.1128C12.8468 8.37564 10.2578 10.4348 9.3276 13.3343L8.70801 15.2657" stroke="inherit" stroke-width="1"/><path d="M15.7602 8.12158H0.1875" stroke="inherit" stroke-width="1"/></g><defs><clipPath id="clip0_923_1331"><rect width="15.904" height="14.8437" fill="inherit" transform="translate(0.1875 0.578125)"/></clipPath></defs></svg></a>
                            </div>
                          </div>
                        </div>
                      </div>
                      <div class="accordion-item is-active">
                        <div class="accordion-header">
                          <div class="package-info">
                            <span class="package-check"><i class="fa-solid fa-check"></i></span>
                            <div class="package-name">
                              <h5 class="package-title">Weekly Package</h5><span class="package-discount">15% Discount</span>
                            </div>
                          </div>
                          <div class="package-price">
                            <h5 class="price">$29</h5><span class="period">/Monthly</span>
                          </div>
                        </div>
                        <div class="accordion-content">
                          <div class="content-inner">
                            <div class="pricing-lists">
                              <ul class="pricing-lists">
                                <li><i class="fa-regular fa-circle-check"></i> Unlimited updates</li>
                                <li><i class="fa-regular fa-circle-check"></i> Custom infrastructure</li>
                                <li><i class="fa-regular fa-circle-check"></i> Custom permissions</li>
                                <li><i class="fa-regular fa-circle-check"></i> Custom infrastructure</li>
                              </ul>
                            </div>
                            <div class="pricing-link">
                              <a href="#"><svg width="17" height="16" viewBox="0 0 17 16" fill="none" xmlns="http://www.w3.org/2000/svg"><g clip-path="url(#clip0_923_1332)"><path d="M8.70801 0.959961L9.29825 2.7665C10.2512 5.68321 12.8308 7.77453 15.8928 8.1128C12.8468 8.37564 10.2578 10.4348 9.3276 13.3343L8.70801 15.2657" stroke="inherit" stroke-width="1"/><path d="M15.7602 8.12158H0.1875" stroke="inherit" stroke-width="1"/></g><defs><clipPath id="clip0_923_1332"><rect width="15.904" height="14.8437" fill="inherit" transform="translate(0.1875 0.578125)"/></clipPath></defs></svg></a>
                            </div>
                          </div>
                        </div>
                      </div>
                      <div class="accordion-item">
                        <div class="accordion-header">
                          <div class="package-info">
                            <span class="package-check"><i class="fa-solid fa-check"></i></span>
                            <div class="package-name">
                              <h5 class="package-title">Weekly Package</h5><span class="package-discount">18% Discount</span>
                            </div>
                          </div>
                          <div class="package-price">
                            <h5 class="price">$39</h5><span class="period">/Monthly</span>
                          </div>
                        </div>
                        <div class="accordion-content">
                          <div class="content-inner">
                            <div class="pricing-lists">
                              <ul class="pricing-lists">
                                <li><i class="fa-regular fa-circle-check"></i> Unlimited updates</li>
                                <li><i class="fa-regular fa-circle-check"></i> Custom infrastructure</li>
                                <li><i class="fa-regular fa-circle-check"></i> Custom permissions</li>
                                <li><i class="fa-regular fa-circle-check"></i> Custom infrastructure</li>
                              </ul>
                            </div>
                            <div class="pricing-link">
                              <a href="#"><svg width="17" height="16" viewBox="0 0 17 16" fill="none" xmlns="http://www.w3.org/2000/svg"><g clip-path="url(#clip0_923_1333)"><path d="M8.70801 0.959961L9.29825 2.7665C10.2512 5.68321 12.8308 7.77453 15.8928 8.1128C12.8468 8.37564 10.2578 10.4348 9.3276 13.3343L8.70801 15.2657" stroke="inherit" stroke-width="1"/><path d="M15.7602 8.12158H0.1875" stroke="inherit" stroke-width="1"/></g><defs><clipPath id="clip0_923_1333"><rect width="15.904" height="14.8437" fill="inherit" transform="translate(0.1875 0.578125)"/></clipPath></defs></svg></a>
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </section>

        </div>
      </div>

      <?php include_once 'footer.php'; // NOSONAR ?>
