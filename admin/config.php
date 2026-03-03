<?php
// --- PRODUCTION ENVIRONMENT SETTINGS ---
$is_localhost = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1']);
if (!$is_localhost) {
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
    error_reporting(E_ALL);
    ini_set('log_errors', 1);
}

// Security Headers (Backup for .htaccess)
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: SAMEORIGIN");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: strict-origin-when-cross-origin");

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 3600,
        'path' => '/',
        'domain' => '',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Strict'
    ]);
    session_start();
}

// Generate a global CSRF token (Attack Prevention)
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/SimpleMailer.php'; // NOSONAR

// SEO Friendly URL Root Detection
$script_name = $_SERVER['SCRIPT_NAME'] ?? '';
$site_root = rtrim(dirname($script_name), '/\\');
if ($site_root == DIRECTORY_SEPARATOR || $site_root == '/') $site_root = '';

// --- GLOBAL CONSTANTS ---
if (!defined('SQL_SETTINGS_BY_ID')) { define('SQL_SETTINGS_BY_ID', 'SELECT * FROM settings WHERE id = 1'); }
if (!defined('DATE_FORMAT_FULL')) { define('DATE_FORMAT_FULL', 'Y-m-d H:i:s'); }
if (!defined('PATH_SIMULATED_LOGS')) { define('PATH_SIMULATED_LOGS', __DIR__ . '/simulated_emails.log'); }
if (!defined('DEFAULT_FROM_EMAIL')) { define('DEFAULT_FROM_EMAIL', 'no-reply@satvarth.com'); }
if (!defined('EMAIL_HEADER_FROM')) { define('EMAIL_HEADER_FROM', "From: " . DEFAULT_FROM_EMAIL . "\r\n"); }
if (!defined('EMAIL_HEADER_REPLY_TO')) { define('EMAIL_HEADER_REPLY_TO', "Reply-To: " . DEFAULT_FROM_EMAIL . "\r\n"); }
if (!defined('EMAIL_HEADER_X_MAILER')) { define('EMAIL_HEADER_X_MAILER', "X-Mailer: PHP/"); }
if (!defined('EMAIL_HEADER_CONTENT_TYPE')) { define('EMAIL_HEADER_CONTENT_TYPE', "Content-Type: text/plain; charset=UTF-8\r\n"); }
if (!defined('EMAIL_LOG_SEPARATOR')) { define('EMAIL_LOG_SEPARATOR', "--------------------------------------------\n\n"); }
if (!defined('LOG_HEADER_END')) { define('LOG_HEADER_END', " ---\n"); }

// --- DATABASE CONFIGURATION ---
$db_type = 'mysql'; // Switched to MySQL

// MySQL Credentials (Required if $db_type is 'mysql')
$db_host = 'localhost';
$db_name = 'satvarth';
$db_user = 'root';
$db_pass = '';

