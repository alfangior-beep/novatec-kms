<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SESSION['user_role'] !== 'administrator') {
    http_response_code(403);
    exit('Access denied.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/admin/categories.php');
    exit;
}

$action = trim($_POST['action'] ?? '');

$category_id = (int) ($_POST['category_id'] ?? 0);

$name = trim($_POST['name'] ?? '');
$icon = trim($_POST['icon'] ?? '');
$department_id = (int) ($_POST['department_id'] ?? 0);

try {

    /*
    |--------------------------------------------------------------------------
    | CREATE
    |--------------------------------------------------------------------------
    */

    if ($action === 'create') {

        if ($name === '') {
            throw new RuntimeException(
                'Nama kategori wajib diisi.'
            );
        }

        if ($icon === '') {
            $icon = 'bi-folder';
        }


        $check_stmt = $pdo->prepare(
            "SELECT id
             FROM categories
             WHERE name = :name
             LIMIT 1"
        );

        $check_stmt->execute([
            'name' => $name
        ]);

        if ($check_stmt->fetch()) {
            throw new RuntimeException(
                'Kategori tersebut sudah ada.'
            );
        }


        if ($department_id > 0) {

            $department_stmt = $pdo->prepare(
                "SELECT id
                 FROM departments
                 WHERE id = :id
                 LIMIT 1"
            );

            $department_stmt->execute([
                'id' => $department_id
            ]);

            if (!$department_stmt->fetch()) {
                throw new RuntimeException(
                    'Department tidak ditemukan.'
                );
            }

        } else {
            $department_id = null;
        }


        $stmt = $pdo->prepare(
            "INSERT INTO categories
            (
                name,
                icon,
                department_id
            )
            VALUES
            (
                :name,
                :icon,
                :department_id
            )"
        );

        $stmt->execute([
            'name' => $name,
            'icon' => $icon,
            'department_id' => $department_id
        ]);


        $_SESSION['category_success'] =
            'Kategori berhasil ditambahkan.';
    }


    /*
    |--------------------------------------------------------------------------
    | UPDATE
    |--------------------------------------------------------------------------
    */

    elseif ($action === 'update') {

        if (
            $category_id <= 0 ||
            $name === ''
        ) {
            throw new RuntimeException(
                'Data kategori tidak lengkap.'
            );
        }


        if ($icon === '') {
            $icon = 'bi-folder';
        }


        $check_stmt = $pdo->prepare(
            "SELECT id
             FROM categories
             WHERE name = :name
             AND id <> :id
             LIMIT 1"
        );

        $check_stmt->execute([
            'name' => $name,
            'id' => $category_id
        ]);

        if ($check_stmt->fetch()) {
            throw new RuntimeException(
                'Nama kategori sudah digunakan.'
            );
        }


        if ($department_id > 0) {

            $department_stmt = $pdo->prepare(
                "SELECT id
                 FROM departments
                 WHERE id = :id
                 LIMIT 1"
            );

            $department_stmt->execute([
                'id' => $department_id
            ]);

            if (!$department_stmt->fetch()) {
                throw new RuntimeException(
                    'Department tidak ditemukan.'
                );
            }

        } else {
            $department_id = null;
        }


        $stmt = $pdo->prepare(
            "UPDATE categories

             SET
                name = :name,
                icon = :icon,
                department_id = :department_id

             WHERE id = :id"
        );

        $stmt->execute([
            'name' => $name,
            'icon' => $icon,
            'department_id' => $department_id,
            'id' => $category_id
        ]);


        $_SESSION['category_success'] =
            'Kategori berhasil diperbarui.';
    }


    /*
    |--------------------------------------------------------------------------
    | DELETE
    |--------------------------------------------------------------------------
    */

    elseif ($action === 'delete') {

        if ($category_id <= 0) {
            throw new RuntimeException(
                'Kategori tidak valid.'
            );
        }


        $check_stmt = $pdo->prepare(
            "SELECT
                c.id,
                c.name,
                COUNT(k.id) AS knowledge_count

             FROM categories c

             LEFT JOIN knowledge k
                ON k.category_id = c.id

             WHERE c.id = :id

             GROUP BY
                c.id,
                c.name"
        );

        $check_stmt->execute([
            'id' => $category_id
        ]);

        $category = $check_stmt->fetch();

        if (!$category) {
            throw new RuntimeException(
                'Kategori tidak ditemukan.'
            );
        }


        if ((int) $category['knowledge_count'] > 0) {
            throw new RuntimeException(
                'Kategori tidak dapat dihapus karena masih digunakan oleh knowledge.'
            );
        }


        $delete_stmt = $pdo->prepare(
            "DELETE FROM categories
             WHERE id = :id"
        );

        $delete_stmt->execute([
            'id' => $category_id
        ]);


        $_SESSION['category_success'] =
            'Kategori berhasil dihapus.';
    }


    else {

        throw new RuntimeException(
            'Action tidak valid.'
        );
    }

} catch (Throwable $e) {

    $_SESSION['category_error'] =
        $e->getMessage();
}

header(
    'Location: ' .
    BASE_URL .
    '/admin/categories.php'
);

exit;