<?php

// Basic DB setup before output
require_once 'admin/config.php'; // NOSONAR

// Support both slug and id URLs
$slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if (empty($slug) && $id === 0) {
    header("Location: blog.php");
    exit;
}

// Fetch blog by slug or id
if (!empty($slug)) {
    $stmt = $pdo->prepare("SELECT * FROM blogs WHERE slug = ?");
    $stmt->execute([$slug]);
    $blog = $stmt->fetch();
    if ($blog) { $id = $blog['id']; }
} else {
    $stmt = $pdo->prepare("SELECT * FROM blogs WHERE id = ?");
    $stmt->execute([$id]);
    $blog = $stmt->fetch();
}

// Redirect old ?id= URLs to slug URLs for SEO
define('REDIRECT_BLOG_DETAIL', "Location: blog-detail.php?slug=");

if ($blog && !empty($blog['slug']) && empty($slug)) {
    header(REDIRECT_BLOG_DETAIL . urlencode($blog['slug']), true, 301);
    exit;
}

// Handle like
if (isset($_POST['action']) && $_POST['action'] === 'like' && $id > 0) {
    $stmt = $pdo->prepare("UPDATE blogs SET likes = likes + 1 WHERE id = ?");
    $stmt->execute([$id]);
    header(REDIRECT_BLOG_DETAIL . urlencode($blog['slug'] ?? ''));
    exit;
}

// Handle comment
if (isset($_POST['submit_comment']) && !empty($_POST['comment_name']) && !empty($_POST['comment_body']) && $id > 0) {
    $stmt = $pdo->prepare("INSERT INTO blog_comments (blog_id, name, email, comment) VALUES (?, ?, ?, ?)");
    $stmt->execute([$id, $_POST['comment_name'], $_POST['comment_email'] ?? '', $_POST['comment_body']]);
    header(REDIRECT_BLOG_DETAIL . urlencode($blog['slug'] ?? '') . "&msg=Comment Added");
    exit;
}

if (!$blog) {
    echo "Blog not found.";
    exit;
}

$image = htmlspecialchars($blog['image'] ?? 'images/blog/01.jpg');
$image = $image ?: 'images/blog/01.jpg'; // default
$image_full = (strpos($image, 'http') === 0 ? '' : $site_root . '/') . $image;

// Fetch comments
$stmt_comments = $pdo->prepare("SELECT * FROM blog_comments WHERE blog_id = ? ORDER BY id DESC");
$stmt_comments->execute([$id]);
$comments = $stmt_comments->fetchAll();