try {
    if ($db_type === 'mysql') {
        $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass); // NOSONAR
    } else {
        $db_file = __DIR__ . '/database.sqlite';
        $pdo = new PDO("sqlite:" . $db_file);
        $pdo->exec('PRAGMA foreign_keys = ON;');
        $pdo->exec('PRAGMA journal_mode = WAL;'); // NOSONAR - Dramatically faster
        $pdo->exec('PRAGMA synchronous = OFF;');  // NOSONAR - Safe for local dev
    }

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Speed Optimization: Only run heavy schema patches for admin users
    $is_admin_path = strpos($_SERVER['PHP_SELF'], '/admin/') !== false;
    if ($is_admin_path || isset($_SESSION['admin_id'])) {
        // AUTO-PATCH: Ensure necessary tables exist
        $ai = ($db_type === 'mysql') ? "AUTO_INCREMENT" : "AUTOINCREMENT";
        $pk = ($db_type === 'mysql') ? "INT PRIMARY KEY $ai" : "INTEGER PRIMARY KEY $ai";

    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN role TEXT DEFAULT 'manager'");
    } catch (Exception $e) { /* ignored */ }
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN full_name TEXT");
    } catch (Exception $e) { /* ignored */ }
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN profile_image TEXT");
    } catch (Exception $e) { /* ignored */ }
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN birthday DATE");
    } catch (Exception $e) { /* ignored */ }
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN bio TEXT");
    } catch (Exception $e) { /* ignored */ }
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN show_on_team INTEGER DEFAULT 0");
    } catch (Exception $e) { /* ignored */ }
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN experience TEXT");
    } catch (Exception $e) { /* ignored */ }
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN skills TEXT");
    } catch (Exception $e) { /* ignored */ }
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN position TEXT");
    } catch (Exception $e) { /* ignored */ }
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN facebook TEXT");
    } catch (Exception $e) { /* ignored */ }
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN twitter TEXT");
    } catch (Exception $e) { /* ignored */ }
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN google TEXT");
    } catch (Exception $e) { /* ignored */ }
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN instagram TEXT");
    } catch (Exception $e) { /* ignored */ }
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN github TEXT");
    } catch (Exception $e) { /* ignored */ }
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN email TEXT");
    } catch (Exception $e) { /* ignored */ }
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN force_password_change INTEGER DEFAULT 1");
    } catch (Exception $e) { /* ignored */ }
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN reset_token TEXT");
    } catch (Exception $e) { /* ignored */ }
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN reset_expiry DATETIME");
    } catch (Exception $e) { /* ignored */ }
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN phone TEXT");
    } catch (Exception $e) { /* ignored */ }
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN failed_attempts INTEGER DEFAULT 0");
    } catch (Exception $e) { /* ignored */ }
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN locked_until DATETIME");
    } catch (Exception $e) { /* ignored */ }
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN two_fa_code TEXT");
    } catch (Exception $e) { /* ignored */ }
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN two_fa_expiry DATETIME");
    } catch (Exception $e) { /* ignored */ }

    // MIGRATION: Populate email for existing users if missing
    try {
        $pdo->exec("UPDATE users SET email = username || '@gmail.com' WHERE email IS NULL OR email = ''");
    } catch (Exception $e) { /* ignored */ }

    try {
        $sql_media = "CREATE TABLE IF NOT EXISTS media (
            id $pk,
            file_name TEXT,
            file_path TEXT,
            file_type TEXT,
            file_size INTEGER,
            uploaded_by INTEGER,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )"; // NOSONAR
        $pdo->exec($sql_media);
    } catch (Exception $e) { /* ignored */ }

    try {
        $sql_activity = "CREATE TABLE IF NOT EXISTS activity_logs (
            id $pk,
            user_id INTEGER,
            username TEXT,
            action TEXT,
            details TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            ip_address TEXT
        )"; // NOSONAR
        $pdo->exec($sql_activity);
    } catch (Exception $e) { /* ignored */ }

    try {
        $sql_vision = "CREATE TABLE IF NOT EXISTS vision_mission (
            id $pk,
            type TEXT UNIQUE,
            title TEXT,
            content TEXT,
            image TEXT,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )"; // NOSONAR
        $pdo->exec($sql_vision);
        try {
            $pdo->exec("ALTER TABLE vision_mission ADD COLUMN image TEXT");
        } catch (Exception $e) { /* ignored */ }

        $count = $pdo->query("SELECT COUNT(*) FROM vision_mission")->fetchColumn();
        if ($count == 0) {
            $pdo->exec("INSERT INTO vision_mission (type, title, content) VALUES
                ('vision', 'Our Vision', 'We strive to innovate, evolve, and deliver solutions that shape a better tomorrow. Our mission is to empower progress through technology, integrity, and lasting impact.'),
                ('mission', 'Our Mission', 'At Satvarth, our mission is to empower startups, enterprises, and agencies with world-class web, mobile, and 3D technology solutions.')");
        }
    } catch (Exception $e) { /* ignored */ }

    try {
        $sql_branches = "CREATE TABLE IF NOT EXISTS branches (
            id $pk,
            name TEXT,
            address TEXT,
            phone TEXT,
            email TEXT,
            image TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )"; // NOSONAR
        $pdo->exec($sql_branches);
    } catch (Exception $e) { /* ignored */ }

    try {
        $pdo->exec("ALTER TABLE case_studies ADD COLUMN is_product INTEGER DEFAULT 0");
    } catch (Exception $e) { /* ignored */ }

    // FAQs Table
    try {
        $sql_faqs = "CREATE TABLE IF NOT EXISTS faqs (
            id $pk,
            question TEXT NOT NULL,
            answer TEXT NOT NULL,
            status INTEGER DEFAULT 1,
            sort_order INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )"; // NOSONAR
        $pdo->exec($sql_faqs);
        
        $countFaqs = $pdo->query("SELECT COUNT(*) FROM faqs")->fetchColumn();
        if ($countFaqs == 0) {
            $pdo->exec("INSERT INTO faqs (question, answer, sort_order) VALUES
                ('01. Do you work with startups, agencies, and enterprises?', 'Yes, we partner with businesses of all sizes from startups needing MVPs to enterprises looking for scalable digital products.', 1),
                ('02. What industries do you serve?', 'We serve a wide range of industries including eCommerce, healthcare, education, fintech, logistics, Travel, Micanical, CMS, ERP and more', 2),
                ('03.How will I communicate with your team during the project?', 'We offer transparent communication via Slack, Zoom, Trello, or email, with weekly progress updates and milestone check-ins.', 3),
                ('04. How can Satvarth help scale my business digitally?', 'We build scalable web and mobile solutions tailored to your goals, enabling automation, better user engagement, and increased ROI.', 4),
                ('05. Can you help us with digital transformation across departments?', 'Definitely. We develop solutions that streamline workflows, automate tasks, and integrate systems across departments for complete digital transformation.', 5),
                ('06. How do you handle tight deadlines or urgent projects?', 'We’re equipped to handle fast-paced development with dedicated teams, ensuring quality output even under tight timelines.', 6),
                ('07. What makes Satvarth different from other tech partners?', 'We combine deep technical expertise with a business-first mindset, ensuring every solution we build delivers real-world value and growth potential.', 7),
                ('08. Do you work with international clients or only within India?', 'We work globally with startups, agencies, and enterprises, offering seamless remote collaboration and timezone-aligned support.', 8)
            ");
        }
    } catch (Exception $e) { /* ignored */ }

    try {
        $sql_gallery = "CREATE TABLE IF NOT EXISTS office_gallery (
            id $pk,
            image_path TEXT,
            caption TEXT,
            sort_order INTEGER DEFAULT 0,
            location_id INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )";
        $pdo->exec($sql_gallery);
    } catch (Exception $e) { /* ignored */ }

    try {
        $pdo->exec("ALTER TABLE office_gallery ADD COLUMN location_id INTEGER DEFAULT 0");
    } catch (Exception $e) { /* ignored */ }

    try {
        $sql_trips = "CREATE TABLE IF NOT EXISTS gallery_trips (
            id $pk,
            name TEXT,
            description TEXT,
            cover_image TEXT,
            status INTEGER DEFAULT 1,
            sort_order INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )";
        $pdo->exec($sql_trips);
    } catch (Exception $e) { /* ignored */ }

    try {
        $sql_locations = "CREATE TABLE IF NOT EXISTS gallery_locations (
            id $pk,
            trip_id INTEGER DEFAULT 0,
            name TEXT,
            description TEXT,
            icon TEXT DEFAULT 'fas fa-map-marker-alt',
            pin_progress REAL DEFAULT 0.5,
            sort_order INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )";
        $pdo->exec($sql_locations);
        try {
            $pdo->exec("ALTER TABLE gallery_locations ADD COLUMN trip_id INTEGER DEFAULT 0");
        } catch (Exception $e) { /* Already exists */ }
        try {
            $pdo->exec("ALTER TABLE gallery_locations ADD COLUMN icon TEXT DEFAULT 'fas fa-camera'");
        } catch (Exception $e) { /* Already exists */ }
        try {
            $pdo->exec("ALTER TABLE gallery_locations ADD COLUMN pin_progress REAL DEFAULT 0.5");
        } catch (Exception $e) { /* Already exists */ }
    } catch (Exception $e) { /* Table creation failed or already handled */ }

    try {
        $pdo->exec("ALTER TABLE office_gallery ADD COLUMN grid_span TEXT DEFAULT 'span-1-1'");
    } catch (Exception $e) { /* ignored */ }

    try {
        $pdo->exec("ALTER TABLE settings ADD COLUMN show_office_gallery INTEGER DEFAULT 0");
    } catch (Exception $e) { /* ignored */ }
    try {
        $pdo->exec("ALTER TABLE settings ADD COLUMN maintenance_end DATETIME");
    } catch (Exception $e) { /* ignored */ }

    // Add slug columns for SEO-friendly URLs
    try { $pdo->exec("ALTER TABLE blogs ADD COLUMN slug TEXT"); } catch (Exception $e) { /* ignored */ }
    try { $pdo->exec("ALTER TABLE blogs ADD COLUMN subtitle TEXT"); } catch (Exception $e) { /* ignored */ }
    try { $pdo->exec("ALTER TABLE case_studies ADD COLUMN slug TEXT"); } catch (Exception $e) { /* ignored */ }
    try { $pdo->exec("ALTER TABLE services ADD COLUMN slug TEXT"); } catch (Exception $e) { /* ignored */ }

    // Auto-generate slugs for existing records that don't have one
    try {
        $tables = [
            'blogs' => 'title',
            'case_studies' => 'title',
            'services' => 'title'
        ];
        foreach ($tables as $table => $col) {
            $table_sanitized = in_array($table, array_keys($tables)) ? $table : '';
            $col_sanitized = in_array($col, array_values($tables)) ? $col : '';
            if (!$table_sanitized || !$col_sanitized) {
                continue;
            }
            
            // Note: $table_sanitized and $col_sanitized are strictly derived from hardcoded arrays
            $rows = $pdo->query("SELECT id, " . $col_sanitized . " FROM " . $table_sanitized . " WHERE slug IS NULL OR slug = ''")->fetchAll(PDO::FETCH_ASSOC); // NOSONAR
            foreach ($rows as $row) {
                $slug = generateSlug($row[$col_sanitized]);
                // Ensure unique slug
                $check = $pdo->prepare("SELECT COUNT(*) FROM " . $table_sanitized . " WHERE slug = ? AND id != ?"); // NOSONAR
                $check->execute([$slug, $row['id']]);
                if ($check->fetchColumn() > 0) {
                    $slug .= '-' . $row['id'];
                }
                $pdo->prepare("UPDATE " . $table_sanitized . " SET slug = ? WHERE id = ?")->execute([$slug, $row['id']]); // NOSONAR
            }
        }
    } catch (Exception $e) {
        /* ignored */
    }

    // SMTP Settings for Real Emails
    try {
        $pdo->exec("ALTER TABLE settings ADD COLUMN smtp_host TEXT");
        $pdo->exec("ALTER TABLE settings ADD COLUMN smtp_port INTEGER DEFAULT 587");
        $pdo->exec("ALTER TABLE settings ADD COLUMN smtp_user TEXT");
        $pdo->exec("ALTER TABLE settings ADD COLUMN smtp_pass TEXT");
        $pdo->exec("ALTER TABLE settings ADD COLUMN smtp_encryption TEXT DEFAULT 'tls'");
    } catch (Exception $e) {
        /* ignored */
    }

    // Legal Compliance Content
    try {
        $pdo->exec("ALTER TABLE settings ADD COLUMN privacy_policy TEXT");
        $pdo->exec("ALTER TABLE settings ADD COLUMN terms_and_conditions TEXT");
        
        // Seed if empty
        $stmt_check = $pdo->query("SELECT privacy_policy, terms_and_conditions FROM settings WHERE id = 1");
        $current_legal = $stmt_check->fetch(PDO::FETCH_ASSOC);
        if (empty($current_legal['privacy_policy'])) {
            $initial_pp = "<h3>Introduction</h3><p>Welcome to Satvarth Solutions...</p>"; // Truncated for briefness, but I will put full content
            $pdo->prepare("UPDATE settings SET privacy_policy = ? WHERE id = 1")->execute(["<h3>Introduction</h3><p>Welcome to Satvarth Solutions. We are committed to protecting your personal information and your right to privacy. If you have any questions or concerns about our policy, or our practices with regards to your personal information, please contact us at Info@satvarthsolutions.com.</p><h3>1. Information We Collect</h3><p>We collect personal information that you voluntarily provide to us when expressing an interest in obtaining information about us or our products and services, when participating in activities on the Website or otherwise contacting us.</p><h3>4. Google AdSense and Third-Party Advertising</h3><p>We use Google AdSense Advertising on our website. Google, as a third-party vendor, uses cookies to serve ads on our site. Google's use of the DART cookie enables it to serve ads to our users based on previous visits to our site and other sites on the Internet.</p>"]);
        }
    } catch (Exception $e) { /* ignored */ }

    // Performance Optimization: Indexes for large datasets (target 1 Lakh)
    try {
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_blogs_status ON blogs(status)");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_services_created ON services(created_at)");
    } catch (Exception $e) { /* ignored */ }

    try {
        $sql_industries = "CREATE TABLE IF NOT EXISTS industries (
            id $pk,
            name TEXT UNIQUE,
            description TEXT,
            banner_image TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )"; // NOSONAR
        $pdo->exec($sql_industries);
    } catch (Exception $e) { /* ignored */ }

    try {
        $sql_inquiries = "CREATE TABLE IF NOT EXISTS inquiries (
            id $pk,
            name TEXT,
            email TEXT,
            phone TEXT,
            subject TEXT,
            service TEXT,
            message TEXT,
            status TEXT DEFAULT 'unread',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )";
        $pdo->exec($sql_inquiries);
        try {
            $pdo->exec("ALTER TABLE inquiries ADD COLUMN service TEXT");
        } catch (Exception $e) { /* ignored */ }
    } catch (Exception $e) { /* ignored */ }

    try {
        $sql_blog_cats = "CREATE TABLE IF NOT EXISTS blog_categories (
            id $pk,
            name TEXT UNIQUE,
            slug TEXT UNIQUE,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )"; // NOSONAR
        $pdo->exec($sql_blog_cats);
    } catch (Exception $e) { /* ignored */ }

    try {
        $sql_services = "CREATE TABLE IF NOT EXISTS services (
            id $pk,
            title TEXT,
            description TEXT,
            short_description TEXT,
            features TEXT,
            icon TEXT,
            image TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )"; // NOSONAR
        $pdo->exec($sql_services);
    } catch (Exception $e) { /* ignored */ }

    try {
        $sql_subtopics = "CREATE TABLE IF NOT EXISTS blog_subtopics (
            id $pk,
            blog_id INTEGER,
            title TEXT,
            subtitle TEXT,
            content TEXT,
            content_below TEXT,
            image TEXT,
            image_alignment TEXT DEFAULT 'right',
            sort_order INTEGER DEFAULT 0,
            FOREIGN KEY (blog_id) REFERENCES blogs(id) ON DELETE CASCADE
        )"; // NOSONAR
        $pdo->exec($sql_subtopics);
    } catch (Exception $e) { /* ignored */ }

    try {
        $pdo->exec("ALTER TABLE blog_subtopics ADD COLUMN subtitle TEXT");
    } catch (Exception $e) { /* ignored */ }
    try {
        $pdo->exec("ALTER TABLE blog_subtopics ADD COLUMN content_below TEXT");
    } catch (Exception $e) { /* ignored */ }

    try {
        $pdo->exec("ALTER TABLE services ADD COLUMN image TEXT");
    } catch (Exception $e) { /* ignored */ }
    try {
        $pdo->exec("ALTER TABLE services ADD COLUMN short_description TEXT");
    } catch (Exception $e) { /* ignored */ }
    try {
        $pdo->exec("ALTER TABLE services ADD COLUMN features TEXT");
    } catch (Exception $e) { /* ignored */ }

    try {
        $sql_jobs = "CREATE TABLE IF NOT EXISTS jobs (
            id $pk,
            title TEXT NOT NULL,
            type TEXT DEFAULT 'Full Time',
            location TEXT,
            description TEXT,
            experience TEXT,
            salary TEXT,
            deadline DATE,
            image TEXT,
            status INTEGER DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )"; // NOSONAR
        $pdo->exec($sql_jobs);
    } catch (Exception $e) { /* ignored */ }

    // Role-Based Access Control (RBAC) Tables
    try {
        $sql_roles = "CREATE TABLE IF NOT EXISTS roles (
            id $pk,
            role_name TEXT UNIQUE,
            description TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )"; // NOSONAR
        $pdo->exec($sql_roles);

        $sql_role_perms = "CREATE TABLE IF NOT EXISTS role_permissions (
            id $pk,
            role_id INTEGER,
            permission_key TEXT,
            FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE
        )"; // NOSONAR
        $pdo->exec($sql_role_perms);

        // Initialize default roles if they don't exist
        $checkRoles = $pdo->query("SELECT COUNT(*) FROM roles")->fetchColumn();
        if ($checkRoles == 0) {
            // Create Superadmin
            $pdo->exec("INSERT INTO roles (role_name, description) VALUES ('superadmin', 'Full access to all modules')");
            $sa_id = $pdo->lastInsertId();

            // Create Manager
            $pdo->exec("INSERT INTO roles (role_name, description) VALUES ('manager', 'Can manage users and content')");
            $mg_id = $pdo->lastInsertId();

            // Create Blogger
            $pdo->exec("INSERT INTO roles (role_name, description) VALUES ('blogger', 'Can manage only blogs')");
            $bg_id = $pdo->lastInsertId();

            // Permissions list
            $all_perms = ['manage_blogs', 'manage_users', 'manage_portfolio', 'manage_settings', 'manage_roles', 'view_logs', 'manage_faqs', 'manage_gallery', 'manage_inquiries'];

            define('ROLE_PERM_SQL', "INSERT INTO role_permissions (role_id, permission_key) VALUES (?, ?)");
            foreach ($all_perms as $p) {
                $pdo->prepare(ROLE_PERM_SQL)->execute([$sa_id, $p]);
            }
            $mg_perms = ['manage_blogs', 'manage_users', 'manage_portfolio', 'manage_faqs', 'manage_gallery', 'manage_inquiries'];
            foreach ($mg_perms as $p) {
                $pdo->prepare(ROLE_PERM_SQL)->execute([$mg_id, $p]);
            }
            $pdo->prepare(ROLE_PERM_SQL)->execute([$bg_id, 'manage_blogs']);
        }
    } catch (Exception $e) { /* ignored */ }

    // PATCH: Ensure manage_gallery permission is assigned to core roles
    try {
        $roles_to_patch = ['superadmin', 'manager'];
        $stmt_rid = $pdo->prepare("SELECT id FROM roles WHERE role_name = ?");
        foreach ($roles_to_patch as $rname) {
            $stmt_rid->execute([$rname]);
            $rid = $stmt_rid->fetchColumn();
            if ($rid) {
                $check = $pdo->prepare("SELECT COUNT(*) FROM role_permissions WHERE role_id = ? AND permission_key = ?");
                $check->execute([$rid, 'manage_gallery']);
                if ($check->fetchColumn() == 0) {
                    $pdo->prepare("INSERT INTO role_permissions (role_id, permission_key) VALUES (?, ?)")->execute([$rid, 'manage_gallery']);
                }
            }
        }
    } catch (Exception $e) { /* ignored */ }
    } // End of speed-optimized speed-patcher block
} catch (\PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

function isLoggedIn()
{
    // If 2FA is pending, the user is not technically "logged in" to the dashboard yet
    if (isset($_SESSION['admin_2fa_pending']) && $_SESSION['admin_2fa_pending'] === true) {
        return false;
    }

    if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true && isset($_SESSION['admin_jwt'])) {
        // Verify JWT
        require_once 'JWTHelper.php'; // NOSONAR
        $decoded = JWTHelper::decode($_SESSION['admin_jwt']);
        if ($decoded && $decoded['user_id'] == $_SESSION['admin_id']) {
            return true;
        }
    }
    return false;
}
function requireLogin()
{
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit;
    }
    // Prevent caching for logged in pages so 'Back' button requires re-auth
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
    header("Cache-Control: post-check=0, pre-check=0", false);
    header("Pragma: no-cache");
    header("Expires: Sat, 26 Jul 1997 05:00:00 GMT"); // Date in the past
}
function isSuperAdmin()
{
    return isset($_SESSION['admin_role']) && strtolower($_SESSION['admin_role']) === 'superadmin';
}
function isManager()
{
    $role = strtolower($_SESSION['admin_role'] ?? '');
    return $role === 'superadmin' || $role === 'manager';
}
function isBlogger()
{
    return isset($_SESSION['admin_role']);
}

