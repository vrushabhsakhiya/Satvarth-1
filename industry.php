<?php
require_once 'admin/config.php'; // NOSONAR
$cat = isset($_GET['cat']) ? $_GET['cat'] : '';

if (empty($cat)) {
    header('Location: portfolio.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM case_studies WHERE category = ? ORDER BY id DESC");
$stmt->execute([$cat]);
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch industry details from the new table
$stmt_ind = $pdo->prepare("SELECT * FROM industries WHERE name = ?");
$stmt_ind->execute([$cat]);
$industry_data = $stmt_ind->fetch(PDO::FETCH_ASSOC);

$safe_cat = htmlspecialchars($cat);
$banner_bg = "images/banner/banner-02/bg.jpg";
if ($industry_data && !empty($industry_data['banner_image'])) {
    $banner_bg = htmlspecialchars($industry_data['banner_image']);
}
$banner_bg_full = (strpos($banner_bg, 'http') === 0 ? '' : $site_root . '/') . $banner_bg;

$ind_desc = "Delivering innovative technology solutions that improve outcomes, streamline operations, and ensure compliance within the " . $safe_cat . " industry.";
if ($industry_data && !empty(trim($industry_data['description']))) {
    $ind_desc = htmlspecialchars(trim($industry_data['description']));
}
?>
<?php include_once 'header.php'; // NOSONAR ?>
<?php include_once 'sidepanel.php'; // NOSONAR ?>

<!--=================================
        Industry Banner -->
<div class="main-banner main-banner-2" style="position: relative; overflow: hidden;">
    <!-- Right side image with gradient blend -->
    <div class="d-none d-lg-block"
        style="position: absolute; top: 0; right: 0; width: 60%; height: 100%; background-image: url('<?= $banner_bg_full ?>'); background-size: cover; background-position: center left; z-index: 0;">
    </div>
    <div class="d-none d-lg-block"
        style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: linear-gradient(to right, #040404 45%, rgba(4,4,4,0.8) 55%, transparent 70%); z-index: 1;">
    </div>

    <!-- Mobile full background fallback -->
    <div class="d-block d-lg-none"
        style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; background-image: url('<?= $banner_bg_full ?>'); background-size: cover; background-position: center; opacity: 0.3; z-index: 0;">
    </div>

    <div class="banner-inner" style="position: relative; z-index: 2;">
        <div class="container">
            <div class="row">
                <div class="col-md-12">
                    <div class="banner-conent">
                        <span class="sub-title"><img class="img-fluid logoonly" src="<?= $site_root ?>/images/logoonly.svg" alt="">
                            <?= $safe_cat ?> Solutions
                        </span>
                        <h1 class="title mb-2 mb-md-4">Innovating
                            <?= $safe_cat ?>
                        </h1>
                        <div class="conent">
                            <p class="small-text">
                                <?= nl2br($ind_desc) ?>
                            </p>
                        </div>
                        <div class="row justify-content-start align-items-center">
                            <div class="col-lg-3 col-md-4 col-sm-4 order-sm-0 order-2">
                                <a class="btn btn-effect" href="<?= $site_root ?>/contact-us">
                                    <span>Get Consultation</span>
                                    <svg width="20" height="22" viewBox="0 0 20 22" fill="none"
                                        xmlns="http://www.w3.org/2000/svg">
                                        <g clip-path="url(#clip0_59_253)">
                                            <path
                                                d="M19.4854 11.4293L17.0513 12.221C13.1214 13.4993 10.3036 16.9595 9.84784 21.0668C9.49371 16.981 6.71926 13.5081 2.81255 12.2604L0.210283 11.4293"
                                                stroke="white" stroke-width="2" />
                                            <path d="M9.83594 20.8889L9.83594 0" stroke="white" stroke-width="2" />
                                        </g>
                                    </svg>
                                </a>
                            </div>
                            <div class="col-lg-3 col-md-4 col-sm-5 order-sm-0 order-1">
                                <div class="counter counter-style-1 pt-0">
                                    <div class="mb-2">
                                        <img class="img-fluid logoonly" src="<?= $site_root ?>/images/logoonly.svg" alt="Satvarth" style="width: 40px;">
                                    </div>
                                    <div class="counter-number"><span class="timer mb-0"
                                            data-to="<?= count($projects) ?>"
                                            data-speed="2000">
                                            <?= count($projects) ?>
                                        </span><span class="suffix">+</span></div>
                                    <div class="counter-info"><span class="counter-title">Real Projects Work</span>
                                    </div>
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
          Projects in this Industry -->
    <section class="space-ptb">
        <div class="container">
            <div class="row text-center mb-5">
                <div class="col-12">
                    <span class="sub-title justify-content-center"><img class="img-fluid logoonly"
                            src="<?= $site_root ?>/images/logoonly.svg" alt="">
                        Real Project Work
                    </span>
                    <h2 class="title mb-0">Projects under <?= $safe_cat ?> Industry</h2>
                </div>
            </div>

            <?php if (count($projects) > 0): ?>
                <div class="row mt-5 pt-2">
                    <style>
                        .industry-card {
                            border-radius: 15px;
                            overflow: hidden;
                            background: rgba(119, 190, 255, 0.05);
                            transition: all 0.3s ease;
                            height: 100%;
                            border: 1px solid rgba(119, 190, 255, 0.1);
                        }

                        .industry-card:hover {
                            transform: translateY(-5px);
                            box-shadow: 0 10px 30px rgba(119, 190, 255, 0.2);
                        }

                        .card-img-top {
                            width: 100%;
                            height: 250px;
                            object-fit: cover;
                        }

                        .btn-gradient-pill {
                            background: linear-gradient(135deg, #0dcaf0 0%, #007bff 100%);
                            color: #fff;
                            border: none;
                            border-radius: 50px;
                            padding: 10px 25px;
                            font-weight: 700;
                            text-transform: uppercase;
                            font-size: 11px;
                            letter-spacing: 1px;
                            transition: all 0.3s ease;
                            display: inline-flex;
                            align-items: center;
                            gap: 10px;
                            text-decoration: none !important;
                            width: fit-content;
                        }

                        .btn-gradient-pill:hover {
                            transform: translateY(-2px);
                            box-shadow: 0 5px 15px rgba(13, 202, 240, 0.4);
                            color: #fff;
                        }
                    </style>

                    <?php foreach ($projects as $project):
                        $title = htmlspecialchars($project['title']);
                        $desc = htmlspecialchars(substr($project['description'] ?? '', 0, 120)) . '...';
                        $img = htmlspecialchars($project['image'] ?: 'images/case-studies/01.png');
                        
                        // Use Friendly URL if slug exists
                        $link = !empty($project['slug'])
                            ? $site_root . '/case-study/' . $project['slug']
                            : $site_root . '/case-study-detail.php?id=' . $project['id'];
                        ?>
                        <div class="col-lg-4 col-md-6 mb-4">
                            <div class="industry-card">
                                <a href="<?= $link ?>" class="d-block h-100" style="text-decoration: none;">
                                    <img src="<?= (strpos($img, 'http') === 0 ? '' : $site_root . '/') . $img ?>" class="card-img-top" alt="<?= $title ?>">
                                    <div class="p-4 bg-dark text-white"
                                        style="height: calc(100% - 250px); display: flex; flex-direction: column;">
                                        <h4 class="text-white mb-3">
                                            <?= $title ?>
                                        </h4>
                                        <p class="mb-4 flex-grow-1" style="color: #bbb;">
                                            <?= $desc ?>
                                        </p>
                                        <span class="btn-gradient-pill mt-auto">
                                            Read Case Study <i class="fas fa-arrow-right"></i>
                                        </span>
                                    </div>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center w-100">
                    <p style="font-size: 1.2rem; color: #888;">We are currently updating our portfolio for
                        <?= $safe_cat ?>. Check back soon!
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!--=================================
          Call to Action -->
    <section class="space-ptb bg-black">
        <div class="container">
            <div class="row justify-content-center text-center">
                <div class="col-lg-8">
                    <div class="section-title">
                        <span class="sub-title justify-content-center"><img class="img-fluid logoonly"
                                src="<?= $site_root ?>/images/logoonly.svg" alt=""> Get Started</span>
                        <h2 class="title text-white">Ready to Modernize Your
                            <?= $safe_cat ?> Operations?
                        </h2>
                        <p class="mb-4 text-white-50">Let's discuss how our technology solutions can improve outcomes
                            and streamline your operations.</p>
                        <a class="btn btn-effect me-3" href="<?= $site_root ?>/contact-us">
                            <span>Schedule Consultation</span>
                            <svg width="20" height="22" viewBox="0 0 20 22" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
                                <g clip-path="url(#clip0_59_257)">
                                    <path
                                        d="M19.4854 11.4293L17.0513 12.221C13.1214 13.4993 10.3036 16.9595 9.84784 21.0668C9.49371 16.981 6.71926 13.5081 2.81255 12.2604L0.210283 11.4293"
                                        stroke="white" stroke-width="2" />
                                    <path d="M9.83594 20.8889L9.83594 0" stroke="white" stroke-width="2" />
                                </g>
                            </svg>
                        </a>
                        <a class="btn btn-outline-light" href="<?= $site_root ?>/portfolio">View All Projects</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

</div>

<?php include_once 'footer.php'; // NOSONAR ?>
