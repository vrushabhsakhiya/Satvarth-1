<?php
// Simple script to check if MySQL connection works and create tables if needed
require_once 'config.php';
try {
    echo "<h3>MySQL Connection Test</h3>";
    echo "Host: $db_host<br>";
    echo "Database: $db_name<br>";
    echo "User: $db_user<br>";
    
    if($pdo) {
        echo "<p style='color:green'>Success! Connection to MySQL is working.</p>";
        
        // Let's see if we can read the users table
        $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
        if ($stmt->rowCount() > 0) {
            echo "<p style='color:green'>The 'users' table already exists.</p>";
            $user_count = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
            echo "Current users in MySQL: $user_count<br>";
        } else {
            echo "<p style='color:orange'>The 'users' table does NOT exist yet. The system will try to create it automatically when you visit the Admin Panel.</p>";
        }
    }
} catch (Exception $e) {
    echo "<p style='color:red'>Error: " . $e->getMessage() . "</p>";
}
?>