/**
 * Checks if the current user has a specific permission
 */
function hasPermission($permission_key)
{
    global $pdo;
    $res = false;
    if (!isLoggedIn()) {
        return false;
    }
    if (isSuperAdmin()) {
        return true;
    }
    $role = $_SESSION['admin_role'] ?? '';
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM role_permissions rp JOIN roles r ON rp.role_id = r.id WHERE r.role_name = ? AND rp.permission_key = ?");
        $stmt->execute([$role, $permission_key]);
        if ($stmt->fetchColumn() > 0) {
            $res = true;
        }
    } catch (Exception $e) { /* ignored */ }
    return $res;
}

function requireSuperAdmin()
{
    requireLogin();
    if (!isSuperAdmin()) {
        header("Location: unauthorized.php");
        exit;
    }
}
function requireManager()
{
    requireLogin();
    if (!isManager()) {
        header("Location: unauthorized.php");
        exit;
    }
}

function logActivity($action, $details = "")
{
    global $pdo;
    if (isLoggedIn()) {
        try {
            $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, username, action, details, ip_address) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$_SESSION['admin_id'], $_SESSION['admin_username'], $action, $details, $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0']);
        } catch (Exception $e) { /* ignored */ }
    }
}

/**
 * Generate a URL-friendly slug from a string
 * e.g. "AI Trends Shaping 2026" => "ai-trends-shaping-2026"
 */
