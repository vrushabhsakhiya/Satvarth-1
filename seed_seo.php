<?php
try {
$pdo = new PDO("sqlite:c:/xampp/htdocs/satvarth/admin/database.sqlite");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$page_slug = 'index.php';
$page_title = 'Best IT Company in India for Product & IT Services - Satvarth Solutions';
$meta_desc = 'Satvarth Solutions is India\'s top-ranked IT company for product development and software services. Delivering global-standard tech solutions for growth.';
$meta_keywords = 'India, Best IT Company, Product Development, IT Services India, Global Software Solutions, Satvarth Solutions, Best IT company for product India, software services India';

// Check if exists
$check = $pdo->prepare("SELECT id FROM seo_meta WHERE page_slug = ?");
$check->execute([$page_slug]);
if ($check->fetch()) {
    $stmt = $pdo->prepare("UPDATE seo_meta SET page_title=?, meta_description=?, meta_keywords=?, updated_at=CURRENT_TIMESTAMP WHERE page_slug=?");
    $stmt->execute([$page_title, $meta_desc, $meta_keywords, $page_slug]);
    echo "SEO meta for homepage UPDATED successfully.\n";
} else {
    $stmt = $pdo->prepare("INSERT INTO seo_meta (page_slug, page_title, meta_description, meta_keywords) VALUES (?, ?, ?, ?)");
    $stmt->execute([$page_slug, $page_title, $meta_desc, $meta_keywords]);
    echo "SEO meta for homepage CREATED successfully.\n";
}
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
