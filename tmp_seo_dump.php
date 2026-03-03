<?php
$pdo = new PDO("sqlite:c:/xampp/htdocs/satvarth/admin/database.sqlite");
$stmt = $pdo->query("SELECT * FROM seo_meta");
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo json_encode($results, JSON_PRETTY_PRINT);