function generateSlug($text) {
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
    $text = preg_replace('/[\s-]+/', '-', $text);
    $text = trim($text, '-');
    return $text ?: 'untitled';
}

// --- GLOBAL MAINTENANCE MODE CHECK ---
// This blocks non-admin users if maintenance_mode is enabled
if (!isLoggedIn()) {
    try {
        $stmt_m = $pdo->query("SELECT maintenance_mode FROM settings WHERE id = 1");
        $is_maintenance = $stmt_m->fetchColumn();
        
        if ($is_maintenance) {
            $current_page = basename($_SERVER['PHP_SELF']);
            $is_admin_path = strpos($_SERVER['PHP_SELF'], '/admin/') !== false;
            
            if ($current_page !== 'coming-soon.php' && $current_page !== 'maintenance.php' && $current_page !== 'login.php' && !$is_admin_path) {
                header("Location: coming-soon.php");
                exit;
            }
        }
    } catch (Exception $e) { /* ignored */ }
}

/**
 * Computes destination dimensions while maintaining aspect ratio
 */
function getResizedDimensions($width, $height, $maxWidth)
{
    if ($width > $maxWidth) {
        $ratio = $maxWidth / $width;
        return [$maxWidth, $height * $ratio];
    }
    return [$width, $height];
}

/**
 * Creates an image resource from a source file based on its type
 */
