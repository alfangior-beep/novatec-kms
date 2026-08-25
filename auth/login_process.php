<?php

session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

$_SESSION['login_email'] = $email;

if ($email === '' || $password === '') {

    $_SESSION['login_error'] = 'Email dan password wajib diisi.';

    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

    $_SESSION['login_error'] = 'Format email tidak valid.';

    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

try {

    $stmt = $pdo->prepare(
        "SELECT
            id,
            name,
            email,
            password,
            role,
            department_id,
            status
         FROM users
         WHERE email = :email
         LIMIT 1"
    );

    $stmt->execute([
        'email' => $email
    ]);

    $user = $stmt->fetch();

} catch (PDOException $e) {

    $_SESSION['login_error'] = 'Terjadi kesalahan pada sistem. Silakan coba lagi.';

    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

if (!$user || !password_verify($password, $user['password'])) {

    $_SESSION['login_error'] = 'Email atau password salah.';

    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

if ($user['status'] !== 'active') {

    $_SESSION['login_error'] = 'Akun Anda sedang tidak aktif.';

    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

/*
|--------------------------------------------------------------------------
| Regenerate Session ID
|--------------------------------------------------------------------------
*/

session_regenerate_id(true);

/*
|--------------------------------------------------------------------------
| Store User Session
|--------------------------------------------------------------------------
*/

$_SESSION['user_id'] = (int) $user['id'];
$_SESSION['user_name'] = $user['name'];
$_SESSION['user_email'] = $user['email'];
$_SESSION['user_role'] = $user['role'];
$_SESSION['department_id'] = $user['department_id'];

$_SESSION['authenticated'] = true;

/*
|--------------------------------------------------------------------------
| Cleanup Login Session Data
|--------------------------------------------------------------------------
*/

unset(
    $_SESSION['login_error'],
    $_SESSION['login_email']
);

/*
|--------------------------------------------------------------------------
| Redirect
|--------------------------------------------------------------------------
*/

header(
    'Location: ' .
    BASE_URL .
    '/dashboard/index.php'
);

exit;