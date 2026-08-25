<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SESSION['user_role'] !== 'administrator') {
    http_response_code(403);
    exit('Access denied.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/admin/users.php');
    exit;
}

$action = trim($_POST['action'] ?? '');

$user_id = (int) ($_POST['user_id'] ?? 0);

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$role = trim($_POST['role'] ?? '');
$department_id = (int) ($_POST['department_id'] ?? 0);

$allowed_roles = [
    'employee',
    'manager',
    'administrator'
];

try {

    /*
    |--------------------------------------------------------------------------
    | CREATE USER
    |--------------------------------------------------------------------------
    */

    if ($action === 'create') {

        if (
            $name === '' ||
            $email === '' ||
            $password === '' ||
            $department_id <= 0
        ) {

            throw new RuntimeException(
                'Semua field wajib diisi.'
            );
        }

        if (!in_array($role, $allowed_roles, true)) {
            throw new RuntimeException(
                'Role tidak valid.'
            );
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException(
                'Format email tidak valid.'
            );
        }

        if (mb_strlen($password) < 6) {
            throw new RuntimeException(
                'Password minimal 6 karakter.'
            );
        }


        $check_email = $pdo->prepare(
            "SELECT id
             FROM users
             WHERE email = :email
             LIMIT 1"
        );

        $check_email->execute([
            'email' => $email
        ]);

        if ($check_email->fetch()) {
            throw new RuntimeException(
                'Email sudah digunakan.'
            );
        }


        $check_department = $pdo->prepare(
            "SELECT id
             FROM departments
             WHERE id = :id
             LIMIT 1"
        );

        $check_department->execute([
            'id' => $department_id
        ]);

        if (!$check_department->fetch()) {
            throw new RuntimeException(
                'Department tidak ditemukan.'
            );
        }


        $password_hash = password_hash(
            $password,
            PASSWORD_DEFAULT
        );


        $stmt = $pdo->prepare(
            "INSERT INTO users
            (
                name,
                email,
                password,
                role,
                department_id,
                status
            )
            VALUES
            (
                :name,
                :email,
                :password,
                :role,
                :department_id,
                'active'
            )"
        );

        $stmt->execute([
            'name' => $name,
            'email' => $email,
            'password' => $password_hash,
            'role' => $role,
            'department_id' => $department_id
        ]);


        $_SESSION['user_success'] =
            'User berhasil ditambahkan.';
    }


    /*
    |--------------------------------------------------------------------------
    | UPDATE USER
    |--------------------------------------------------------------------------
    */

    elseif ($action === 'update') {

        if (
            $user_id <= 0 ||
            $name === '' ||
            $email === '' ||
            $department_id <= 0
        ) {

            throw new RuntimeException(
                'Data user tidak lengkap.'
            );
        }

        if (!in_array($role, $allowed_roles, true)) {
            throw new RuntimeException(
                'Role tidak valid.'
            );
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException(
                'Format email tidak valid.'
            );
        }


        $check_email = $pdo->prepare(
            "SELECT id
             FROM users
             WHERE email = :email
             AND id <> :id
             LIMIT 1"
        );

        $check_email->execute([
            'email' => $email,
            'id' => $user_id
        ]);

        if ($check_email->fetch()) {
            throw new RuntimeException(
                'Email sudah digunakan user lain.'
            );
        }


        $check_user = $pdo->prepare(
            "SELECT id, role
             FROM users
             WHERE id = :id
             LIMIT 1"
        );

        $check_user->execute([
            'id' => $user_id
        ]);

        $existing_user = $check_user->fetch();

        if (!$existing_user) {
            throw new RuntimeException(
                'User tidak ditemukan.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Prevent accidental removal of last administrator
        |--------------------------------------------------------------------------
        */

        if (
            $existing_user['role'] === 'administrator' &&
            $role !== 'administrator'
        ) {

            $admin_count = (int) $pdo->query(
                "SELECT COUNT(*)
                 FROM users
                 WHERE role = 'administrator'
                 AND status = 'active'"
            )->fetchColumn();

            if ($admin_count <= 1) {
                throw new RuntimeException(
                    'Minimal harus ada satu Administrator aktif.'
                );
            }
        }


        if ($password !== '') {

            if (mb_strlen($password) < 6) {
                throw new RuntimeException(
                    'Password minimal 6 karakter.'
                );
            }

            $password_hash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $pdo->prepare(
                "UPDATE users

                 SET
                    name = :name,
                    email = :email,
                    password = :password,
                    role = :role,
                    department_id = :department_id

                 WHERE id = :id"
            );

            $stmt->execute([
                'name' => $name,
                'email' => $email,
                'password' => $password_hash,
                'role' => $role,
                'department_id' => $department_id,
                'id' => $user_id
            ]);

        } else {

            $stmt = $pdo->prepare(
                "UPDATE users

                 SET
                    name = :name,
                    email = :email,
                    role = :role,
                    department_id = :department_id

                 WHERE id = :id"
            );

            $stmt->execute([
                'name' => $name,
                'email' => $email,
                'role' => $role,
                'department_id' => $department_id,
                'id' => $user_id
            ]);
        }


        /*
        |--------------------------------------------------------------------------
        | Update Current Session
        |--------------------------------------------------------------------------
        */

        if (
            $user_id === (int) $_SESSION['user_id']
        ) {

            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $email;
            $_SESSION['user_role'] = $role;
            $_SESSION['department_id'] = $department_id;
        }


        $_SESSION['user_success'] =
            'User berhasil diperbarui.';
    }


    /*
    |--------------------------------------------------------------------------
    | TOGGLE STATUS
    |--------------------------------------------------------------------------
    */

    elseif ($action === 'toggle_status') {

        if ($user_id <= 0) {
            throw new RuntimeException(
                'User tidak valid.'
            );
        }


        if ($user_id === (int) $_SESSION['user_id']) {
            throw new RuntimeException(
                'Anda tidak dapat menonaktifkan akun sendiri.'
            );
        }


        $stmt = $pdo->prepare(
            "SELECT
                id,
                role,
                status
             FROM users
             WHERE id = :id
             LIMIT 1"
        );

        $stmt->execute([
            'id' => $user_id
        ]);

        $target_user = $stmt->fetch();

        if (!$target_user) {
            throw new RuntimeException(
                'User tidak ditemukan.'
            );
        }


        if (
            $target_user['role'] === 'administrator' &&
            $target_user['status'] === 'active'
        ) {

            $admin_count = (int) $pdo->query(
                "SELECT COUNT(*)
                 FROM users
                 WHERE role = 'administrator'
                 AND status = 'active'"
            )->fetchColumn();

            if ($admin_count <= 1) {
                throw new RuntimeException(
                    'Administrator aktif terakhir tidak dapat dinonaktifkan.'
                );
            }
        }


        $new_status =
            $target_user['status'] === 'active'
            ? 'inactive'
            : 'active';


        $update_stmt = $pdo->prepare(
            "UPDATE users
             SET status = :status
             WHERE id = :id"
        );

        $update_stmt->execute([
            'status' => $new_status,
            'id' => $user_id
        ]);


        $_SESSION['user_success'] =
            $new_status === 'active'
            ? 'User berhasil diaktifkan.'
            : 'User berhasil dinonaktifkan.';
    }


    else {

        throw new RuntimeException(
            'Action tidak valid.'
        );
    }

} catch (Throwable $e) {

    $_SESSION['user_error'] =
        $e->getMessage();
}

header(
    'Location: ' .
    BASE_URL .
    '/admin/users.php'
);

exit;