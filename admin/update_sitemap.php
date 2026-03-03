<?php
require_once 'config.php'; // NOSONAR
requireSuperAdmin();

// --- AUTO-PATCH: SEO Meta Table ---
try {
    $ai = ($db_type === 'mysql') ? "AUTO_INCREMENT" : "AUTOINCREMENT";
    $pk = ($db_type === 'mysql') ? "INT PRIMARY KEY $ai" : "INTEGER PRIMARY KEY $ai";
    $pdo->exec("CREATE TABLE IF NOT EXISTS seo_meta (
        id $pk,
        page_slug TEXT UNIQUE,
        page_title TEXT,
        meta_description TEXT,
        meta_keywords TEXT,
        og_title TEXT,
        og_description TEXT,
        og_image TEXT,
        canonical_url TEXT,
        noindex INTEGER DEFAULT 0,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
} catch (Exception $e) { /* ignored */ }

// --- Robots.txt path ---
$robots_path = __DIR__ . '/../robots.txt';
$sitemap_path = __DIR__ . '/../sitemap.xml';

// --- Handle Actions ---
$message = '';
$msg_type = 'success';

// 1. Sitemap Generation
if (isset($_GET['run']) && $_GET['run'] === 'sitemap') {
    if (generateSitemap($pdo)) {
        $message = 'Sitemap regenerated successfully! All pages, blogs, services, and industries are now indexed.';
    } else {
        $message = 'Failed to generate sitemap. Check file permissions.';
        $msg_type = 'danger';
    }
}

// 2. Save Robots.txt
if (isset($_POST['action']) && $_POST['action'] === 'save_robots') {
    $robots_content = $_POST['robots_content'] ?? '';
    if (file_put_contents($robots_path, $robots_content)) {
        $message = 'robots.txt saved successfully!';
    } else {
        $message = 'Failed to save robots.txt. Check permissions.';
        $msg_type = 'danger';
    }
}

// 3. Save SEO Meta for a page
if (isset($_POST['action']) && $_POST['action'] === 'save_meta') {
    $page_slug = $_POST['page_slug'];
    $page_title = $_POST['page_title'];
    $meta_desc = $_POST['meta_description'];
    $meta_keywords = $_POST['meta_keywords'];
    $og_title = $_POST['og_title'];
    $og_description = $_POST['og_description'];
    $og_image = $_POST['og_image'];
    $canonical_url = $_POST['canonical_url'];
    $noindex = isset($_POST['noindex']) ? 1 : 0;

    // Upsert
    $check = $pdo->prepare("SELECT id FROM seo_meta WHERE page_slug = ?");
    $check->execute([$page_slug]);
    if ($check->fetch()) {
        $stmt = $pdo->prepare("UPDATE seo_meta SET page_title=?, meta_description=?, meta_keywords=?, og_title=?, og_description=?, og_image=?, canonical_url=?, noindex=?, updated_at=CURRENT_TIMESTAMP WHERE page_slug=?");
        $stmt->execute([$page_title, $meta_desc, $meta_keywords, $og_title, $og_description, $og_image, $canonical_url, $noindex, $page_slug]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO seo_meta (page_slug, page_title, meta_description, meta_keywords, og_title, og_description, og_image, canonical_url, noindex) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$page_slug, $page_title, $meta_desc, $meta_keywords, $og_title, $og_description, $og_image, $canonical_url, $noindex]);
    }
    $message = "SEO meta for <strong>" . htmlspecialchars($page_slug) . "</strong> saved!";
    logActivity("SEO Update", "Updated SEO meta for page: $page_slug");
}

// 4. Delete SEO Meta
if (isset($_GET['delete_meta'])) {
    $pdo->prepare("DELETE FROM seo_meta WHERE id = ?")->execute([(int)$_GET['delete_meta']]);
    $message = "SEO meta entry deleted.";
}

/**
 * Helper to append dynamic URLs to sitemap
 */
