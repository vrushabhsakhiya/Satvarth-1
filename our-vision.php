<?php
include_once 'admin/config.php'; // NOSONAR
include_once 'header.php'; // NOSONAR
include_once 'sidepanel.php'; // NOSONAR
// Fetch Vision Data
$stmt = $pdo->prepare("SELECT * FROM vision_mission WHERE type = 'vision'");
$stmt->execute();
$vision = $stmt->fetch();
?>

<div class="site-content">
    <div class="inner-header bg-holder" style="background-image: url(images/banner/inner-header/page-header-01.jpg);">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-12 text-center">
                    <h1 class="title">
                        <?= htmlspecialchars($vision['title'] ?? 'Our Vision') ?>
                    </h1>
                    <p>Satvarth Solutions - Innovation for the Future</p>
                </div>
            </div>
        </div>
    </div>

    <div class="content-wrapper">
        <section class="space-ptb">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-lg-10 text-center">
                        <div class="section-title">
                            <h2 class="title">
                                <?= htmlspecialchars($vision['title'] ?? 'Our Vision') ?>
                            </h2>
                        </div>
                        <p class="lead" style="font-size: 1.5rem; line-height: 2; color: #ddd;">
                            <?= nl2br(htmlspecialchars($vision['content'] ?? '')) ?>
                        </p>
                        <div class="mt-5">
                            <?php $vision_img = !empty($vision['image']) ? $vision['image'] : 'images/about/about-07.jpg'; ?>
                            <img src="<?= $vision_img ?>" class="img-fluid rounded shadow-lg" alt="Vision">
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>

<?php include_once 'footer.php'; // NOSONAR ?>
