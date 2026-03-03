<?php
require_once 'admin/config.php'; // NOSONAR
include_once 'header.php'; // NOSONAR 
?>
<?php
// Fetch branches from the database
$branches = [];
try {
  $stmt_branches = $pdo->query("SELECT * FROM branches ORDER BY id ASC");
  $branches = $stmt_branches->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
  // Graceful fallback if any issue occurs
}
// Fetch services for the form
$services_list = [];
try {
  $stmt_services = $pdo->query("SELECT title FROM services ORDER BY title ASC");
  $services_list = $stmt_services->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) { /* fallback */ }
?>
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
  <div class="inner-header bg-holder" style="background-image: url('<?= $site_root ?>/images/banner/inner-header/page-header-01.jpg');">
    <div class="container">
      <div class="row  justify-content-center">
        <div class="col-md-12 text-center">
          <h1 class="title">Contact us</h1>
          <p>Let success motivate you.</p>
        </div>
      </div>
    </div>
  </div>
  <div class="content-wrapper">

    <!--=================================
          Contact Us -->
    <section class="space-ptb z-index-2">
      <div class="container">
        <div class="row">
          <div class="col-xl-6 col-lg-5">
            <div class="section-title is-sticky">
              <span class="sub-title"><img class="img-fluid logoonly" src="<?= $site_root ?>/images/logoonly.svg" alt="Satvarth Logo"> Our
                Direction</span>
              <h2 class="title">We’re here to help you shape your digital future. Let’s connect. </h2>
              <p>A dream becomes a plan when you write it down. A plan becomes real when you act.</p>
            </div>
          </div>
          <div class="col-xl-6 col-lg-7">
            <div class="location-items grid-wrapper grid-xl-2 grid-lg-2 grid-md-2 grid-sm-2 grid-xs-1">
              <?php foreach ($branches as $branch): ?>
                <div class="location-wrapper location-style-1 bg-black">
                  <div class="location-inner">
                    <div class="location-info">
                      <div class="city-image">
                        <img class="img-fluid" src="<?= htmlspecialchars($branch['image']) ?>" alt="<?= htmlspecialchars($branch['name']) ?> Branch">
                      </div>
                      <div class="city-info">
                        <h5 class="city-name"><a href="#" aria-label="View details for <?= htmlspecialchars($branch['name']) ?> branch"><?= htmlspecialchars($branch['name']) ?></a></h5>
                        <div class="city-location">
                          <div class="location-item">
                            <i class="icon"><img class="img-fluid" src="<?= $site_root ?>/images/icon-location.png" alt="Location Icon" aria-hidden="true"></i>
                            <div class="list-label"><?= htmlspecialchars($branch['address']) ?></div>
                          </div>
                          <div class="location-item">
                            <i class="icon"><img class="img-fluid" src="<?= $site_root ?>/images/icon-phone-call.png" alt="Phone Icon" aria-hidden="true"></i>
                            <div class="list-label"><?= htmlspecialchars($branch['phone']) ?></div>
                          </div>
                          <div class="location-item">
                            <i class="icon"><img class="img-fluid" src="<?= $site_root ?>/images/icon-email.png" alt="Email Icon" aria-hidden="true"></i>
                            <div class="list-label"><?= htmlspecialchars($branch['email']) ?></div>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>
    </section>
    <!--=================================
          Contact Us -->

    <!--=================================
          Contact Us -->
    <section class="space-pt ellipse-top bg-black">
      <div class="space-pb ellipse-bottom">
        <div class="container">
          <div class="row justify-content-center">
            <div class="col-md-10">
              <div class="section-title text-center">
                <span class="sub-title d-flex justify-content-center"><img class="img-fluid logoonly"
                    src="<?= $site_root ?>/images/logoonly.svg" alt="Satvarth Logo"> contact us</span>
                <h2 class="title"> Need assistance? please fill the form </h2>
              </div>
              <div class="form-wrapper">
                <!-- Success/Error Messages -->
                <div id="form-messages" style="display: none; margin-bottom: 20px;">
                  <div id="success-message" class="alert alert-success"
                    style="display: none; padding: 15px; background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; border-radius: 5px;">
                  </div>
                  <div id="error-message" class="alert alert-danger"
                    style="display: none; padding: 15px; background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; border-radius: 5px;">
                  </div>
                </div>

                <form id="contact-form" class="contact-form form-style-border" method="POST" action="contact.php">
                  <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

                  <div class="row">
                    <div class="col-md-4">
                      <input type="text" name="name" class="form-control" placeholder="Name *" aria-label="Name"
                        required>
                    </div>
                    <div class="col-md-4">
                      <input type="email" name="email" class="form-control" placeholder="Email *" aria-label="Email"
                        required>
                    </div>
                    <div class="col-md-4">
                      <input type="text" name="phone" class="form-control" placeholder="Phone" aria-label="Phone">
                    </div>
                    <div class="col-md-6" style="margin-bottom: 20px;">
                      <select name="service" class="form-select" aria-label="Service" style="background: transparent; border: 1px solid rgba(255,255,255,0.1); color: #fff; height: 50px;">
                        <option value="" style="background: #000; color: #fff;">Select Service *</option>
                        <?php foreach ($services_list as $srv): ?>
                          <option value="<?= htmlspecialchars($srv) ?>" style="background: #000; color: #fff;"><?= htmlspecialchars($srv) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <div class="col-md-6">
                      <input type="text" name="subject" class="form-control" placeholder="Subject" aria-label="Subject"
                        style="margin-bottom: 20px;">
                    </div>
                    <div class="col-lg-12">
                      <textarea name="message" class="form-control" rows="6" placeholder="Message *"
                        aria-label="Message" required></textarea>
                    </div>
                    <div class="col-lg-12">
                      <button type="submit" class="btn btn-effect" id="submit-btn">
                        <span id="btn-text">Send Message</span>
                        <span id="btn-loading" style="display: none;">Sending...</span>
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
                      </button>
                    </div>
                  </div>
                </form>
              </div>

              <!-- JavaScript for form handling -->
              <script>
                document.getElementById('contact-form').addEventListener('submit', function (e) {
                  e.preventDefault();

                  const form = this;
                  const formData = new FormData(form);
                  const submitBtn = document.getElementById('submit-btn');
                  const btnText = document.getElementById('btn-text');
                  const btnLoading = document.getElementById('btn-loading');
                  const messagesDiv = document.getElementById('form-messages');
                  const successDiv = document.getElementById('success-message');
                  const errorDiv = document.getElementById('error-message');

                  // Show loading state
                  submitBtn.disabled = true;
                  btnText.style.display = 'none';
                  btnLoading.style.display = 'inline';

                  // Hide previous messages
                  messagesDiv.style.display = 'none';
                  successDiv.style.display = 'none';
                  errorDiv.style.display = 'none';

                  // Send AJAX request
                  fetch('contact.php', {
                    method: 'POST',
                    body: formData
                  })
                    .then(response => {
                      console.log('Response status:', response.status);
                      console.log('Response headers:', response.headers);
                      return response.text();
                    })
                    .then(text => {
                      console.log('Raw response:', text);
                      try {
                        const data = JSON.parse(text);
                        console.log('Parsed data:', data);

                        messagesDiv.style.display = 'block';

                        if (data.success) {
                          successDiv.innerHTML = data.message;
                          successDiv.style.display = 'block';
                          form.reset(); // Clear form on success
                        } else {
                          let errorMsg = data.message;
                          if (data.debug && data.debug.length > 0) {
                            errorMsg += '<br><small>Debug: ' + data.debug.join(', ') + '</small>';
                          }
                          errorDiv.innerHTML = errorMsg;
                          errorDiv.style.display = 'block';
                        }
                      } catch (parseError) {
                        console.error('JSON parse error:', parseError);
                        messagesDiv.style.display = 'block';
                        errorDiv.innerHTML = 'Server response error. Check console for details.<br><small>' + text.substring(0, 200) + '</small>';
                        errorDiv.style.display = 'block';
                      }
                    })
                    .catch(error => {
                      console.error('Fetch error:', error);
                      messagesDiv.style.display = 'block';
                      errorDiv.innerHTML = 'Network error: ' + error.message + '. Check console for details.';
                      errorDiv.style.display = 'block';
                    })
                    .finally(() => {
                      // Reset button state
                      submitBtn.disabled = false;
                      btnText.style.display = 'inline';
                      btnLoading.style.display = 'none';
                    });
                });
              </script>
            </div>
          </div>
        </div>
      </div>
    </section>
    <!--=================================
          Contact Us -->

  </div>
</div>

<?php include_once 'footer.php'; // NOSONAR ?>
