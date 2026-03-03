<?php
try {
    $db_path = __DIR__ . '/admin/database.sqlite';
    if (file_exists($db_path)) {
        $pdo = new PDO("sqlite:" . $db_path);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $stmt = $pdo->query("SELECT name FROM sqlite_master WHERE type='table'");
        $tables = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "Tables in database:\n";
        foreach ($tables as $table) {
            echo "- " . $table['name'] . "\n";
        }
    } else {
        echo "Database not found at $db_path\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

