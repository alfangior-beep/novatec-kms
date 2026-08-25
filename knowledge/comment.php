<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/knowledge/index.php');
    exit;
}

$knowledge_id = (int) ($_POST['knowledge_id'] ?? 0);
$comment = trim($_POST['comment'] ?? '');
$user_id = (int) $_SESSION['user_id'];

if ($knowledge_id <= 0 || $comment === '') {
    header(
        'Location: ' .
        BASE_URL .
        '/knowledge/detail.php?id=' .
        $knowledge_id
    );
    exit;
}

if (mb_strlen($comment) > 2000) {
    $comment = mb_substr($comment, 0, 2000);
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
        "INSERT INTO comments
            (knowledge_id, user_id, comment)
         VALUES
            (:knowledge_id, :user_id, :comment)"
    );

    $stmt->execute([
        'knowledge_id' => $knowledge_id,
        'user_id' => $user_id,
        'comment' => $comment
    ]);

} catch (PDOException $e) {
    // Jangan tampilkan detail database.
}

header(
    'Location: ' .
    BASE_URL .
    '/knowledge/detail.php?id=' .
    $knowledge_id
);

exit;