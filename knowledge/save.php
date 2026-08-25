<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/knowledge/create.php');
    exit;
}

$user_id = (int) $_SESSION['user_id'];

$title = trim($_POST['title'] ?? '');
$category_id = (int) ($_POST['category_id'] ?? 0);
$department_id = (int) ($_POST['department_id'] ?? 0);
$knowledge_type = trim($_POST['knowledge_type'] ?? '');
$description = trim($_POST['description'] ?? '');
$problem = trim($_POST['problem'] ?? '');
$content = trim($_POST['content'] ?? '');
$solution = trim($_POST['solution'] ?? '');
$tags_input = trim($_POST['tags'] ?? '');

$action = $_POST['action'] ?? 'submit';

if (!in_array($action, ['draft', 'submit'], true)) {
    $action = 'submit';
}

$is_draft = $action === 'draft';

$old_data = [
    'title' => $title,
    'category_id' => $category_id,
    'department_id' => $department_id,
    'knowledge_type' => $knowledge_type,
    'description' => $description,
    'problem' => $problem,
    'content' => $content,
    'solution' => $solution,
    'tags' => $tags_input
];

$_SESSION['knowledge_old'] = $old_data;

/*
|--------------------------------------------------------------------------
| Validation
|--------------------------------------------------------------------------
*/

if ($title === '') {

    $_SESSION['knowledge_error'] =
        'Judul knowledge wajib diisi.';

    header(
        'Location: ' .
        BASE_URL .
        '/knowledge/create.php'
    );

    exit;
}


/*
|--------------------------------------------------------------------------
| Draft
|--------------------------------------------------------------------------
|
| Draft boleh belum lengkap.
|
*/

if ($is_draft) {

    if ($knowledge_type === '') {
        $knowledge_type = 'Tutorial';
    }

    $category_id =
        $category_id > 0
        ? $category_id
        : null;

    $department_id =
        $department_id > 0
        ? $department_id
        : null;

}


/*
|--------------------------------------------------------------------------
| Submit for Review
|--------------------------------------------------------------------------
*/

else {

    if (
        $category_id <= 0 ||
        $department_id <= 0 ||
        $knowledge_type === '' ||
        $description === '' ||
        $content === ''
    ) {

        $_SESSION['knowledge_error'] =
            'Field wajib belum lengkap.';

        header(
            'Location: ' .
            BASE_URL .
            '/knowledge/create.php'
        );

        exit;
    }

}

/*
|--------------------------------------------------------------------------
| Validate Category & Department
|--------------------------------------------------------------------------
*/

