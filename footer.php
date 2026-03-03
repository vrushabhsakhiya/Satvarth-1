<?php
define('DEFAULT_PHONE', '+91 9327429653');
$global_settings = $global_settings ?? [];
if (empty($global_settings)) {
  try {
    $db_path = __DIR__ . '/admin/database.sqlite';
    if (file_exists($db_path)) {
      $pdo_sys = new PDO("sqlite:" . $db_path);
      $pdo_sys->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
      $stmt_sys = $pdo_sys->query("SELECT * FROM settings WHERE id = 1");
      $global_settings = $stmt_sys->fetch(PDO::FETCH_ASSOC);
    }
  } catch (Exception $e) {
    // Silently fail if settings can't be loaded; defaults will be used.
  }
}
?>
<!--=================================
      Site Footer -->
<footer class="site-footer footer-dark">
  <div class="footer-main">
    <div class="container">
      <div class="row">
        <div class="col-xl-3 col-md-5">
          <div class="widget widget-address-info">
            <h5 class="widget-title">Where To Find Us</h5>
            <ul class="address-info-list">
              <li><i class="icon"><img class="img-fluid" src="<?= $site_root ?>/images/svg/address-info-contacts.svg" alt="Address Icon" aria-hidden="true" /></i><span
                  class="info"><span>
                    <?= htmlspecialchars($global_settings['address'] ?? 'Kasturi Pride, SP RingRoad Ahmedabad, GJ, 382350') ?>
                  </span></span></li>
              <li><i class="icon"><img class="img-fluid" src="<?= $site_root ?>/images/svg/address-info-headphone.svg" alt="Phone Icon" aria-hidden="true" /></i><span
                  class="info"><span>
                    <?= htmlspecialchars($global_settings['phone_number'] ?? DEFAULT_PHONE) ?>
                  </span>
                  <?= htmlspecialchars($global_settings['business_hours'] ?? 'Mon-fri 9:30am 6:30pm') ?>
                </span></li>
              <li><i class="icon"><img class="img-fluid" src="<?= $site_root ?>/images/svg/address-info-email.svg" alt="Email Icon" aria-hidden="true" /></i><span
                  class="info"><span>
                    <?= htmlspecialchars($global_settings['email_address'] ?? 'Info@satvarthsolutions.com') ?>
                  </span>24x7 online support</span></li>
            </ul>
          </div>
        </div>
        <div class="col-xl-5 col-md-7">
          <div class="widget">
            <h5 class="widget-title">Newsletter</h5>
            <div class="widget widget-newsletter mb-4 pb-2">
              <form id="newsletter-form" class="newsletter-form">
                <input type="email" id="newsletter-email" class="form-control" placeholder="Enter Your Email" required>
                <button type="submit" id="subscribe-btn" class="subscribe-btn"><i class="fa-solid fa-paper-plane"></i></button>
              </form>
              <div id="newsletter-msg" style="display: none;"></div>
            </div>
            <div class="widget widget-menu">
              <h6 class="widget-title">Quick Links</h6>
              <ul class="list-unstyled list-col-4 mb-0">
                <li><a href="<?= $site_root ?: '/' ?>">Home</a></li>
                <li><a href="<?= $site_root ?>/about-us">About us</a></li>
                <li><a href="<?= $site_root ?>/service">Service</a></li>
                <li><a href="<?= $site_root ?>/privacy-policy">Privacy Policy</a></li>
                <li><a href="<?= $site_root ?>/terms-and-conditions">Terms & Conditions</a></li>
                <li><a href="<?= $site_root ?>/careers">Careers</a></li>
                <li><a href="<?= $site_root ?>/contact-us">Contact</a></li>
              </ul>
            </div>
          </div>
        </div>
        <div class="col-xl-3 col-md-12 ms-auto">
          <div class="widget widget-info">
            <h5 class="widget-title">Call Center</h5>
            <a class="number" href="tel:<?= htmlspecialchars($global_settings['phone_number'] ?? DEFAULT_PHONE) ?>" aria-label="Call us at <?= htmlspecialchars($global_settings['phone_number'] ?? DEFAULT_PHONE) ?>">
              <?= htmlspecialchars($global_settings['phone_number'] ?? DEFAULT_PHONE) ?>
            </a>
            <h6 class="title">and get a free estimate</h6>
          </div>
          <div class="widget-socail">
            <ul class="socail-icon">
              <li><a href="<?= htmlspecialchars($global_settings['facebook_link'] ?? '#') ?>" aria-label="Facebook"><i
                    class="fa-brands fa-facebook-f" aria-hidden="true"></i></a></li>
              <li><a href="<?= htmlspecialchars($global_settings['google_link'] ?? '#') ?>" aria-label="Google"><i
                    class="fa-brands fa-google" aria-hidden="true"></i></a></li>
              <li><a href="<?= htmlspecialchars($global_settings['twitter_link'] ?? '#') ?>" aria-label="X (Twitter)"><i
                    class="fa-brands fa-x-twitter" aria-hidden="true"></i></a></li>
              <li><a href="<?= htmlspecialchars($global_settings['instagram_link'] ?? '#') ?>" aria-label="Instagram"><i
                    class="fa-brands fa-instagram" aria-hidden="true"></i></a></li>
            </ul>
          </div>
        </div>
      </div>

    </div>
  </div>
  <div class="footer-copyright">
    <div class="container">
      <div class="row align-items-center">
        <div class="col-lg-6">
          <p><a class="footer-logo" href="<?= $site_root ?: '/' ?>"><img class="img-fluid logos" src="<?= $site_root ?>/images/logo6.svg"
                alt="logo" /></a></p>
        </div>
        <div class="col-lg-6 text-lg-end">
          <p>Develop and design by <a href="#">Satvarth Solutions</a></p>
        </div>
      </div>
    </div>
  </div>