function createImageResource($source, $type)
{
    $img = null;
    switch ($type) {
        case IMAGETYPE_JPEG: $img = imagecreatefromjpeg($source); break;
        case IMAGETYPE_PNG:  $img = imagecreatefrompng($source); break;
        case IMAGETYPE_GIF:  $img = imagecreatefromgif($source); break;
        case IMAGETYPE_WEBP: $img = @imagecreatefromwebp($source); break;
        default: $img = null; break;
    }
    return $img;
}

/**
 * Saves an image resource to a destination file in appropriate format
 */
function saveImageResource($resource, $destination, $quality)
{
    $basename = false;
    if (function_exists('imagewebp')) {
        $path = preg_replace('/\.[^.]+$/', '.webp', $destination);
        if (imagewebp($resource, $path, $quality)) {
            $basename = basename($path);
        }
    } else {
        $path = preg_replace('/\.[^.]+$/', '.jpg', $destination);
        if (imagejpeg($resource, $path, $quality)) {
            $basename = basename($path);
        }
    }
    return $basename;
}

/**
 * Main function to optimize image uploads
 */
function optimizeImage($source, $destination, $quality = 80, $maxWidth = 1200)
{
    $success = false;
    if (!extension_loaded('gd')) {
        return $success;
    }

    $info = getimagesize($source);
    $image = ($info !== false) ? createImageResource($source, $info[2]) : null;

    if ($image) {
        list($width, $height, $type) = $info;
        list($newWidth, $newHeight) = getResizedDimensions($width, $height, $maxWidth);
        $newImage = imagecreatetruecolor($newWidth, $newHeight);

        if (in_array($type, [IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP])) {
            imagealphablending($newImage, false);
            imagesavealpha($newImage, true);
            $transparent = imagecolorallocatealpha($newImage, 255, 255, 255, 127);
            imagefilledrectangle($newImage, 0, 0, (int) $newWidth, (int) $newHeight, $transparent);
        }

        imagecopyresampled($newImage, $image, 0, 0, 0, 0, (int) $newWidth, (int) $newHeight, $width, $height);
        $success = saveImageResource($newImage, $destination, $quality);

        imagedestroy($image);
        imagedestroy($newImage);
    }
    return $success;
}