try {

    /*
    |--------------------------------------------------------------------------
    | Category
    |--------------------------------------------------------------------------
    */

    if ($category_id !== null) {

        $check_category = $pdo->prepare(
            "SELECT id
             FROM categories
             WHERE id = :id
             LIMIT 1"
        );

        $check_category->execute([
            'id' => $category_id
        ]);

        if (!$check_category->fetch()) {

            $_SESSION['knowledge_error'] =
                'Category tidak ditemukan.';

            header(
                'Location: ' .
                BASE_URL .
                '/knowledge/create.php'
            );

            exit;
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Department
    |--------------------------------------------------------------------------
    */

    if ($department_id !== null) {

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

            $_SESSION['knowledge_error'] =
                'Department tidak ditemukan.';

            header(
                'Location: ' .
                BASE_URL .
                '/knowledge/create.php'
            );

            exit;
        }
    }

} catch (PDOException $e) {

    $_SESSION['knowledge_error'] =
        'Tidak dapat memvalidasi data.';

    header(
        'Location: ' .
        BASE_URL .
        '/knowledge/create.php'
    );

    exit;
}

/*
|--------------------------------------------------------------------------
| File Validation
|--------------------------------------------------------------------------
*/

$uploaded_file = $_FILES['attachment'] ?? null;

$allowed_extensions = [
    'pdf',
    'doc',
    'docx',
    'xls',
    'xlsx',
    'ppt',
    'pptx',
    'jpg',
    'jpeg',
    'png'
];

$allowed_mime_types = [
    'application/pdf',

    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',

    'application/vnd.ms-excel',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',

    'application/vnd.ms-powerpoint',
    'application/vnd.openxmlformats-officedocument.presentationml.presentation',

    'image/jpeg',
    'image/png'
];

$max_file_size = MAX_FILE_SIZE;

$file_ready = false;

$file_original_name = null;
$file_extension = null;
$file_mime = null;
$file_size = 0;
$temp_file = null;

if ($uploaded_file && $uploaded_file['error'] !== UPLOAD_ERR_NO_FILE) {

    if ($uploaded_file['error'] !== UPLOAD_ERR_OK) {

        $_SESSION['knowledge_error'] =
            'File gagal diupload.';

        header('Location: ' . BASE_URL . '/knowledge/create.php');
        exit;
    }

    if ($uploaded_file['size'] > $max_file_size) {

        $_SESSION['knowledge_error'] =
            'Ukuran file maksimal 20 MB.';

        header('Location: ' . BASE_URL . '/knowledge/create.php');
        exit;
    }

    $file_original_name = basename(
        $uploaded_file['name']
    );

    $file_extension = strtolower(
        pathinfo(
            $file_original_name,
            PATHINFO_EXTENSION
        )
    );

    if (!in_array($file_extension, $allowed_extensions, true)) {

        $_SESSION['knowledge_error'] =
            'Jenis file tidak diperbolehkan.';

        header('Location: ' . BASE_URL . '/knowledge/create.php');
        exit;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);

    $file_mime = $finfo->file(
        $uploaded_file['tmp_name']
    );

    if (!in_array($file_mime, $allowed_mime_types, true)) {

        $_SESSION['knowledge_error'] =
            'Tipe file tidak valid.';

        header('Location: ' . BASE_URL . '/knowledge/create.php');
        exit;
    }

    $file_size = (int) $uploaded_file['size'];

    $temp_file = $uploaded_file['tmp_name'];

    $file_ready = true;
}

/*
|--------------------------------------------------------------------------
| Parse Tags
|--------------------------------------------------------------------------
*/

$tags = [];

if ($tags_input !== '') {

    $raw_tags = explode(',', $tags_input);

    foreach ($raw_tags as $tag_name) {

        $tag_name = trim($tag_name);

        if ($tag_name === '') {
            continue;
        }

        if (mb_strlen($tag_name) > 100) {
            $tag_name = mb_substr($tag_name, 0, 100);
        }

        $tags[] = $tag_name;
    }

    $tags = array_values(
        array_unique($tags)
    );
}

/*
|--------------------------------------------------------------------------
| Database Transaction
|--------------------------------------------------------------------------
*/

try {

    $pdo->beginTransaction();


    /*
    |--------------------------------------------------------------------------
    | Insert Knowledge
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare(
        "INSERT INTO knowledge
        (
            title,
            content,
            category_id,
            department_id,
            author_id,
            knowledge_type,
            status,
            version,
            views,
            description,
            problem,
            solution
        )
        VALUES
        (
            :title,
            :content,
            :category_id,
            :department_id,
            :author_id,
            :knowledge_type,
            :status,
            '1.0',
            0,
            :description,
            :problem,
            :solution
        )"
    );

    $stmt->execute([
        'title' => $title,
        'content' => $content,
        'category_id' => $category_id,
        'department_id' => $department_id,
        'author_id' => $user_id,
        'knowledge_type' => $knowledge_type,
        'status' => $is_draft ? 'Draft' : 'Pending',
        'description' => $description,
        'problem' => $problem,
        'solution' => $solution
    ]);

    $knowledge_id = (int) $pdo->lastInsertId();


    /*
    |--------------------------------------------------------------------------
    | Save Initial Version
    |--------------------------------------------------------------------------
    */

    $version_stmt = $pdo->prepare(
        "INSERT INTO knowledge_versions
        (
            knowledge_id,
            version,
            content,
            edited_by
        )
        VALUES
        (
            :knowledge_id,
            '1.0',
            :content,
            :edited_by
        )"
    );

    $version_stmt->execute([
        'knowledge_id' => $knowledge_id,
        'content' => $content,
        'edited_by' => $user_id
    ]);


    /*
    |--------------------------------------------------------------------------
    | Save Tags
    |--------------------------------------------------------------------------
    */

    if (!empty($tags)) {

        foreach ($tags as $tag_name) {

            $tag_stmt = $pdo->prepare(
                "SELECT id
                 FROM tags
                 WHERE name = :name
                 LIMIT 1"
            );

            $tag_stmt->execute([
                'name' => $tag_name
            ]);

            $tag_id = $tag_stmt->fetchColumn();

            if (!$tag_id) {

                $insert_tag = $pdo->prepare(
                    "INSERT INTO tags
                    (name)
                    VALUES
                    (:name)"
                );

                $insert_tag->execute([
                    'name' => $tag_name
                ]);

                $tag_id = $pdo->lastInsertId();
            }

            $relation_stmt = $pdo->prepare(
                "INSERT IGNORE INTO knowledge_tags
                (
                    knowledge_id,
                    tag_id
                )
                VALUES
                (
                    :knowledge_id,
                    :tag_id
                )"
            );

            $relation_stmt->execute([
                'knowledge_id' => $knowledge_id,
                'tag_id' => $tag_id
            ]);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Save Attachment
    |--------------------------------------------------------------------------
    */

    if ($file_ready) {

        $upload_directory =
            __DIR__ . '/../uploads/knowledge/';

        if (!is_dir($upload_directory)) {

            if (!mkdir($upload_directory, 0755, true)) {

                throw new RuntimeException(
                    'Upload directory cannot be created.'
                );
            }
        }

        $generated_name =
            bin2hex(random_bytes(16)) .
            '.' .
            $file_extension;

        $destination =
            $upload_directory .
            $generated_name;

        if (
            !move_uploaded_file(
                $temp_file,
                $destination
            )
        ) {

            throw new RuntimeException(
                'File could not be saved.'
            );
        }

        $relative_path =
            'uploads/knowledge/' .
            $generated_name;

        $document_stmt = $pdo->prepare(
            "INSERT INTO documents
            (
                knowledge_id,
                file_name,
                file_path,
                file_size,
                mime_type,
                uploaded_by,
                version
            )
            VALUES
            (
                :knowledge_id,
                :file_name,
                :file_path,
                :file_size,
                :mime_type,
                :uploaded_by,
                '1.0'
            )"
        );

        $document_stmt->execute([
            'knowledge_id' => $knowledge_id,
            'file_name' => $file_original_name,
            'file_path' => $relative_path,
            'file_size' => $file_size,
            'mime_type' => $file_mime,
            'uploaded_by' => $user_id
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | Notify Managers & Administrators
    |--------------------------------------------------------------------------
    */

    if (!$is_draft) {

    $notify_stmt = $pdo->prepare(
        "SELECT id
         FROM users
         WHERE status = 'active'
         AND role IN ('manager', 'administrator')
         AND (
             role = 'administrator'
             OR department_id = :department_id
         )"
    );

    $notify_stmt->execute([
        'department_id' => $department_id
    ]);

    $reviewers = $notify_stmt->fetchAll();

    $notification_message =
        'New knowledge submission requires review: ' .
        $title;

    foreach ($reviewers as $reviewer) {

        $notification_insert = $pdo->prepare(
            "INSERT INTO notifications
            (
                user_id,
                message,
                is_read
            )
            VALUES
            (
                :user_id,
                :message,
                0
            )"
        );

        $notification_insert->execute([
            'user_id' => $reviewer['id'],
            'message' => $notification_message
        ]);
    }

    }

    /*
    |--------------------------------------------------------------------------
    | Commit
    |--------------------------------------------------------------------------
    */

    $pdo->commit();

    unset($_SESSION['knowledge_old']);

    if ($is_draft) {

        $_SESSION['knowledge_success'] =
            'Knowledge berhasil disimpan sebagai draft.';

    } else {

        $_SESSION['knowledge_success'] =
            'Knowledge berhasil dikirim dan sedang menunggu review.';

    }

    header(
        'Location: ' .
        BASE_URL .
        '/knowledge/my-knowledge.php'
    );

    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $_SESSION['knowledge_error'] =
        'Knowledge gagal disimpan. Silakan coba lagi.';

    header(
        'Location: ' .
        BASE_URL .
        '/knowledge/create.php'
    );

    exit;
}