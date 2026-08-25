<?php

session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header(
        'Location: ' .
        BASE_URL .
        '/login.php'
    );
    exit;
}

$token = trim($_POST['token'] ?? '');

$new_password = $_POST['new_password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';

if ($token === '') {
    header(
        'Location: ' .
        BASE_URL .
        '/login.php'
    );
    exit;
}

if (
    $new_password === '' ||
    $confirm_password === ''
) {
    $_SESSION['forgot_error'] =
        'Password baru dan konfirmasi wajib diisi.';

    header(
        'Location: ' .
        BASE_URL .
        '/auth/reset_password.php?token=' .
        urlencode($token)
    );
    exit;
}

if ($new_password !== $confirm_password) {
    $_SESSION['forgot_error'] =
        'Konfirmasi password tidak cocok.';

    header(
        'Location: ' .
        BASE_URL .
        '/auth/reset_password.php?token=' .
        urlencode($token)
    );
    exit;
}

if (mb_strlen($new_password) < 6) {
    $_SESSION['forgot_error'] =
        'Password minimal 6 karakter.';

    header(
        'Location: ' .
        BASE_URL .
        '/auth/reset_password.php?token=' .
        urlencode($token)
    );
    exit;
}

$token_hash = hash(
    'sha256',
    $token
);

try {

    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        "SELECT
            id,
            user_id

         FROM password_resets

         WHERE token_hash = :token_hash
         AND used_at IS NULL
         AND expires_at > NOW()

         LIMIT 1

         FOR UPDATE"
    );

    $stmt->execute([
        'token_hash' => $token_hash
    ]);

    $reset = $stmt->fetch();

    if (!$reset) {

        throw new RuntimeException(
            'Reset link tidak valid atau sudah kedaluwarsa.'
        );
    }


    $password_hash = password_hash(
        $new_password,
        PASSWORD_DEFAULT
    );


    $update_stmt = $pdo->prepare(
        "UPDATE users

         SET password = :password

         WHERE id = :user_id"
    );

    $update_stmt->execute([
        'password' => $password_hash,
        'user_id' => $reset['user_id']
    ]);


    $used_stmt = $pdo->prepare(
        "UPDATE password_resets

         SET used_at = CURRENT_TIMESTAMP

         WHERE id = :id"
    );

    $used_stmt->execute([
        'id' => $reset['id']
    ]);


    $pdo->commit();

    $_SESSION['forgot_success'] =
        'Password berhasil diubah. Silakan login kembali.';

    header(
        'Location: ' .
        BASE_URL .
        '/login.php'
    );

    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $_SESSION['forgot_error'] =
        $e->getMessage();

    header(
        'Location: ' .
        BASE_URL .
        '/auth/reset_password.php?token=' .
        urlencode($token)
    );

    exit;
}