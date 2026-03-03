<?php
// Basic DB setup before output
require_once 'admin/config.php'; // NOSONAR

// Support both slug and id URLs
$slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if (empty($slug) && $id === 0) {
    header("Location: portfolio.php");
    exit;
}

// Fetch by slug or id
if (!empty($slug)) {
    $stmt = $pdo->prepare("SELECT * FROM case_studies WHERE slug = ?");
    $stmt->execute([$slug]);
    $case_study = $stmt->fetch();
    if ($case_study) { $id = $case_study['id']; }
} else {
    $stmt = $pdo->prepare("SELECT * FROM case_studies WHERE id = ?");
    $stmt->execute([$id]);
    $case_study = $stmt->fetch();
}

// Redirect old ?id= URLs to slug URLs for SEO
if ($case_study && !empty($case_study['slug']) && empty($slug)) {
    header("Location: case-study-detail.php?slug=" . urlencode($case_study['slug']), true, 301);
    exit;
}

if (!$case_study) {
    echo "Case Study not found.";
    exit;
}

$image = htmlspecialchars($case_study['image'] ?? 'images/case-studies/01.png');
$image = $image ?: 'images/case-studies/01.png'; // default
$image_full = (strpos($image, 'http') === 0 ? '' : $site_root . '/') . $image;

?>
<?php include_once 'header.php'; // NOSONAR ?>
<?php include_once 'sidepanel.php'; // NOSONAR ?>
<div class="site-content">
    <!--=================================
  Page Header -->
    <div class="inner-header bg-holder" style="background-image: url('<?= $site_root ?>/images/banner/inner-header/page-header-01.jpg');">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-12 text-center">
                    <h1 class="title">
                        <?= htmlspecialchars($case_study['title']) ?>
                    </h1>
                    <p>Industry:
                        <?= htmlspecialchars($case_study['category']) ?>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="content-wrapper">

        <!--=================================
   Case Study Detail -->
        <section class="space-ptb ellipse-bottom">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-lg-10">
                        <div class="blog-single format-standard">
                            <div class="post-content-header">
                                <h3 class="post-title">
                                    <?= htmlspecialchars($case_study['title']) ?>
                                </h3>

                                <div
                                    class="blog-single-info d-flex flex-wrap align-items-center justify-content-between mt-4 mb-4">
                                    <div class="blog-author d-flex align-items-center">
                                        <div class="blog-info">
                                            <h6 class="author-name mb-0">Category</h6>
                                            <p class="mb-0 text-primary fw-bold">
                                                <?= htmlspecialchars($case_study['category']) ?>
                                            </p>
                                        </div>
                                    </div>
                                    <?php if (!empty($case_study['client_name'])): ?>
                                        <div class="blog-author d-flex align-items-center ms-4">
                                            <div class="blog-info">
                                                <h6 class="author-name mb-0">Client Name</h6>
                                                <p class="mb-0 fw-bold">
                                                    <?= htmlspecialchars($case_study['client_name']) ?>
                                                </p>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($case_study['project_date'])): ?>
                                        <div class="blog-author d-flex align-items-center ms-4">
                                            <div class="blog-info">
                                                <h6 class="author-name mb-0">Project Date</h6>
                                                <p class="mb-0 fw-bold">
                                                    <?php
                                                    $p_date = $case_study['project_date'];
                                                    if (!empty($p_date)) {
                                                        $timestamp = strtotime($p_date);
                                                        echo $timestamp ? date('F Y', $timestamp) : htmlspecialchars($p_date);
                                                    }
                                                    ?>
                                                </p>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                    <div class="d-flex align-items-center">
                                        <?php if (!empty($case_study['link']) && $case_study['link'] !== '#'): ?>
                                            <a href="<?= htmlspecialchars($case_study['link']) ?>" target="_blank"
                                                class="btn btn-outline-primary btn-sm me-3">
                                                <i class="fas fa-external-link-alt"></i> Visit Live Project
                                            </a>
                                        <?php endif; ?>

                                        <div class="social-icon m-0 d-flex align-items-center">
                                            <p class="mb-0 me-2 ms-2">Share: </p>
                                            <ul class="list-unstyled d-flex m-0 p-0">
                                                <?php $current_url = "http://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; ?>
                                                <li><a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode($current_url) ?>"
                                                        target="_blank" aria-label="Share on Facebook"><i class="fa-brands fa-facebook" aria-hidden="true"></i></a></li>
                                                <li><a href="https://twitter.com/intent/tweet?url=<?= urlencode($current_url) ?>&text=<?= urlencode('Project: ' . $case_study['title']) ?>"
                                                        target="_blank" aria-label="Share on X (Twitter)"><i class="fa-brands fa-x-twitter" aria-hidden="true"></i></a></li>
                                                <li><a href="https://www.linkedin.com/shareArticle?url=<?= urlencode($current_url) ?>&title=<?= urlencode($case_study['title']) ?>"
                                                        target="_blank" aria-label="Share on LinkedIn"><i class="fa-brands fa-linkedin" aria-hidden="true"></i></a></li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="blog-image mb-5 text-center">
                                <img class="img-fluid rounded" src="<?= $image_full ?>"
                                    alt="<?= htmlspecialchars($case_study['title']) ?>"
                                    style="max-height: 500px; object-fit: cover;">
                            </div>

                            <div class="post-content">
                                <div class="dropcap dropcap-style-01 m-0">
                                    <h4 class="mb-4">Project Overview</h4>
                                    <p>
                                        <?= nl2br(htmlspecialchars($case_study['description'])) ?>
                                    </p>
                                </div>

                                <?php if (!empty($case_study['challenge'])): ?>
                                    <h4 class="mt-5 mb-4">The Challenge</h4>
                                    <p><?= nl2br(htmlspecialchars($case_study['challenge'])) ?></p>
                                <?php endif; ?>

                                <?php if (!empty($case_study['solution']) || !empty($case_study['technologies'])): ?>
                                    <h4 class="mt-5 mb-4">The Solution & Technologies</h4>
                                    <?php if (!empty($case_study['solution'])): ?>
                                        <p><?= nl2br(htmlspecialchars($case_study['solution'])) ?></p>
                                    <?php endif; ?>
                                    <?php if (!empty($case_study['technologies'])): ?>
                                        <ul class="list list-unstyled d-flex flex-wrap mt-4">
                                            <?php
                                            $tech_list = explode(',', $case_study['technologies']);
                                            foreach ($tech_list as $tech):
                                                $tech = trim($tech);
                                                if (!empty($tech)):
                                                    ?>
                                                    <li class="w-50 mb-3"><i class="far fa-check-circle text-primary me-2" aria-hidden="true"></i>
                                                        <?= htmlspecialchars($tech) ?></li>
                                                    <?php
                                                endif;
                                            endforeach;
                                            ?>
                                        </ul>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="space-ptb" style="background-color: #000; border-top: 1px solid #333;">
            <div class="container">
                <div class="row text-center text-md-start align-items-center">
                    <div class="col-md-8 mb-4 mb-md-0">
                        <h3 class="mb-2 text-white">Need a similar project built for you?</h3>
                        <p class="mb-0 text-white-50">Reach out to our experts and let's discuss your vision.</p>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <a class="btn btn-m btn-light btn-effect" href="contact-us.php">
                            <span>Contact Us</span>
                        </a>
                    </div>
                </div>
            </div>
        </section>

    </div>
</div>
<?php include_once 'footer.php'; // NOSONAR ?>
