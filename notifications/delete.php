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

$notification_id = (int) (
    $_POST['notification_id'] ?? 0
);

$user_id = (int) $_SESSION['user_id'];

if ($notification_id <= 0) {
    header(
        'Location: ' .
        BASE_URL .
        '/notifications/index.php'
    );
    exit;
}

try {

    $stmt = $pdo->prepare(
        "DELETE FROM notifications
         WHERE id = :id
         AND user_id = :user_id"
    );

    $stmt->execute([
        'id' => $notification_id,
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