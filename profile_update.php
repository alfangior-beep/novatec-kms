<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header(
        'Location: ' .
        BASE_URL .
        '/profile.php'
    );
    exit;
}

$user_id = (int) $_SESSION['user_id'];

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');

$current_password = $_POST['current_password'] ?? '';
$new_password = $_POST['new_password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';

try {

    if ($name === '' || $email === '') {
        throw new RuntimeException(
            'Nama dan email wajib diisi.'
        );
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException(
            'Format email tidak valid.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Check Email
    |--------------------------------------------------------------------------
    */

    $email_stmt = $pdo->prepare(
        "SELECT id
         FROM users
         WHERE email = :email
         AND id <> :id
         LIMIT 1"
    );

    $email_stmt->execute([
        'email' => $email,
        'id' => $user_id
    ]);

    if ($email_stmt->fetch()) {
        throw new RuntimeException(
            'Email sudah digunakan akun lain.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Update Basic Information
    |--------------------------------------------------------------------------
    */

    $update_stmt = $pdo->prepare(
        "UPDATE users
         SET
            name = :name,
            email = :email
         WHERE id = :id"
    );

    $update_stmt->execute([
        'name' => $name,
        'email' => $email,
        'id' => $user_id
    ]);


    /*
    |--------------------------------------------------------------------------
    | Password Change
    |--------------------------------------------------------------------------
    */

    if (
        $current_password !== '' ||
        $new_password !== '' ||
        $confirm_password !== ''
    ) {

        if (
            $current_password === '' ||
            $new_password === '' ||
            $confirm_password === ''
        ) {
            throw new RuntimeException(
                'Semua field password harus diisi.'
            );
        }


        if ($new_password !== $confirm_password) {
            throw new RuntimeException(
                'Konfirmasi password tidak cocok.'
            );
        }


        if (mb_strlen($new_password) < 6) {
            throw new RuntimeException(
                'Password baru minimal 6 karakter.'
            );
        }


        $password_stmt = $pdo->prepare(
            "SELECT password
             FROM users
             WHERE id = :id
             LIMIT 1"
        );

        $password_stmt->execute([
            'id' => $user_id
        ]);

        $stored_password = $password_stmt->fetchColumn();

        if (
            !$stored_password ||
            !password_verify(
                $current_password,
                $stored_password
            )
        ) {
            throw new RuntimeException(
                'Current password salah.'
            );
        }


        $password_hash = password_hash(
            $new_password,
            PASSWORD_DEFAULT
        );


        $update_password = $pdo->prepare(
            "UPDATE users
             SET password = :password
             WHERE id = :id"
        );

        $update_password->execute([
            'password' => $password_hash,
            'id' => $user_id
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | Session Update
    |--------------------------------------------------------------------------
    */

    $_SESSION['user_name'] = $name;
    $_SESSION['user_email'] = $email;

    $_SESSION['profile_success'] =
        'Profile berhasil diperbarui.';

} catch (Throwable $e) {

    $_SESSION['profile_error'] =
        $e->getMessage();
}

header(
    'Location: ' .
    BASE_URL .
    '/profile.php'
);

exit;