function appendDynamicSitemapUrls(&$xml, $pdo, $baseUrl) {
    // Dynamic Blogs
    try {
        $blogs = $pdo->query("SELECT id, title, slug, created_at FROM blogs WHERE status = 1 ORDER BY id")->fetchAll();
        $xml .= '  <!-- Blog Posts -->' . PHP_EOL;
        foreach ($blogs as $blog) {
            $slug = $blog['slug'] ?? '';
            $date = date('Y-m-d', strtotime($blog['created_at'] ?? 'now'));
            $xml .= "  <!-- " . htmlspecialchars($blog['title']) . " -->\n  <url>\n    <loc>" . $baseUrl . "blog/post/" . urlencode($slug) . "</loc>\n    <lastmod>{$date}</lastmod>\n    <changefreq>monthly</changefreq>\n    <priority>0.6</priority>\n  </url>\n";
        }
    } catch (Exception $e) { /* ignored */ }

    // Dynamic Services
    try {
        $services = $pdo->query("SELECT id, title, slug FROM services ORDER BY id")->fetchAll();
        $xml .= '  <!-- Services -->' . PHP_EOL;
        $date = date('Y-m-d');
        foreach ($services as $svc) {
            $slug = $svc['slug'] ?? '';
            $xml .= "  <url>\n    <loc>" . $baseUrl . "service/" . urlencode($slug) . "</loc>\n    <lastmod>{$date}</lastmod>\n    <changefreq>monthly</changefreq>\n    <priority>0.7</priority>\n  </url>\n";
        }
    } catch (Exception $e) { /* ignored */ }
    
    // Dynamic Industries
    try {
        $industries = $pdo->query("SELECT name FROM industries ORDER BY id")->fetchAll();
        $xml .= '  <!-- Industries -->' . PHP_EOL;
        $date = date('Y-m-d');
        foreach ($industries as $ind) {
            $xml .= "  <url>\n    <loc>" . $baseUrl . "industry/" . urlencode($ind['name']) . "</loc>\n    <lastmod>{$date}</lastmod>\n    <changefreq>monthly</changefreq>\n    <priority>0.5</priority>\n  </url>\n";
        }
    } catch (Exception $e) { /* ignored */ }

    // Dynamic Case Studies
    try {
        $cases = $pdo->query("SELECT id, title, slug FROM case_studies ORDER BY id")->fetchAll();
        $xml .= '  <!-- Case Studies -->' . PHP_EOL;
        $date = date('Y-m-d');
        foreach ($cases as $cs) {
            $slug = $cs['slug'] ?? '';
            $xml .= "  <!-- " . htmlspecialchars($cs['title']) . " -->\n  <url>\n    <loc>" . $baseUrl . "case-study/" . urlencode($slug) . "</loc>\n    <lastmod>{$date}</lastmod>\n    <changefreq>monthly</changefreq>\n    <priority>0.6</priority>\n  </url>\n";
        }
    } catch (Exception $e) { /* ignored */ }
}

/**
 * Generate Sitemap Function
 */
function generateSitemap($pdo) {
    $baseUrl = "https://www.satvarth.com/";
    $file = __DIR__ . '/../sitemap.xml';
    
    // Delete old sitemap first
    if (file_exists($file)) {
        unlink($file);
    }
    
    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL;
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . PHP_EOL;
    
    // All Static Pages
    $pages = [
        ['url' => '', 'priority' => '1.0', 'changefreq' => 'daily'],
        ['url' => 'about-us', 'priority' => '0.8', 'changefreq' => 'monthly'],
        ['url' => 'service', 'priority' => '0.8', 'changefreq' => 'monthly'],
        ['url' => 'portfolio', 'priority' => '0.7', 'changefreq' => 'weekly'],
        ['url' => 'blog', 'priority' => '0.7', 'changefreq' => 'daily'],
        ['url' => 'contact-us', 'priority' => '0.6', 'changefreq' => 'monthly'],
        ['url' => 'faq', 'priority' => '0.5', 'changefreq' => 'monthly'],
        ['url' => 'careers', 'priority' => '0.5', 'changefreq' => 'weekly'],
        ['url' => 'case-studies', 'priority' => '0.7', 'changefreq' => 'weekly'],
        ['url' => 'team', 'priority' => '0.5', 'changefreq' => 'monthly'],
        ['url' => 'our-mission', 'priority' => '0.5', 'changefreq' => 'monthly'],
        ['url' => 'our-vision', 'priority' => '0.5', 'changefreq' => 'monthly'],
        ['url' => 'office-gallery', 'priority' => '0.4', 'changefreq' => 'monthly'],
    ];
    
    // Check noindex pages to exclude
    $noindex_pages = [];
    try {
        $noi = $pdo->query("SELECT page_slug FROM seo_meta WHERE noindex = 1")->fetchAll(PDO::FETCH_COLUMN);
        $noindex_pages = $noi ?: [];
    } catch (Exception $e) { /* ignored */ }

    foreach ($pages as $page) {
        $slug = $page['url'] ?: 'index.php';
        if (in_array($slug, $noindex_pages)) { continue; }
        $xml .= '  <url>' . PHP_EOL;
        $xml .= '    <loc>' . $baseUrl . $page['url'] . '</loc>' . PHP_EOL;
        $xml .= '    <lastmod>' . date('Y-m-d') . '</lastmod>' . PHP_EOL;
        $xml .= '    <changefreq>' . $page['changefreq'] . '</changefreq>' . PHP_EOL;
        $xml .= '    <priority>' . $page['priority'] . '</priority>' . PHP_EOL;
        $xml .= '  </url>' . PHP_EOL;
    }
    
    appendDynamicSitemapUrls($xml, $pdo, $baseUrl);

    $xml .= '</urlset>';
    
    if (file_put_contents($file, $xml)) {
        return true;
    }
    return false;
}