?>
<?php include_once 'header.php'; // NOSONAR ?>
<?php include_once 'sidepanel.php'; // NOSONAR ?>
<div class="site-content">
  <div class="inner-header bg-holder" style="background-image: url('<?= $site_root ?>/images/banner/inner-header/page-header-01.jpg');">
    <div class="container">
      <div class="row  justify-content-center">
        <div class="col-md-12 text-center">
          <h1 class="title text-white"><?= htmlspecialchars($blog['title']) ?></h1>
        </div>
      </div>
    </div>
  </div>

  <div class="content-wrapper" style="background-color: #0b0b0b;">
    <section class="space-ptb ellipse-bottom">
      <div class="container">
        <div class="row justify-content-center">
          <div class="col-lg-10 text-white">
            <div class="blog-single format-standard">
              <div class="post-content-header">


                                    <h2 class="text-white mb-2 fw-bold" style="font-size: 2.8rem; line-height: 1.2;">
                                        <?= htmlspecialchars($blog['title']) ?>
                                    </h2>
                                    <?php if (!empty($blog['subtitle'])): ?>
                                        <h4 class="text-primary mb-4 fw-light" style="font-size: 1.5rem; opacity: 0.8;">
                                            <?= htmlspecialchars($blog['subtitle']) ?>
                                        </h4>
                                    <?php endif; ?>
                                    <div
                                        class="blog-single-info d-flex flex-wrap align-items-center justify-content-between mt-4 mb-4">
                                        <div class="blog-author d-flex align-items-center gap-4">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-user-circle fa-2x text-primary me-2"></i>
                                                <div class="blog-info">
                                                    <h6 class="author-name mb-0">Written by</h6>
                                                    <p class="mb-0 text-white"><?= htmlspecialchars($blog['author']) ?>
                                                    </p>
                                                </div>
                                            </div>

                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-calendar-alt fa-2x text-primary me-2"></i>
                                                <div class="blog-info">
                                                    <h6 class="author-name mb-0">Published On</h6>
                                                    <p class="mb-0 text-white">
                                                        <?= htmlspecialchars(date('F d, Y', strtotime($blog['created_at'] ?? 'now'))) ?>
                                                    </p>
                                                </div>
                                            </div>

                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-tag fa-2x text-primary me-2"></i>
                                                <div class="blog-info">
                                                    <h6 class="author-name mb-0">Category</h6>
                                                    <p class="mb-0 text-white">
                                                        <?= htmlspecialchars($blog['category'] ?? 'General') ?>
                                                    </p>
                                                </div>
                                            </div>
                                        </div>

                                    </div>
                                </div>
                            </div>

                            <div class="blog-post-img mb-4 text-center">
                                <img class="img-fluid radius-10 w-100"
                                    style="max-height: 600px; object-fit: contain; background-color: transparent;" src="<?= $image_full ?>"
                                    alt="<?= htmlspecialchars($blog['title']) ?>" />
                            </div>
                            <div class="blog-post-content mb-5">
                                <div class="post-content-body mb-5" style="font-size: 1.1rem; line-height: 1.8;">
                                    <?= nl2br(htmlspecialchars($blog['content'])) ?>
                                </div>

                                <?php
                                // Fetch subtopics
                                $stmt_sub = $pdo->prepare("SELECT * FROM blog_subtopics WHERE blog_id = ? ORDER BY sort_order ASC, id ASC");
                                $stmt_sub->execute([$id]);
                                $subtopics = $stmt_sub->fetchAll();
                                
                                if ($subtopics): ?>
                                    <style>
                                        .blog-subtopic-item {
                                            transition: transform 0.3s ease;
                                        }
                                        .blog-subtopic-item:hover {
                                            transform: translateY(-5px);
                                        }
                                        .subtopic-img img {
                                            transition: all 0.5s ease;
                                        }
                                        .blog-subtopic-item:hover .subtopic-img img {
                                            box-shadow: 0 15px 30px rgba(0,0,0,0.5) !important;
                                        }
                                        .subtopic-text {
                                            font-family: 'Inter', sans-serif;
                                            color: #ccc !important;
                                        }
                                        .subtopic-text p {
                                            margin-bottom: 1.5rem;
                                        }
                                    </style>
                                    <div class="blog-subtopics-wrapper mt-5">
                                        <?php foreach ($subtopics as $sub): ?>
                                            <div class="blog-subtopic-item mb-5 pb-5" style="border-bottom: 1px solid rgba(255,255,255,0.05);">
                                                <?php if (!empty($sub['title'])): ?>
                                                    <h3 class="text-white mb-2" style="font-weight: 600;"><?= htmlspecialchars($sub['title']) ?></h3>
                                                <?php endif; ?>
                                                <?php if (!empty($sub['subtitle'])): ?>
                                                    <h5 class="text-primary mb-4 fw-light"><?= htmlspecialchars($sub['subtitle']) ?></h5>
                                                <?php endif; ?>

                                                <div class="subtopic-content-area clearfix">
                                                    <?php if ($sub['image']): ?>
                                                        <div class="subtopic-img-container <?= $sub['image_alignment'] === 'right' ? 'float-lg-end ms-lg-4' : 'float-lg-start me-lg-4' ?> mb-3 shadow-lg"
                                                             style="max-width: 45%; min-width: 300px;">
                                                            <img class="img-fluid rounded"
                                                                 src="<?= htmlspecialchars((strpos($sub['image'], 'http') === 0 ? '' : $site_root . '/') . $sub['image']) ?>"
                                                                 alt="<?= htmlspecialchars($sub['title']) ?>"
                                                                 style="border: 1px solid rgba(255,255,255,0.1); width: 100%;">
                                                        </div>
                                                    <?php endif; ?>
                                                    <div class="subtopic-text text-white-50" style="font-size: 1.1rem; line-height: 1.9; text-align: justify; color: rgba(255,255,255,0.7) !important;">
                                                        <?= nl2br($sub['content']) ?>
                                                    </div>
                                                </div>

                                                <!-- Text under image section (Starts full page width) -->
                                                <?php if (!empty($sub['content_below'])): ?>
                                                    <div class="row mt-4">
                                                        <div class="col-12">
                                                            <div class="subtopic-text-below text-white-50" style="font-size: 1.05rem; line-height: 1.8;">
                                                                <?= nl2br($sub['content_below']) ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <div class="d-flex align-items-center justify-content-between mt-5 pt-4 border-top"
                                    style="border-color: rgba(255,255,255,0.1) !important;">
                                    <div>
                                        <style>
                                            .like-btn-circle {
                                                width: 60px;
                                                height: 60px;
                                                border-radius: 50%;
                                                border: none;
                                                background: transparent;
                                                color: #777;
                                                display: flex;
                                                flex-direction: column;
                                                align-items: center;
                                                justify-content: center;
                                                font-size: 0.9rem;
                                                transition: all 0.3s ease;
                                                cursor: pointer;
                                            }

                                            .like-btn-circle:hover {
                                                color: #dc3545;
                                            }

                                            .like-btn-circle i {
                                                font-size: 1.5rem;
                                                color: #dc3545;
                                            }

                                            .like-btn-wrapper {
                                                display: flex;
                                                align-items: center;
                                                gap: 15px;
                                            }
                                        </style>
                                        <div class="like-btn-wrapper">
                                            <button type="button" id="like-btn" class="like-btn-circle"
                                                data-id="<?= $id ?>">
                                                <i class="fas fa-heart"></i>
                                            </button>
                                            <span style="color: #777; font-size: 0.95rem;">(<span
                                                    id="like-count"><?= (int) $blog['likes'] ?></span>)</span>
                                        </div>
                                    </div>

                                    <div class="social-icon m-0 d-flex align-items-center">
                                        <p class="mb-0 me-3">Share this post: </p>
                                        <ul class="list-unstyled d-flex m-0 p-0">
                                            <?php $current_url = "http://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; ?>
                                            <li><a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode($current_url) ?>"
                                                    target="_blank"><i class="fa-brands fa-facebook"></i></a>
                                            </li>
                                            <li><a href="https://twitter.com/intent/tweet?url=<?= urlencode($current_url) ?>&text=<?= urlencode($blog['title']) ?>"
                                                    target="_blank"><i class="fa-brands fa-x-twitter"></i></a>
                                            </li>
                                            <li><a href="https://www.linkedin.com/shareArticle?url=<?= urlencode($current_url) ?>&title=<?= urlencode($blog['title']) ?>"
                                                    target="_blank"><i class="fa-brands fa-linkedin"></i></a>
                                            </li>
                                            <li class="d-md-none"><a
                                                    href="whatsapp://send?text=<?= urlencode($current_url) ?>"><i
                                                        class="fa-brands fa-whatsapp"></i></a></li>
                                        </ul>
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

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const likeBtn = document.getElementById('like-btn');
        if (likeBtn) {
            likeBtn.addEventListener('click', function () {
                const id = this.getAttribute('data-id');
                const cntSpan = document.getElementById('like-count');

                const formData = new FormData();
                formData.append('id', id);

                fetch('<?= $site_root ?>/blog-like.php', {
                    method: 'POST',
                    body: formData
                })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            cntSpan.textContent = data.likes;
                        } else if (data.message) {
                            // Optional: alert user if they already liked it
                            console.log(data.message);
                        }
                    })
                    .catch(err => console.error(err));
            });
        }
    });
</script>

<?php include_once 'footer.php'; // NOSONAR ?>
