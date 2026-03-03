<?php
include_once 'admin/config.php'; // NOSONAR
include_once 'header.php'; // NOSONAR
include_once 'sidepanel.php'; // NOSONAR
// Fetch Mission Data
$stmt = $pdo->prepare("SELECT * FROM vision_mission WHERE type = 'mission'");
$stmt->execute();
$mission = $stmt->fetch();
?>

<div class="site-content">
    <div class="inner-header bg-holder" style="background-image: url(images/banner/inner-header/page-header-02.jpg);">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-12 text-center">
                    <h1 class="title">
                        <?= htmlspecialchars($mission['title'] ?? 'Our Mission') ?>
                    </h1>
                    <p>Satvarth Solutions - Driven by Purpose</p>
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
                                <?= htmlspecialchars($mission['title'] ?? 'Our Mission') ?>
                            </h2>
                        </div>
                        <p class="lead" style="font-size: 1.5rem; line-height: 2; color: #ddd;">
                            <?= nl2br(htmlspecialchars($mission['content'] ?? '')) ?>
                        </p>
                        <div class="mt-5">
                            <?php $mission_img = !empty($mission['image']) ? $mission['image'] : 'images/about/about-01.jpg'; ?>
                            <img src="<?= $mission_img ?>" class="img-fluid rounded shadow-lg" alt="Mission">
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>

<?php include_once 'footer.php'; // NOSONAR ?>