// --- Fetch data for display ---
$robots_content = file_exists($robots_path) ? file_get_contents($robots_path) : "User-agent: *\nAllow: /\nSitemap: https://www.satvarth.com/sitemap.xml";
$sitemap_exists = file_exists($sitemap_path);
$sitemap_modified = $sitemap_exists ? date('M d, Y h:i A', filemtime($sitemap_path)) : 'Never';
$sitemap_size = $sitemap_exists ? round(filesize($sitemap_path) / 1024, 1) . ' KB' : '0 KB';

// Count URLs in sitemap
$sitemap_url_count = 0;
if ($sitemap_exists) {
    $sitemap_url_count = substr_count(file_get_contents($sitemap_path), '<url>');
}

// Fetch all SEO metas
$all_meta = $pdo->query("SELECT * FROM seo_meta ORDER BY page_slug ASC")->fetchAll(PDO::FETCH_ASSOC);

// SEO Health Check
$seo_issues = [];
$seo_score = 100;

// Check robots.txt
if (!file_exists($robots_path)) {
    $seo_issues[] = ['type' => 'warning', 'msg' => 'No robots.txt file found. Search engines may not crawl your site optimally.'];
    $seo_score -= 15;
}

// Check sitemap freshness
if ($sitemap_exists) {
    $days_old = (time() - filemtime($sitemap_path)) / 86400;
    if ($days_old > 7) {
        $seo_issues[] = ['type' => 'warning', 'msg' => 'Sitemap is over ' . (int)$days_old . ' days old. Consider regenerating it.'];
        $seo_score -= 10;
    }
} else {
    $seo_issues[] = ['type' => 'danger', 'msg' => 'No sitemap.xml found! Generate one immediately.'];
    $seo_score -= 25;
}

// Check meta descriptions for key pages
$key_pages = ['index.php', 'about-us.php', 'service.php', 'contact-us.php', 'blog.php'];
$covered_pages = array_column($all_meta, 'page_slug');
foreach ($key_pages as $kp) {
    if (!in_array($kp, $covered_pages)) {
        $seo_issues[] = ['type' => 'info', 'msg' => "No custom SEO meta configured for <code>$kp</code>."];
        $seo_score -= 5;
    }
}

// Check meta quality
foreach ($all_meta as $m) {
    if (!empty($m['meta_description']) && strlen($m['meta_description']) < 50) {
        $seo_issues[] = ['type' => 'warning', 'msg' => "Meta description for <code>" . htmlspecialchars($m['page_slug']) . "</code> is too short (" . strlen($m['meta_description']) . " chars). Aim for 120-160 characters."];
        $seo_score -= 3;
    }
    if (!empty($m['page_title']) && strlen($m['page_title']) > 60) {
        $seo_issues[] = ['type' => 'warning', 'msg' => "Page title for <code>" . htmlspecialchars($m['page_slug']) . "</code> is too long (" . strlen($m['page_title']) . " chars). Keep under 60."];
        $seo_score -= 3;
    }
}

$seo_score = max(0, min(100, $seo_score));

