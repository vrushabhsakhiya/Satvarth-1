<?php
require_once 'admin/config.php';
try {
    $pdo->exec("ALTER TABLE inquiries ADD COLUMN service VARCHAR(255)");
    echo "Column 'service' added successfully to 'inquiries' table.";
} catch (Exception $e) {
    echo "Error or column already exists: " . $e->getMessage();
}
?>
