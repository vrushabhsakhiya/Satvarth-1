<?php
require_once 'admin/config.php';
$pdo->exec('UPDATE blogs SET likes = ABS(RANDOM()) % 101 + 300');
echo "Likes updated!";