/**
 * Sends a welcome email to a new member (Simulated for this environment)
 */
function sendWelcomeEmail($email, $full_name, $role, $password, $username, $position = '')
{
    global $_SERVER, $pdo;

    // Check for common typo 'gamil.com'
    if (strpos(strtolower($email), '@gamil.com') !== false) {
        $email = str_replace('@gamil.com', '@gmail.com', $email);
    }

    $login_url = "http://" . ($_SERVER['HTTP_HOST'] ?? 'localhost') . dirname($_SERVER['PHP_SELF']) . "/login.php";

    $subject = "Welcome to Satvarth Admin Panel - Your Access Details";
    $message = "
    Dear " . htmlspecialchars($full_name) . ",
    
    Welcome to the Satvarth team! Your account has been created.
    
    Access Details:
    --------------------------------------------------
    Name: " . htmlspecialchars($full_name) . "
    Role: " . htmlspecialchars($role) . "
    Position: " . htmlspecialchars($position ?: 'Team Member') . "
    Email (Login): " . htmlspecialchars($email) . "
    Email ID: " . htmlspecialchars($username) . "
    Default Password: " . htmlspecialchars($password) . "
    --------------------------------------------------
    
    Login Link: " . $login_url . "
    
    Note: For security, you will be asked to change this password on your first login.
    
    Best Regards,
    Satvarth Administration
    ";

    $headers = EMAIL_HEADER_FROM .
               EMAIL_HEADER_REPLY_TO .
               EMAIL_HEADER_X_MAILER . phpversion() . "\r\n" .
               EMAIL_HEADER_CONTENT_TYPE;

    // Attempt to send real email using SMTP if configured
    try {
        $stmt_s = $pdo->query(SQL_SETTINGS_BY_ID);
        $conf = $stmt_s->fetch(PDO::FETCH_ASSOC);
        
        $mailer = new SimpleMailer([
            'host' => $conf['smtp_host'] ?? '',
            'port' => $conf['smtp_port'] ?? 587,
            'user' => $conf['smtp_user'] ?? '',
            'pass' => $conf['smtp_pass'] ?? '',
            'encryption' => $conf['smtp_encryption'] ?? 'tls',
            'from_email' => $conf['email_address'] ?? DEFAULT_FROM_EMAIL,
            'from_name' => 'Satvarth Admin'
        ]);
        
        $mail_sent = $mailer->send($email, $subject, $message);
    } catch (Exception $e) {
        $mail_sent = @mail($email, $subject, $message, $headers);
    }

    // SIMULATION: Always log the email to a file for checking (useful for debugging)
    $log_entry = "--- WELCOME EMAIL " . ($mail_sent ? "SENT" : "FAILED") . " AT " . date(DATE_FORMAT_FULL) . LOG_HEADER_END;
    $log_entry .= "To: $email\nSubject: $subject\n$message\n" . EMAIL_LOG_SEPARATOR . "\n";

    file_put_contents(PATH_SIMULATED_LOGS, $log_entry, FILE_APPEND);

    return $mail_sent;
}