// Edit mode
$edit_meta = null;
if (isset($_GET['edit_meta'])) {
    $stmt = $pdo->prepare("SELECT * FROM seo_meta WHERE id = ?");
    $stmt->execute([(int)$_GET['edit_meta']]);
    $edit_meta = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>SEO Tools - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .seo-card {
            background: #0f0f0f;
            border: 1px solid #1f1f1f;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 20px;
            transition: border-color 0.3s;
        }
        .seo-card:hover { border-color: #333; }
        .seo-card h5 { color: #fff; margin-bottom: 15px; }

        .stat-box {
            background: #141414;
            border: 1px solid #222;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            transition: transform 0.2s, border-color 0.3s;
        }
        .stat-box:hover { transform: translateY(-2px); border-color: #0dcaf0; }
        .stat-box .stat-value { font-size: 2rem; font-weight: 700; color: #0dcaf0; }
        .stat-box .stat-label { font-size: 0.8rem; color: #888; margin-top: 5px; }

        .score-ring {
            width: 120px; height: 120px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 2rem; font-weight: 700;
            margin: 0 auto 15px;
            position: relative;
        }
        .score-ring::before {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: 50%;
            padding: 6px;
            mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            -webkit-mask-composite: xor;
            mask-composite: exclude;
        }
        .score-good { color: #4fe094; }
        .score-good::before { background: conic-gradient(#4fe094 calc(var(--score) * 1%), #222 0); }
        .score-warn { color: #ffc107; }
        .score-warn::before { background: conic-gradient(#ffc107 calc(var(--score) * 1%), #222 0); }
        .score-bad { color: #ff6b7e; }
        .score-bad::before { background: conic-gradient(#ff6b7e calc(var(--score) * 1%), #222 0); }

        .og-preview {
            background: #fff;
            border-radius: 8px;
            overflow: hidden;
            max-width: 500px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }
        .og-preview-img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            background: #e0e0e0;
            display: flex; align-items: center; justify-content: center;
            color: #999; font-size: 0.9rem;
        }
        .og-preview-body { padding: 12px 16px; }
        .og-preview-body .og-domain { font-size: 0.75rem; color: #999; text-transform: uppercase; }
        .og-preview-body .og-title { font-size: 1rem; font-weight: 700; color: #1a1a2e; margin: 4px 0; }
        .og-preview-body .og-desc { font-size: 0.85rem; color: #666; }

        textarea.code-editor {
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
            background: #0a0a0a !important;
            color: #4fe094 !important;
            border: 1px solid #333 !important;
            line-height: 1.6;
        }

        .char-count { font-size: 0.75rem; }
        .char-ok { color: #4fe094; }
        .char-warn { color: #ffc107; }
        .char-bad { color: #ff6b7e; }
    </style>
</head>
<body>
    <div class="d-flex">
        <?php include_once 'sidebar.php'; // NOSONAR ?>
        <div class="flex-grow-1">
            <style>
                .nav-tab-custom { opacity: 0.6; transition: opacity 0.3s; }
                .nav-tab-custom:hover, .nav-tab-custom:focus { opacity: 1; }
            </style>
            <nav class="navbar px-4 pt-4 pb-0" style="background: #0a0a0a; border-bottom: none; height: 100px;">
                <h2 class="mb-0 fs-4 text-white"><i class="fas fa-cog me-2" style="color: #0dcaf0;"></i> Global Settings</h2>
            </nav>

            <div class="bg-black border-bottom border-dark px-4 pt-2 mb-4 d-flex" style="background: #0a0a0a !important;">
                <?php if(hasPermission('manage_settings')): ?>
                <a href="settings.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top me-1">General Settings</a>
                <a href="branches.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top me-1">Manage Branches</a>
                <a href="update_sitemap.php" class="text-decoration-none px-4 py-2 bg-dark text-white border border-bottom-0 border-dark rounded-top me-1 fw-bold" style="opacity: 1;">SEO & Sitemap</a>
                <a href="legal_settings.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top me-1">Legal Content</a>
                <?php endif; ?>
                <?php if(hasPermission('manage_faqs') || isManager() || isSuperAdmin()): ?>
                <a href="faqs.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top me-1">Manage FAQs</a>
                <?php endif; ?>
                <?php if(isSuperAdmin()): ?>
                <a href="vision_mission.php" class="nav-tab-custom text-decoration-none px-4 py-2 bg-black text-secondary border border-bottom-0 border-dark rounded-top">Vision & Mission</a>
                <?php endif; ?>
            </div>
            
            <div class="px-4 pb-4">

                <?php if (!empty($message)): ?>
                    <div class="alert alert-<?= $msg_type ?> alert-dismissible fade show">
                        <?php
                        $msg_icon = 'info-circle';
                        if ($msg_type === 'success') { $msg_icon = 'check-circle'; }
                        elseif ($msg_type === 'danger') { $msg_icon = 'exclamation-triangle'; }
                        ?>
                        <i class="fas fa-<?= $msg_icon ?> me-2"></i>
                        <?= $message ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- SEO Score & Quick Stats -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="seo-card text-center">
                            <h6 class="text-muted small mb-3">SEO HEALTH SCORE</h6>
                            <?php
                            $score_class = 'score-good';
                            if ($seo_score < 70) { $score_class = 'score-warn'; }
                            if ($seo_score < 40) { $score_class = 'score-bad'; }
                            ?>
                            <div class="score-ring <?= $score_class ?>" style="--score: <?= $seo_score ?>">
                                <?= $seo_score ?>
                            </div>
                            <div class="small text-muted">
                                <?php if ($seo_score >= 80): ?>
                                    <span class="text-success"><i class="fas fa-check me-1"></i>Great!</span>
                                <?php elseif ($seo_score >= 50): ?>
                                    <span class="text-warning"><i class="fas fa-exclamation me-1"></i>Needs Work</span>
                                <?php else: ?>
                                    <span class="text-danger"><i class="fas fa-times me-1"></i>Critical</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-9">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <div class="stat-box">
                                    <div class="stat-value"><?= $sitemap_url_count ?></div>
                                    <div class="stat-label">URLs in Sitemap</div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stat-box">
                                    <div class="stat-value"><?= count($all_meta) ?></div>
                                    <div class="stat-label">Pages with SEO Meta</div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stat-box">
                                    <div class="stat-value"><?= $sitemap_size ?></div>
                                    <div class="stat-label">Sitemap Size</div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stat-box">
                                    <div class="stat-value text-warning" style="font-size:1.5rem;"><?= count($seo_issues) ?></div>
                                    <div class="stat-label">SEO Issues Found</div>
                                </div>
                            </div>
                        </div>

                        <!-- SEO Issues -->
                        <?php if (!empty($seo_issues)): ?>
                        <div class="seo-card mt-3" style="padding: 15px 20px;">
                            <h6 class="small text-muted mb-2"><i class="fas fa-stethoscope me-1"></i> SEO Issues & Recommendations</h6>
                            <div style="max-height: 150px; overflow-y: auto;">
                                <?php foreach ($seo_issues as $issue): ?>
                                    <div class="d-flex align-items-start mb-1">
                                        <?php
                                        $issue_icon = 'info-circle text-info';
                                        if ($issue['type'] === 'danger') { $issue_icon = 'times-circle text-danger'; }
                                        elseif ($issue['type'] === 'warning') { $issue_icon = 'exclamation-triangle text-warning'; }
                                        ?>
                                        <i class="fas fa-<?= $issue_icon ?> me-2 mt-1" style="font-size: 0.75rem;"></i>
                                        <span class="small"><?= $issue['msg'] ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="row">
                    <!-- Left: Sitemap & Robots -->
                    <div class="col-lg-6">
                        <!-- Sitemap Generator -->
                        <div class="seo-card">
                            <h5><i class="fas fa-sitemap me-2 text-primary"></i> Sitemap Generator</h5>
                            <p class="text-muted small mb-3">Regenerate your <code>sitemap.xml</code> to include all latest pages, blogs, services, industries, and case studies for Google indexing.</p>
                            
                            <div class="d-flex justify-content-between align-items-center mb-3 p-3 rounded" style="background: #141414;">
                                <div>
                                    <div class="small text-muted">Last Updated</div>
                                    <div class="fw-bold text-white"><?= $sitemap_modified ?></div>
                                </div>
                                <div>
                                    <div class="small text-muted">URLs Indexed</div>
                                    <div class="fw-bold text-info"><?= $sitemap_url_count ?> pages</div>
                                </div>
                                <div>
                                    <div class="small text-muted">File Size</div>
                                    <div class="fw-bold text-white"><?= $sitemap_size ?></div>
                                </div>
                            </div>

                            <a href="?run=sitemap" class="btn btn-primary w-100 py-2 fw-bold">
                                <i class="fas fa-sync me-2"></i> Regenerate Sitemap
                            </a>
                            <?php if ($sitemap_exists): ?>
                            <div class="d-flex gap-2 mt-2">
                                <a href="../sitemap.xml" target="_blank" class="btn btn-outline-secondary w-100">
                                    <i class="fas fa-external-link-alt me-2"></i> View sitemap.xml
                                </a>
                                <button class="btn btn-outline-info w-100" type="button" data-bs-toggle="collapse" data-bs-target="#sitemapPreview">
                                    <i class="fas fa-code me-2"></i> Preview XML
                                </button>
                            </div>
                            <div class="collapse mt-3" id="sitemapPreview">
                                <label class="form-label small fw-bold text-muted" for="sitemapPreviewText"><i class="fas fa-file-code me-1"></i> sitemap.xml Contents (<?= $sitemap_url_count ?> URLs)</label>
                                <textarea id="sitemapPreviewText" class="form-control code-editor" rows="12" readonly style="font-size: 0.8rem; line-height: 1.5;"><?= htmlspecialchars(file_get_contents($sitemap_path)) ?></textarea>
                            </div>
                            <?php endif; ?>
                        </div>

                        <!-- Robots.txt Editor -->
                        <div class="seo-card">
                            <h5><i class="fas fa-robot me-2 text-warning"></i> Robots.txt Editor</h5>
                            <p class="text-muted small mb-3">Control how search engines crawl your website. Be careful with changes!</p>
                            <form method="POST">
                                <input type="hidden" name="action" value="save_robots">
                                <textarea name="robots_content" class="form-control code-editor mb-3" rows="8"><?= htmlspecialchars($robots_content) ?></textarea>
                                <button type="submit" class="btn btn-warning w-100 py-2 fw-bold text-dark">
                                    <i class="fas fa-save me-2"></i> Save robots.txt
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Right: Meta Tags Manager -->
                    <div class="col-lg-6">
                        <div class="seo-card">
                            <h5><i class="fas fa-tags me-2 text-info"></i> Page Meta Tags Manager</h5>
                            <p class="text-muted small mb-3">Set custom title, description, keywords, and Open Graph data for each page.</p>

                            <form method="POST" id="metaForm">
                                <input type="hidden" name="action" value="save_meta">

                                <div class="mb-3">
                                    <label class="form-label small fw-bold" for="pageSelect">Page</label>
                                    <?php if ($edit_meta): ?>
                                        <input type="text" class="form-control" value="<?= htmlspecialchars($edit_meta['page_slug']) ?>" readonly style="background:#1a1a1a !important; cursor:not-allowed;">
                                        <input type="hidden" name="page_slug" value="<?= htmlspecialchars($edit_meta['page_slug']) ?>">
                                    <?php else: ?>
                                        <select name="page_slug" class="form-select" required id="pageSelect">
                                            <option value="">-- Select Page --</option>
                                            <option value="index.php">Homepage (index.php)</option>
                                            <option value="about-us.php">About Us</option>
                                            <option value="service.php">Services</option>
                                            <option value="portfolio.php">Portfolio</option>
                                            <option value="blog.php">Blog Listing</option>
                                            <option value="contact-us.php">Contact Us</option>
                                            <option value="faq.php">FAQ</option>
                                            <option value="careers.php">Careers</option>
                                        </select>
                                    <?php endif; ?>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label small fw-bold" for="pageTitleInput">Page Title <span class="char-count" id="titleCount">(0/60)</span></label>
                                    <input type="text" name="page_title" class="form-control" id="pageTitleInput" maxlength="80"
                                        placeholder="e.g. Satvarth - Web & Mobile Development Company"
                                        value="<?= htmlspecialchars($edit_meta['page_title'] ?? '') ?>"
                                        oninput="updateCharCount(this, 'titleCount', 60)">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label small fw-bold" for="metaDescInput">Meta Description <span class="char-count" id="descCount">(0/160)</span></label>
                                    <textarea name="meta_description" class="form-control" rows="3" id="metaDescInput" maxlength="300"
                                        placeholder="A compelling description for search results (120-160 chars ideal)"
                                        oninput="updateCharCount(this, 'descCount', 160)"><?= htmlspecialchars($edit_meta['meta_description'] ?? '') ?></textarea>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label small fw-bold" for="metaKeywordsInput">Meta Keywords</label>
                                    <input type="text" id="metaKeywordsInput" name="meta_keywords" class="form-control"
                                        placeholder="web development, mobile app, IT company, satvarth"
                                        value="<?= htmlspecialchars($edit_meta['meta_keywords'] ?? '') ?>">
                                    <div class="small text-muted mt-1">Comma-separated keywords</div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label small fw-bold" for="canonicalUrlInput">Canonical URL</label>
                                    <input type="url" id="canonicalUrlInput" name="canonical_url" class="form-control"
                                        placeholder="https://www.satvarth.com/page"
                                        value="<?= htmlspecialchars($edit_meta['canonical_url'] ?? '') ?>">
                                </div>

                                <h6 class="border-top pt-3 mt-3 text-muted small fw-bold"><i class="fab fa-facebook me-1"></i> Open Graph (Social Sharing)</h6>

                                <div class="mb-3">
                                    <label class="form-label small fw-bold" for="ogTitleInput">OG Title</label>
                                    <input type="text" name="og_title" class="form-control" id="ogTitleInput"
                                        placeholder="Title shown when shared on social media"
                                        value="<?= htmlspecialchars($edit_meta['og_title'] ?? '') ?>"
                                        oninput="updateOGPreview()">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label small fw-bold" for="ogDescInput">OG Description</label>
                                    <textarea name="og_description" class="form-control" rows="2" id="ogDescInput"
                                        placeholder="Description for social media cards"
                                        oninput="updateOGPreview()"><?= htmlspecialchars($edit_meta['og_description'] ?? '') ?></textarea>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label small fw-bold" for="ogImageInput">OG Image URL</label>
                                    <input type="text" name="og_image" class="form-control" id="ogImageInput"
                                        placeholder="https://www.satvarth.com/images/og-banner.jpg"
                                        value="<?= htmlspecialchars($edit_meta['og_image'] ?? '') ?>"
                                        oninput="updateOGPreview()">
                                </div>

                                <!-- OG Preview -->
                                <div class="mb-3">
                                    <div class="form-label small fw-bold text-muted mb-2">Social Media Preview</div>
                                    <div class="og-preview" id="ogPreview">
                                        <div class="og-preview-img" id="ogPreviewImg">
                                            <span>No image set</span>
                                        </div>
                                        <div class="og-preview-body">
                                            <div class="og-domain">satvarth.com</div>
                                            <div class="og-title" id="ogPreviewTitle">Page Title</div>
                                            <div class="og-desc" id="ogPreviewDesc">Page description will appear here...</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" name="noindex" id="noindexCheck"
                                        <?= ($edit_meta['noindex'] ?? 0) ? 'checked' : '' ?>>
                                    <label class="form-check-label text-danger small" for="noindexCheck">
                                        <i class="fas fa-eye-slash me-1"></i> NoIndex (hide from search engines)
                                    </label>
                                </div>

                                <!-- Keyword Suggestions Tool -->
                                <div class="p-3 mb-3 rounded" style="background: rgba(13, 202, 240, 0.05); border: 1px dashed rgba(13, 202, 240, 0.3);">
                                    <h6 class="text-info small fw-bold mb-2"><i class="fas fa-lightbulb me-1"></i> Global & India Ranking Suggestions</h6>
                                    <div class="d-flex flex-wrap gap-1 mb-2">
                                        <button type="button" class="btn btn-sm btn-outline-info" onclick="applyKeywords('India, Best IT Company, Product Development, Software Services, Global IT Solutions')">Top Industry Keywords</button>
                                        <button type="button" class="btn btn-sm btn-outline-info" onclick="applyKeywords('Software Product Engineering, India Best IT Service, Custom Software, Tech Solutions India')">Service Focused</button>
                                        <button type="button" class="btn btn-sm btn-outline-info" onclick="applyKeywords('Top 10 IT Companies India, Global Product Development, Digital Transformation, AI & Web Services')">Global Rank Focus</button>
                                    </div>
                                    <p class="text-muted extra-small mb-0" style="font-size: 0.7rem;">Click to add recommended keywords to your meta tags for better ranking in India.</p>
                                </div>

                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-info w-100 py-2 fw-bold text-dark">
                                        <i class="fas fa-save me-2"></i> <?= $edit_meta ? 'Update' : 'Save' ?> Meta Tags
                                    </button>
                                    <?php if ($edit_meta): ?>
                                        <a href="update_sitemap.php" class="btn btn-outline-secondary py-2 px-4">Cancel</a>
                                    <?php endif; ?>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Saved Meta Tags Table -->
                <?php if (!empty($all_meta)): ?>
                <div class="seo-card">
                    <h5><i class="fas fa-database me-2 text-success"></i> Saved SEO Meta Tags</h5>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>Page</th>
                                    <th>Title</th>
                                    <th>Description</th>
                                    <th>Index</th>
                                    <th>Last Updated</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($all_meta as $meta): ?>
                                <tr>
                                    <td class="fw-bold"><code><?= htmlspecialchars($meta['page_slug']) ?></code></td>
                                    <td>
                                        <div class="small" style="max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                            <?= htmlspecialchars($meta['page_title'] ?: '—') ?>
                                        </div>
                                        <?php
                                        $tl = strlen($meta['page_title'] ?? '');
                                        $tc = $tl <= 60 ? 'char-ok' : 'char-bad';
                                        ?>
                                        <span class="<?= $tc ?> small"><?= $tl ?>/60 chars</span>
                                    </td>
                                    <td>
                                        <div class="small" style="max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                            <?= htmlspecialchars($meta['meta_description'] ?: '—') ?>
                                        </div>
                                        <?php
                                        $dl = strlen($meta['meta_description'] ?? '');
                                        $dc = 'char-bad';
                                        if ($dl >= 120 && $dl <= 160) { $dc = 'char-ok'; }
                                        elseif ($dl > 0) { $dc = 'char-warn'; }
                                        ?>
                                        <span class="<?= $dc ?> small"><?= $dl ?>/160 chars</span>
                                    </td>
                                    <td>
                                        <?php if ($meta['noindex']): ?>
                                            <span class="badge bg-danger">NoIndex</span>
                                        <?php else: ?>
                                            <span class="badge bg-success">Index</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small text-muted"><?= $meta['updated_at'] ?? '—' ?></td>
                                    <td class="text-nowrap">
                                        <a href="?edit_meta=<?= $meta['id'] ?>" class="btn btn-sm btn-outline-info"><i class="fas fa-edit"></i></a>
                                        <a href="?delete_meta=<?= $meta['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete SEO meta for <?= htmlspecialchars($meta['page_slug']) ?>?')"><i class="fas fa-trash"></i></a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Google Search Preview -->
                <div class="seo-card">
                    <h5><i class="fab fa-google me-2 text-primary"></i> Google Search Preview</h5>
                    <p class="text-muted small mb-3">This is how your homepage might appear in Google search results.</p>
                    <div class="p-3 rounded" style="background: #fff; max-width: 600px; border-radius: 10px;">
                        <?php
                        $homepage_meta = null;
                        foreach ($all_meta as $m) {
                            if ($m['page_slug'] === 'index.php') { $homepage_meta = $m; break; }
                        }
                        $preview_title = $homepage_meta['page_title'] ?? 'Satvarth - IT Solutions & Web Development Company';
                        $preview_desc = $homepage_meta['meta_description'] ?? 'Satvarth provides web development, mobile app development, and digital solutions for businesses worldwide.';
                        $preview_url = $homepage_meta['canonical_url'] ?? 'https://www.satvarth.com';
                        ?>
                        <div style="font-size: 0.8rem; color: #202124;">
                            <div style="color: #1a0dab; font-size: 1.1rem; font-weight: 500; cursor: pointer; margin-bottom: 2px;"><?= htmlspecialchars($preview_title) ?></div>
                            <div style="color: #006621; font-size: 0.85rem; margin-bottom: 4px;"><?= htmlspecialchars($preview_url) ?></div>
                            <div style="color: #4d5156; font-size: 0.85rem; line-height: 1.5;"><?= htmlspecialchars(substr($preview_desc, 0, 160)) ?></div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function updateCharCount(el, countId, limit) {
            const len = el.value.length;
            const span = document.getElementById(countId);
            span.textContent = `(${len}/${limit})`;
            if (len === 0) { span.className = 'char-count'; }
            else if (len <= limit) { span.className = 'char-count char-ok'; }
            else { span.className = 'char-count char-bad'; }
        }

        function updateOGPreview() {
            const title = document.getElementById('ogTitleInput')?.value || document.getElementById('pageTitleInput')?.value || 'Page Title';
            const desc = document.getElementById('ogDescInput')?.value || document.getElementById('metaDescInput')?.value || 'Page description will appear here...';
            const imgUrl = document.getElementById('ogImageInput')?.value;

            document.getElementById('ogPreviewTitle').textContent = title;
            document.getElementById('ogPreviewDesc').textContent = desc;

            const imgContainer = document.getElementById('ogPreviewImg');
            if (imgUrl) {
                imgContainer.innerHTML = `<img src="${imgUrl}" style="width:100%;height:200px;object-fit:cover;" onerror="this.parentElement.innerHTML='<span>Image failed to load</span>'">`;
            } else {
                imgContainer.innerHTML = '<span>No image set</span>';
            }
        }

        // Initialize char counts & OG preview on load
        document.addEventListener('DOMContentLoaded', function() {
            const titleInput = document.getElementById('pageTitleInput');
            const descInput = document.getElementById('metaDescInput');
            if (titleInput) { updateCharCount(titleInput, 'titleCount', 60); }
            if (descInput) { updateCharCount(descInput, 'descCount', 160); }
            updateOGPreview();
        });

        function applyKeywords(keywords) {
            const kwInput = document.querySelector('input[name="meta_keywords"]');
            if (kwInput) {
                kwInput.value = keywords;
                kwInput.classList.add('is-valid');
                setTimeout(() => kwInput.classList.remove('is-valid'), 2000);
            }
        }
    </script>
</body>
</html>
