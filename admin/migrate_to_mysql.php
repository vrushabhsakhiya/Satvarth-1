<?php
/**
 * SATVARTH DATA MIGRATION SCRIPT
 * Migrates data from database.sqlite to MySQL (satvarth)
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

$sqlite_file = __DIR__ . '/admin/database.sqlite';
$mysql_host = 'localhost';
$mysql_db   = 'satvarth';
$mysql_user = 'root';
$mysql_pass = '';

echo "<h3>Starting Migration from SQLite to MySQL</h3>";

if (!file_exists($sqlite_file)) {
    die("<p style='color:red'>Error: SQLite file not found at $sqlite_file</p>");
}

try {
    // 1. Connect to SQLite
    $sqlite = new PDO("sqlite:" . $sqlite_file);
    $sqlite->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<p style='color:green'>Connected to SQLite.</p>";

    // 2. Connect to MySQL (Create DB if not exists)
    try {
        $mysql = new PDO("mysql:host=$mysql_host;charset=utf8mb4", $mysql_user, $mysql_pass);
        $mysql->exec("CREATE DATABASE IF NOT EXISTS `$mysql_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $mysql->exec("USE `$mysql_db` text");
        $mysql->exec("USE `$mysql_db` ");
        $mysql = new PDO("mysql:host=$mysql_host;dbname=$mysql_db;charset=utf8mb4", $mysql_user, $mysql_pass);
        $mysql->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        echo "<p style='color:green'>Connected to MySQL database '$mysql_db'.</p>";
    } catch (PDOException $e) {
        die("<p style='color:red'>MySQL Connection Failed: " . $e->getMessage() . "<br>Please ensure the 'satvarth' database exists in phpMyAdmin.</p>");
    }

    // 3. Get all tables from SQLite
    $tables = $sqlite->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'")->fetchAll(PDO::FETCH_COLUMN);

    foreach ($tables as $table) {
        echo "Processing table: <b>$table</b>... ";

        // Get table schema from SQLite to recreate in MySQL
        $create_sql = $sqlite->query("SELECT sql FROM sqlite_master WHERE type='table' AND name='$table'")->fetchColumn();
        
        // Basic translation of SQLite schema to MySQL (simplistic)
        $mysql_create = str_ireplace('AUTOINCREMENT', 'AUTO_INCREMENT', $create_sql);
        $mysql_create = str_ireplace('INTEGER PRIMARY KEY', 'INT PRIMARY KEY', $mysql_create);
        $mysql_create = str_ireplace('DATETIME DEFAULT CURRENT_TIMESTAMP', 'DATETIME DEFAULT CURRENT_TIMESTAMP', $mysql_create);
        $mysql_create = str_ireplace('TEXT', 'LONGTEXT', $mysql_create); // Safe bet for long content

        // Drop if exists and recreate
        $mysql->exec("DROP TABLE IF EXISTS `$table` ");
        try {
            $mysql->exec($mysql_create);
        } catch (Exception $e) {
            // If complex SQLite syntax fails, let the auto-patcher in config.php handle it later
            echo "<span style='color:orange'>Schema migration failed, skipping create (will use auto-patcher).</span><br>";
        }

        // Migrate Data
        $rows = $sqlite->query("SELECT * FROM `$table` ")->fetchAll(PDO::FETCH_ASSOC);
        if (count($rows) > 0) {
            $cols = array_keys($rows[0]);
            $col_names = implode('`, `', $cols);
            $placeholders = implode(', ', array_fill(0, count($cols), '?'));
            
            $stmt = $mysql->prepare("INSERT INTO `$table` (`$col_names`) VALUES ($placeholders)");
            
            foreach ($rows as $row) {
                $stmt->execute(array_values($row));
            }
            echo "<span style='color:green'>Done (" . count($rows) . " rows migrated).</span><br>";
        } else {
            echo "Empty table.<br>";
        }
    }

    echo "<h4>Migration Complete!</h4>";
    echo "<p>You can now delete this script for security.</p>";
    echo "<p><a href='admin/index.php'>Go to Admin Panel</a></p>";

} catch (Exception $e) {
    echo "<p style='color:red'>Migration Error: " . $e->getMessage() . "</p>";
}