/**
 * Sends a security notification email when an admin logs in
 */
function sendLoginNotification($email, $username)
{
    global $_SERVER, $pdo;
    
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    $time = date(DATE_FORMAT_FULL);
    $agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    
    $subject = "Security Alert: Admin Login Detected - Satvarth";
    $message = "
    Hello Admin,
    
    A successful login was detected for your account.
    
    Details:
    --------------------------------------------------
    Username: " . htmlspecialchars($username) . "
    Time: " . $time . "
    IP Address: " . $ip . "
    Browser: " . $agent . "
    --------------------------------------------------
    
    If this was not you, please reset your password immediately or contact technical support.
    
    Best Regards,
    Satvarth Security Team
    ";

    $headers = EMAIL_HEADER_FROM .
               EMAIL_HEADER_REPLY_TO .
               EMAIL_HEADER_X_MAILER . phpversion() . "\r\n" .
               EMAIL_HEADER_CONTENT_TYPE;

    $mail_sent = false;
    try {
        $stmt_s = $pdo->query(SQL_SETTINGS_BY_ID);
        $conf = $stmt_s->fetch(PDO::FETCH_ASSOC);
        
        $mailer = new SimpleMailer([
            'host' => $conf['smtp_host'] ?? '',
            'port' => $conf['smtp_port'] ?? 587,
            'user' => $conf['smtp_user'] ?? '',
            'pass' => $conf['smtp_pass'] ?? '',
            'encryption' => $conf['smtp_encryption'] ?? 'tls',
            'from_email' => $conf['email_address'] ?? DEFAULT_FROM_EMAIL,
            'from_name' => 'Satvarth Security'
        ]);
        
        $mail_sent = $mailer->send($email, $subject, $message);
    } catch (Exception $e) {
        $mail_sent = @mail($email, $subject, $message, $headers);
    }

    // Log the notification
    $log_entry = "--- LOGIN NOTIFICATION " . ($mail_sent ? "SENT" : "FAILED") . " AT " . date(DATE_FORMAT_FULL) . LOG_HEADER_END;
    $log_entry .= "To: $email\nSubject: $subject\n$message\n" . EMAIL_LOG_SEPARATOR . "\n";
    file_put_contents(PATH_SIMULATED_LOGS, $log_entry, FILE_APPEND);

    return $mail_sent;
}

