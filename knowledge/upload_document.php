<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header(
        'Location: ' .
        BASE_URL .
        '/knowledge/my-knowledge.php'
    );
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$knowledge_id = (int) ($_POST['knowledge_id'] ?? 0);

if ($knowledge_id <= 0) {
    $_SESSION['knowledge_error'] =
        'Knowledge tidak valid.';

    header(
        'Location: ' .
        BASE_URL .
        '/knowledge/my-knowledge.php'
    );
    exit;
}


/*
|--------------------------------------------------------------------------
| Verify Ownership
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare(
    "SELECT id, title, author_id, status, version
     FROM knowledge
     WHERE id = :id
     AND author_id = :author_id
     LIMIT 1"
);

$stmt->execute([
    'id' => $knowledge_id,
    'author_id' => $user_id
]);

$knowledge = $stmt->fetch();

if (!$knowledge) {
    $_SESSION['knowledge_error'] =
        'Anda tidak memiliki akses untuk mengubah attachment knowledge ini.';

    header(
        'Location: ' .
        BASE_URL .
        '/knowledge/my-knowledge.php'
    );
    exit;
}


/*
|--------------------------------------------------------------------------
| Validate File
|--------------------------------------------------------------------------
*/

if (
    !isset($_FILES['document']) ||
    $_FILES['document']['error'] !== UPLOAD_ERR_OK
) {
    $_SESSION['knowledge_error'] =
        'File gagal diupload.';

    header(
        'Location: ' .
        BASE_URL .
        '/knowledge/edit.php?id=' .
        $knowledge_id
    );
    exit;
}

$file = $_FILES['document'];

$original_name = basename($file['name']);
$file_size = (int) $file['size'];
$tmp_name = $file['tmp_name'];

$extension = strtolower(
    pathinfo($original_name, PATHINFO_EXTENSION)
);


/*
|--------------------------------------------------------------------------
| Allowed Extensions
|--------------------------------------------------------------------------
*/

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

if (!in_array($extension, $allowed_extensions, true)) {

    $_SESSION['knowledge_error'] =
        'Jenis file tidak diperbolehkan.';

    header(
        'Location: ' .
        BASE_URL .
        '/knowledge/edit.php?id=' .
        $knowledge_id
    );
    exit;
}


/*
|--------------------------------------------------------------------------
| Maximum File Size
|--------------------------------------------------------------------------
| 10 MB
|--------------------------------------------------------------------------
*/

$max_size = 10 * 1024 * 1024;

if ($file_size <= 0 || $file_size > $max_size) {

    $_SESSION['knowledge_error'] =
        'Ukuran file maksimal adalah 10 MB.';

    header(
        'Location: ' .
        BASE_URL .
        '/knowledge/edit.php?id=' .
        $knowledge_id
    );
    exit;
}


/*
|--------------------------------------------------------------------------
| MIME Validation
|--------------------------------------------------------------------------
*/

$finfo = new finfo(FILEINFO_MIME_TYPE);

$mime_type = $finfo->file($tmp_name);

$allowed_mimes = [

    'pdf' => [
        'application/pdf'
    ],

    'doc' => [
        'application/msword'
    ],

    'docx' => [
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
    ],

    'xls' => [
        'application/vnd.ms-excel'
    ],

    'xlsx' => [
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
    ],

    'ppt' => [
        'application/vnd.ms-powerpoint'
    ],

    'pptx' => [
        'application/vnd.openxmlformats-officedocument.presentationml.presentation'
    ],

    'jpg' => [
        'image/jpeg'
    ],

    'jpeg' => [
        'image/jpeg'
    ],

    'png' => [
        'image/png'
    ]

];

if (
    !isset($allowed_mimes[$extension]) ||
    !in_array(
        $mime_type,
        $allowed_mimes[$extension],
        true
    )
) {

    $_SESSION['knowledge_error'] =
        'Tipe file tidak sesuai dengan ekstensi file.';

    header(
        'Location: ' .
        BASE_URL .
        '/knowledge/edit.php?id=' .
        $knowledge_id
    );
    exit;
}


/*
|--------------------------------------------------------------------------
| Upload Directory
|--------------------------------------------------------------------------
*/

$upload_directory =
    __DIR__ .
    '/../uploads/documents/';

if (!is_dir($upload_directory)) {

    if (
        !mkdir(
            $upload_directory,
            0755,
            true
        )
    ) {

        $_SESSION['knowledge_error'] =
            'Folder upload tidak dapat dibuat.';

        header(
            'Location: ' .
            BASE_URL .
            '/knowledge/edit.php?id=' .
            $knowledge_id
        );
        exit;
    }
}


/*
|--------------------------------------------------------------------------
| Generate Server Filename
|--------------------------------------------------------------------------
*/

$generated_name =
    bin2hex(random_bytes(16)) .
    '.' .
    $extension;

$destination =
    $upload_directory .
    $generated_name;


/*
|--------------------------------------------------------------------------
| Move Uploaded File
|--------------------------------------------------------------------------
*/

if (!move_uploaded_file(
    $tmp_name,
    $destination
)) {

    $_SESSION['knowledge_error'] =
        'File gagal dipindahkan ke server.';

    header(
        'Location: ' .
        BASE_URL .
        '/knowledge/edit.php?id=' .
        $knowledge_id
    );
    exit;
}


/*
|--------------------------------------------------------------------------
| Database Path
|--------------------------------------------------------------------------
*/

$file_path =
    'uploads/documents/' .
    $generated_name;


/*
|--------------------------------------------------------------------------
| Save Database Record
|--------------------------------------------------------------------------
*/

try {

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
            :version
        )"
    );

    $stmt->execute([

        'knowledge_id' => $knowledge_id,

        'file_name' => $original_name,

        'file_path' => $file_path,

        'file_size' => $file_size,

        'mime_type' => $mime_type,

        'uploaded_by' => $user_id,

        'version' => $knowledge['version']

    ]);


    /*
    |--------------------------------------------------------------------------
    | Notification
    |--------------------------------------------------------------------------
    */

    $reviewer_stmt = $pdo->prepare(
        "SELECT id
         FROM users
         WHERE status = 'active'
         AND role IN ('manager', 'administrator')
         AND (
             role = 'administrator'
             OR department_id = (
                 SELECT department_id
                 FROM knowledge
                 WHERE id = :knowledge_id
             )
         )"
    );

    $reviewer_stmt->execute([
        'knowledge_id' => $knowledge_id
    ]);

    $reviewers =
        $reviewer_stmt->fetchAll();


    foreach ($reviewers as $reviewer) {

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

            'user_id' => $reviewer['id'],

            'message' =>
                'A new document has been attached to "' .
                $knowledge['title'] .
                '".'

        ]);

    }


    $_SESSION['knowledge_success'] =
        'Document berhasil ditambahkan.';

} catch (Throwable $e) {

    /*
    | Delete physical file if database insert fails.
    */

    if (is_file($destination)) {
        unlink($destination);
    }

    $_SESSION['knowledge_error'] =
        'Document gagal disimpan: ' .
        $e->getMessage();
}


header(
    'Location: ' .
    BASE_URL .
    '/knowledge/edit.php?id=' .
    $knowledge_id
);

exit;