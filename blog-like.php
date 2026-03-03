<?php
require_once 'admin/config.php'; // NOSONAR
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;

    if ($id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid ID']);
        exit;
    }

    // Check if user already liked this session
    if (isset($_SESSION['liked_blog_' . $id])) {
        echo json_encode(['success' => false, 'message' => 'Already liked']);
        exit;
    }

    // Update likes
    $stmt = $pdo->prepare("UPDATE blogs SET likes = likes + 1 WHERE id = ?");
    if ($stmt->execute([$id])) {
        $_SESSION['liked_blog_' . $id] = true;

        // Fetch new count
        $stmt_likes = $pdo->prepare("SELECT likes FROM blogs WHERE id = ?");
        $stmt_likes->execute([$id]);
        $new_likes = $stmt_likes->fetchColumn();

        echo json_encode(['success' => true, 'likes' => $new_likes]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