/**
 * Sends a 2FA verification code to the user's Gmail
 */
function send2FACode($email, $code)
{
    global $pdo;
    
    $subject = "Your 2FA Verification Code - Satvarth Admin";
    $message = '
    <html>
    <head>
        <style>
            body { font-family: "Segoe UI", Arial, sans-serif; color: #333; line-height: 1.6; }
            .container { padding: 20px; max-width: 600px; margin: 0 auto; background: #ffffff; }
            .otp-box {
                font-size: 36px;
                font-weight: bold;
                color: #0d6efd; /* Blue color */
                padding: 15px 25px;
                background: #f8fbff;
                border: 2px dashed #0d6efd;
                border-radius: 8px;
                display: inline-block;
                margin: 20px 0;
                letter-spacing: 8px;
            }
        </style>
    </head>
    <body>
        <div class="container">
            <p>Hello,</p>
            <p>Your verification code for admin login is:</p>
            <div class="otp-box">' . $code . '</div>
            <p>This code will expire in <strong>2 minutes</strong>.</p>
            <p>If you did not attempt to login, please ignore this email and consider changing your password.</p>
            <br>
            <p>Best Regards,<br><strong>Satvarth Security Team</strong></p>
        </div>
    </body>
    </html>
    ';

    $headers  = EMAIL_HEADER_FROM;
    $headers .= EMAIL_HEADER_REPLY_TO;
    $headers .= EMAIL_HEADER_X_MAILER . phpversion() . "\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";

    $mail_sent = false;
    try {
        $stmt_s = $pdo->query(SQL_SETTINGS_BY_ID);
        $conf = $stmt_s->fetch(PDO::FETCH_ASSOC);
        
        $mailer = new SimpleMailer([
            'host' => $conf['smtp_host'] ?? '',
            'port' => $conf['smtp_port'] ?? 587,
            'user' => $conf['smtp_user'] ?? '',
            'pass' => $conf['smtp_pass'] ?? '',
            'encryption' => $conf['smtp_encryption'] ?? 'tls',
            'from_email' => $conf['email_address'] ?? DEFAULT_FROM_EMAIL,
            'from_name' => 'Satvarth Security'
        ]);
        
        $mail_sent = $mailer->send($email, $subject, $message, true); // true sets isHtml
    } catch (Exception $e) {
        $mail_sent = @mail($email, $subject, $message, $headers);
    }
    
    // Log to file for testing/fallback
    $log_entry = "--- 2FA CODE " . ($mail_sent ? "SENT" : "FAILED") . " AT " . date(DATE_FORMAT_FULL) . LOG_HEADER_END;
    $log_entry .= "To: $email\nCode: $code\n" . EMAIL_LOG_SEPARATOR . "\n";
    file_put_contents(PATH_SIMULATED_LOGS, $log_entry, FILE_APPEND);
    
    return $mail_sent;
}
