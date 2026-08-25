<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header(
        'Location: ' .
        BASE_URL .
        '/notifications/index.php'
    );
    exit;
}

$user_id = (int) $_SESSION['user_id'];

try {

    $stmt = $pdo->prepare(
        "DELETE FROM notifications
         WHERE user_id = :user_id"
    );

    $stmt->execute([
        'user_id' => $user_id
    ]);

} catch (PDOException $e) {
    // Jangan tampilkan detail database.
}

header(
    'Location: ' .
    BASE_URL .
    '/notifications/index.php'
);

exit;