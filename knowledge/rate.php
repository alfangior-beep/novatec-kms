<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/knowledge/index.php');
    exit;
}

$knowledge_id = (int) ($_POST['knowledge_id'] ?? 0);
$rating = (int) ($_POST['rating'] ?? 0);
$user_id = (int) $_SESSION['user_id'];

if ($knowledge_id <= 0 || $rating < 1 || $rating > 5) {
    header(
        'Location: ' .
        BASE_URL .
        '/knowledge/detail.php?id=' .
        $knowledge_id
    );
    exit;
}

try {

    $check_stmt = $pdo->prepare(
        "SELECT id
         FROM knowledge
         WHERE id = :id
         AND status = 'Published'
         LIMIT 1"
    );

    $check_stmt->execute([
        'id' => $knowledge_id
    ]);

    if (!$check_stmt->fetch()) {
        header('Location: ' . BASE_URL . '/knowledge/index.php');
        exit;
    }

    $stmt = $pdo->prepare(
        "INSERT INTO ratings
            (knowledge_id, user_id, rating)
         VALUES
            (:knowledge_id, :user_id, :rating)
         ON DUPLICATE KEY UPDATE
            rating = VALUES(rating),
            updated_at = CURRENT_TIMESTAMP"
    );

    $stmt->execute([
        'knowledge_id' => $knowledge_id,
        'user_id' => $user_id,
        'rating' => $rating
    ]);

} catch (PDOException $e) {
    // Jangan tampilkan detail error database ke user.
}

header(
    'Location: ' .
    BASE_URL .
    '/knowledge/detail.php?id=' .
    $knowledge_id
);

exit;