</footer>

<!--=================================
      Back To Top -->
<div class="back-to-top">
  <svg class="progress-circle svg-content" width="100%" height="100%" viewBox="-1 -1 102 102">
    <path d="M50,1 a49,49 0 0,1 0,98 a49,49 0 0,1 0,-98" />
  </svg>
</div>

</div>

<div id="whatsapp-widget">
  <div class="whatsapp-textbox" id="whatsapp-text">Need Help? <strong>Chat with us</strong></div>
  <button class="whatsapp-button" onclick="toggleWhatsAppPopup()" aria-label="Toggle WhatsApp chat">
    <i id="whatsapp-icon" class="fab fa-whatsapp" aria-hidden="true"></i>
  </button>
</div>

<div class="whatsapp-popup" id="whatsapp-popup">
  <div class="popup-header">
    <i class="fab fa-whatsapp"></i>
    <div>
      <h4>Start a Conversation</h4>
      <p>Hi! Click one of our member below to chat on <strong>WhatsApp</strong></p>
    </div>
  </div>
  <div class="popup-body">
    <p class="reply-info">The team typically replies in a few minutes.</p>
    <button class="chat-user"
      onclick="window.open('https://wa.me/<?= htmlspecialchars($global_settings['whatsapp_number'] ?? '919999999999') ?>', '_blank')"
      aria-label="Chat with our team on WhatsApp">
      <img src="https://upload.wikimedia.org/wikipedia/commons/6/6b/WhatsApp.svg" alt="WhatsApp Icon" />
      <div>
        <h5 style="color: black;">Team</h5>
        <span><b>Business Developer</b></span>
      </div>
      <i class="fab fa-whatsapp" aria-hidden="true"></i>
    </button>

  </div>
</div>

<script>
  function toggleWhatsAppPopup() {
    const popup = document.getElementById("whatsapp-popup");
    const icon = document.getElementById("whatsapp-icon");
    const text = document.getElementById("whatsapp-text");
    const isOpen = popup.style.display === "block";

    popup.style.display = isOpen ? "none" : "block";
    icon.className = isOpen ? "fab fa-whatsapp" : "fas fa-times";
    text.style.display = isOpen ? "block" : "none";
  }

  // Newsletter AJAX
  document.getElementById('newsletter-form').addEventListener('submit', function(e) {
    e.preventDefault();
    const btn = document.getElementById('subscribe-btn');
    const msg = document.getElementById('newsletter-msg');
    const email = document.getElementById('newsletter-email').value;

    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

    const formData = new FormData();
    formData.append('email', email);

    fetch('<?= $site_root ?>/subscribe.php', {
      method: 'POST',
      body: formData
    })
    .then(response => response.json())
    .then(data => {
      msg.style.display = 'block';
      msg.innerHTML = data.message;
      msg.className = 'mt-2 small ' + (data.status === 'success' ? 'text-success' : 'text-danger');
      if (data.status === 'success') {
        document.getElementById('newsletter-email').value = '';
      }
    })
    .catch(error => {
      msg.style.display = 'block';
      msg.innerHTML = 'An error occurred. Please try again.';
      msg.className = 'mt-2 small text-danger';
    })
    .finally(() => {
      btn.disabled = false;
      btn.innerHTML = '<i class="fa-solid fa-paper-plane"></i>';
    });
  });
</script>

<!--=================================
    Javascript -->
<!-- JS Global Compulsory (Do not remove)-->


<script src="<?= $site_root ?>/js/jquery-3.7.1.min.js"></script>
<script src="<?= $site_root ?>/js/jquery.appear.js" defer></script>
<script src="<?= $site_root ?>/js/popper/popper.min.js" defer></script>
<script src="<?= $site_root ?>/js/bootstrap/bootstrap.min.js" defer></script>
<!-- Page JS Implementing Plugins (Remove the plugin script here if site does not use that feature)-->
<script src="<?= $site_root ?>/js/owl-carousel/owl.carousel.min.js" defer></script>
<script src="<?= $site_root ?>/js/swiper/swiper.min.js" defer></script>
<script src="<?= $site_root ?>/js/swiperanimation/SwiperAnimation.min.js" defer></script>
<script src="<?= $site_root ?>/js/shuffle/shuffle.min.js" defer></script>
<script src="<?= $site_root ?>/js/magnific-popup/jquery.magnific-popup.js" defer></script>
<script src="<?= $site_root ?>/js/counter/jquery.countTo.js" defer></script>
<script src="<?= $site_root ?>/js/gsap.min.js" defer></script>
<script src="<?= $site_root ?>/js/attractHover.js" defer></script>
<script src="<?= $site_root ?>/js/lenis.min.js" defer></script>
<script src="<?= $site_root ?>/js/custom.js" defer></script> <!-- Template Scripts (Do not remove)-->
</body>

</html>
