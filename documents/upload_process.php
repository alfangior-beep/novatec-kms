<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header(
        'Location: ' .
        BASE_URL .
        '/documents/upload.php'
    );
    exit;
}

$user_id = (int) $_SESSION['user_id'];

$knowledge_id = (int) ($_POST['knowledge_id'] ?? 0);

$file = $_FILES['document'] ?? null;

if ($knowledge_id <= 0 || !$file) {

    $_SESSION['document_error'] =
        'Knowledge dan file wajib dipilih.';

    header(
        'Location: ' .
        BASE_URL .
        '/documents/upload.php'
    );
    exit;
}

if ($file['error'] !== UPLOAD_ERR_OK) {

    $_SESSION['document_error'] =
        'File gagal diupload.';

    header(
        'Location: ' .
        BASE_URL .
        '/documents/upload.php'
    );
    exit;
}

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

if ($file['size'] > $max_file_size) {

    $_SESSION['document_error'] =
        'Ukuran file maksimal 20 MB.';

    header(
        'Location: ' .
        BASE_URL .
        '/documents/upload.php'
    );
    exit;
}

$original_name = basename($file['name']);

$extension = strtolower(
    pathinfo(
        $original_name,
        PATHINFO_EXTENSION
    )
);

if (!in_array($extension, $allowed_extensions, true)) {

    $_SESSION['document_error'] =
        'Jenis file tidak diperbolehkan.';

    header(
        'Location: ' .
        BASE_URL .
        '/documents/upload.php'
    );
    exit;
}

$finfo = new finfo(FILEINFO_MIME_TYPE);

$mime_type = $finfo->file(
    $file['tmp_name']
);

if (!in_array($mime_type, $allowed_mime_types, true)) {

    $_SESSION['document_error'] =
        'Tipe file tidak valid.';

    header(
        'Location: ' .
        BASE_URL .
        '/documents/upload.php'
    );
    exit;
}

try {

    /*
    |--------------------------------------------------------------------------
    | Validate Knowledge
    |--------------------------------------------------------------------------
    */

    $knowledge_stmt = $pdo->prepare(
        "SELECT
            id,
            department_id

         FROM knowledge

         WHERE id = :id
         AND status = 'Published'

         LIMIT 1"
    );

    $knowledge_stmt->execute([
        'id' => $knowledge_id
    ]);

    $knowledge = $knowledge_stmt->fetch();

    if (!$knowledge) {

        $_SESSION['document_error'] =
            'Knowledge yang dipilih tidak ditemukan.';

        header(
            'Location: ' .
            BASE_URL .
            '/documents/upload.php'
        );
        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | Upload Directory
    |--------------------------------------------------------------------------
    */

    $upload_directory =
        __DIR__ . '/../uploads/documents/';

    if (!is_dir($upload_directory)) {

        if (!mkdir($upload_directory, 0755, true)) {

            throw new RuntimeException(
                'Upload directory tidak dapat dibuat.'
            );
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Generated Filename
    |--------------------------------------------------------------------------
    */

    $generated_name =
        bin2hex(random_bytes(16)) .
        '.' .
        $extension;

    $destination =
        $upload_directory .
        $generated_name;

    if (
        !move_uploaded_file(
            $file['tmp_name'],
            $destination
        )
    ) {

        throw new RuntimeException(
            'File gagal disimpan.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Database
    |--------------------------------------------------------------------------
    */

    $relative_path =
        'uploads/documents/' .
        $generated_name;

    $stmt = $pdo->prepare(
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

    $stmt->execute([
        'knowledge_id' => $knowledge_id,
        'file_name' => $original_name,
        'file_path' => $relative_path,
        'file_size' => (int) $file['size'],
        'mime_type' => $mime_type,
        'uploaded_by' => $user_id
    ]);


    /*
    |--------------------------------------------------------------------------
    | Notify Knowledge Author
    |--------------------------------------------------------------------------
    */

    $author_stmt = $pdo->prepare(
        "SELECT author_id, title
         FROM knowledge
         WHERE id = :id
         LIMIT 1"
    );

    $author_stmt->execute([
        'id' => $knowledge_id
    ]);

    $knowledge_info = $author_stmt->fetch();

    if ($knowledge_info) {

        $notification_stmt = $pdo->prepare(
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

        $notification_stmt->execute([
            'user_id' => $knowledge_info['author_id'],
            'message' =>
                'A new document has been attached to "' .
                $knowledge_info['title'] .
                '".'
        ]);
    }


    $_SESSION['document_success'] =
        'Document berhasil diupload.';

    header(
        'Location: ' .
        BASE_URL .
        '/documents/index.php'
    );

    exit;

} catch (Throwable $e) {

    $_SESSION['document_error'] =
        'Document gagal diupload.';

    header(
        'Location: ' .
        BASE_URL .
        '/documents/upload.php'
    );

    exit;
}