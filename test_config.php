<?php
require_once 'admin/config.php';

echo "--- SATVARTH CONFIG TEST ---\n";
echo "Date/Time: " . date('Y-m-d H:i:s') . "\n";
echo "Database Connection: " . (isset($pdo) ? "OK" : "FAILED") . "\n";
echo "Site Root detected as: '" . $site_root . "'\n";
echo "CSRF Token exists: " . (!empty($_SESSION['csrf_token']) ? "YES" : "NO") . "\n";
echo "Environment: " . ($is_localhost ? "Localhost (Dev)" : "Production (Live)") . "\n";

try {
    $stmt = $pdo->query("SELECT id FROM settings LIMIT 1");
    echo "Settings Table access: OK\n";
} catch (Exception $e) {
    echo "Settings Table access: FAILED (" . $e->getMessage() . ")\n";
}

try {
    $stmt = $pdo->query("SELECT id FROM subscribers LIMIT 1");
    echo "Subscribers Table access: OK\n";
} catch (Exception $e) {
    echo "Subscribers Table access: FAILED (" . $e->getMessage() . ")\n";
}

echo "--- TEST COMPLETE ---";
?>
