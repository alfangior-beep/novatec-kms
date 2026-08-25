<?php

session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header(
        'Location: ' .
        BASE_URL .
        '/auth/forgot_password.php'
    );
    exit;
}

$email = trim($_POST['email'] ?? '');

if (
    $email === '' ||
    !filter_var($email, FILTER_VALIDATE_EMAIL)
) {
    $_SESSION['forgot_error'] =
        'Masukkan alamat email yang valid.';

    header(
        'Location: ' .
        BASE_URL .
        '/auth/forgot_password.php'
    );
    exit;
}

try {

    $stmt = $pdo->prepare(
        "SELECT
            id,
            email,
            name

         FROM users

         WHERE email = :email
         AND status = 'active'

         LIMIT 1"
    );

    $stmt->execute([
        'email' => $email
    ]);

    $user = $stmt->fetch();

    /*
    |--------------------------------------------------------------------------
    | Development behavior
    |--------------------------------------------------------------------------
    |
    | In production, this token should be delivered by email.
    | For Laragon development, we create a local reset URL.
    |
    */

    if ($user) {

        $token = bin2hex(
            random_bytes(32)
        );

        $token_hash = hash(
            'sha256',
            $token
        );

        $expires_at = date(
            'Y-m-d H:i:s',
            time() + 3600
        );

        /*
        |--------------------------------------------------------------------------
        | Invalidate Existing Tokens
        |--------------------------------------------------------------------------
        */

        $invalidate_stmt = $pdo->prepare(
            "UPDATE password_resets
             SET used_at = CURRENT_TIMESTAMP
             WHERE user_id = :user_id
             AND used_at IS NULL"
        );

        $invalidate_stmt->execute([
            'user_id' => $user['id']
        ]);


        /*
        |--------------------------------------------------------------------------
        | Create Token
        |--------------------------------------------------------------------------
        */

        $insert_stmt = $pdo->prepare(
            "INSERT INTO password_resets
            (
                user_id,
                token_hash,
                expires_at
            )
            VALUES
            (
                :user_id,
                :token_hash,
                :expires_at
            )"
        );

        $insert_stmt->execute([
            'user_id' => $user['id'],
            'token_hash' => $token_hash,
            'expires_at' => $expires_at
        ]);


        /*
        |--------------------------------------------------------------------------
        | Local Development Reset URL
        |--------------------------------------------------------------------------
        */

        $reset_url =
            BASE_URL .
            '/auth/reset_password.php?token=' .
            urlencode($token);

        $_SESSION['forgot_success'] =
            'Reset link berhasil dibuat untuk development lokal.';


        $_SESSION['dev_reset_url'] =
            $reset_url;

    } else {

        $_SESSION['forgot_success'] =
            'Jika email terdaftar, instruksi reset password akan tersedia.';
    }

} catch (Throwable $e) {

    $_SESSION['forgot_error'] =
        'Terjadi kesalahan. Silakan coba lagi.';
}

header(
    'Location: ' .
    BASE_URL .
    '/auth/forgot_password.php'
);

exit;