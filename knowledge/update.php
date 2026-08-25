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

$knowledge_id = (int) ($_POST['knowledge_id'] ?? 0);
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

$action = $_POST['action'] ?? 'save';

if (!in_array($action, ['draft', 'save', 'submit'], true)) {
    $action = 'save';
}

$allowed_types = [
    'SOP',
    'Troubleshooting',
    'Best Practice',
    'Tutorial',
    'Training',
    'Policy'
];

/*
|--------------------------------------------------------------------------
| Basic Validation
|--------------------------------------------------------------------------
*/

if (
    $knowledge_id <= 0 ||
    $title === ''
) {

    $_SESSION['knowledge_error'] =
        'Judul knowledge wajib diisi.';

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
| Full Validation When Submitting
|--------------------------------------------------------------------------
*/

if ($action === 'submit') {

    if (
        $category_id <= 0 ||
        $department_id <= 0 ||
        $knowledge_type === '' ||
        $description === '' ||
        $content === ''
    ) {

        $_SESSION['knowledge_error'] =
            'Field wajib belum lengkap. Lengkapi knowledge sebelum submit.';

        header(
            'Location: ' .
            BASE_URL .
            '/knowledge/edit.php?id=' .
            $knowledge_id
        );

        exit;
    }
}

if (!in_array($knowledge_type, $allowed_types, true)) {
    $_SESSION['knowledge_error'] =
        'Knowledge type tidak valid.';

    header(
        'Location: ' .
        BASE_URL .
        '/knowledge/edit.php?id=' .
        $knowledge_id
    );

    exit;
}

if (mb_strlen($title) > 255) {
    $_SESSION['knowledge_error'] =
        'Judul terlalu panjang.';

    header(
        'Location: ' .
        BASE_URL .
        '/knowledge/edit.php?id=' .
        $knowledge_id
    );

    exit;
}

if (mb_strlen($description) > 1000) {
    $_SESSION['knowledge_error'] =
        'Deskripsi terlalu panjang.';

    header(
        'Location: ' .
        BASE_URL .
        '/knowledge/edit.php?id=' .
        $knowledge_id
    );

    exit;
}

try {

    $pdo->beginTransaction();


    /*
    |--------------------------------------------------------------------------
    | Lock Original Knowledge
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare(
        "SELECT *
         FROM knowledge
         WHERE id = :id
         AND author_id = :author_id
         AND status IN ('Draft', 'Rejected', 'Published', 'Archived')
         LIMIT 1
         FOR UPDATE"
    );

    $stmt->execute([
        'id' => $knowledge_id,
        'author_id' => $user_id
    ]);

    $knowledge = $stmt->fetch();

    if (!$knowledge) {

        throw new RuntimeException(
            'Knowledge tidak dapat diedit.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Determine Workflow
    |--------------------------------------------------------------------------
    */

    $original_status = $knowledge['status'];

    /*
    |--------------------------------------------------------------------------
    | Published
    |--------------------------------------------------------------------------
    |
    | Keep published version intact.
    | Create a new Pending revision.
    |
    */

    if ($original_status === 'Published') {

        $current_version =
            (float) $knowledge['version'];

        $new_version = number_format(
            $current_version + 0.1,
            1,
            '.',
            ''
        );


        /*
        |--------------------------------------------------------------------------
        | Create Revision
        |--------------------------------------------------------------------------
        */

        $revision_stmt = $pdo->prepare(
            "INSERT INTO knowledge
            (
                parent_id,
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
                solution,
                rejection_reason
            )

            VALUES
            (
                :parent_id,
                :title,
                :content,
                :category_id,
                :department_id,
                :author_id,
                :knowledge_type,
                'Pending',
                :version,
                0,
                :description,
                :problem,
                :solution,
                NULL
            )"
        );

        $revision_stmt->execute([
            'parent_id' => $knowledge_id,
            'title' => $title,
            'content' => $content,
            'category_id' => $category_id,
            'department_id' => $department_id,
            'author_id' => $user_id,
            'knowledge_type' => $knowledge_type,
            'version' => $new_version,
            'description' => $description,
            'problem' => $problem,
            'solution' => $solution
        ]);

        $revision_id =
            (int) $pdo->lastInsertId();

        /*
        |--------------------------------------------------------------------------
        | Upload Attachment For New Revision
        |--------------------------------------------------------------------------
        */

        if (
            isset($_FILES['document']) &&
            $_FILES['document']['error'] === UPLOAD_ERR_OK
        ) {

            $file = $_FILES['document'];

            $original_name =
                basename($file['name']);

            $tmp_name =
                $file['tmp_name'];

            $file_size =
                (int) $file['size'];

            $extension =
                strtolower(
                    pathinfo(
                        $original_name,
                        PATHINFO_EXTENSION
                    )
                );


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


            if (
                !in_array(
                    $extension,
                    $allowed_extensions,
                    true
                )
            ) {

                throw new RuntimeException(
                    'Jenis file attachment tidak diperbolehkan.'
                );

            }


            if (
                $file_size <= 0 ||
                $file_size > 10 * 1024 * 1024
            ) {

                throw new RuntimeException(
                    'Ukuran attachment maksimal 10 MB.'
                );

            }


            /*
            |--------------------------------------------------------------------------
            | MIME Validation
            |--------------------------------------------------------------------------
            */

            $finfo =
                new finfo(FILEINFO_MIME_TYPE);

            $mime_type =
                $finfo->file($tmp_name);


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

                throw new RuntimeException(
                    'Tipe MIME attachment tidak valid.'
                );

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

                    throw new RuntimeException(
                        'Folder upload tidak dapat dibuat.'
                    );

                }

            }


            /*
            |--------------------------------------------------------------------------
            | Generated Filename
            |--------------------------------------------------------------------------
            */

            $generated_name =
                bin2hex(
                    random_bytes(16)
                ) .
                '.' .
                $extension;


            $destination =
                $upload_directory .
                $generated_name;


            if (
                !move_uploaded_file(
                    $tmp_name,
                    $destination
                )
            ) {

                throw new RuntimeException(
                    'Attachment gagal disimpan.'
                );

            }


            $file_path =
                'uploads/documents/' .
                $generated_name;


            /*
            |--------------------------------------------------------------------------
            | Insert Document
            |--------------------------------------------------------------------------
            */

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
                    :version
                )"
            );


            $document_stmt->execute([

                'knowledge_id' => $revision_id,

                'file_name' => $original_name,

                'file_path' => $file_path,

                'file_size' => $file_size,

                'mime_type' => $mime_type,

                'uploaded_by' => $user_id,

                'version' => $new_version

            ]);

        }
            
        /*
        |--------------------------------------------------------------------------
        | Version Record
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
                :version,
                :content,
                :edited_by
            )"
        );

        $version_stmt->execute([
            'knowledge_id' => $revision_id,
            'version' => $new_version,
            'content' => $content,
            'edited_by' => $user_id
        ]);


        /*
        |--------------------------------------------------------------------------
        | Copy Tags
        |--------------------------------------------------------------------------
        */

        $tags = [];

        if ($tags_input !== '') {

            foreach (
                explode(',', $tags_input)
                as $tag
            ) {

                $tag = trim($tag);

                if ($tag !== '') {
                    $tags[] =
                        mb_substr($tag, 0, 100);
                }

            }

        }

        $tags = array_values(
            array_unique($tags)
        );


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

            $tag_id =
                $tag_stmt->fetchColumn();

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

                $tag_id =
                    $pdo->lastInsertId();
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
                'knowledge_id' => $revision_id,
                'tag_id' => $tag_id
            ]);
        }


        /*
        |--------------------------------------------------------------------------
        | Notify Reviewers
        |--------------------------------------------------------------------------
        */

        $reviewer_stmt = $pdo->prepare(
            "SELECT id
             FROM users
             WHERE status = 'active'
             AND role IN ('manager', 'administrator')
             AND (
                 role = 'administrator'
                 OR department_id = :department_id
             )"
        );

        $reviewer_stmt->execute([
            'department_id' => $department_id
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
                    'A revision for "' .
                    $title .
                    '" has been submitted for review.'
            ]);
        }


        $pdo->commit();


        $_SESSION['knowledge_success'] =
            'Revision berhasil dibuat dan dikirim untuk review.';

        header(
            'Location: ' .
            BASE_URL .
            '/knowledge/my-knowledge.php'
        );

        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | Draft / Rejected
    |--------------------------------------------------------------------------
    */

    /*
    |--------------------------------------------------------------------------
    | Determine New Status
    |--------------------------------------------------------------------------
    */

    if ($action === 'submit') {

        /*
        |--------------------------------------------------------------------------
        | Submit Workflow
        |--------------------------------------------------------------------------
        |
        | Draft    → Pending
        | Rejected → Pending
        | Archived → Pending
        |
        */

        $new_status = 'Pending';

    } else {

        /*
        |--------------------------------------------------------------------------
        | Save Draft
        |--------------------------------------------------------------------------
        */

        $new_status = 'Draft';
    }

    $current_version =
        (float) $knowledge['version'];

    $new_version = number_format(
        $current_version + 0.1,
        1,
        '.',
        ''
    );


    /*
    |--------------------------------------------------------------------------
    | Update Existing Record
    |--------------------------------------------------------------------------
    */

    $update_stmt = $pdo->prepare(
        "UPDATE knowledge

         SET
            title = :title,
            content = :content,
            category_id = :category_id,
            department_id = :department_id,
            knowledge_type = :knowledge_type,
            status = :status,
            version = :version,
            description = :description,
            problem = :problem,
            solution = :solution,
            rejection_reason = NULL,
            updated_at = CURRENT_TIMESTAMP

         WHERE id = :id"
    );

    $update_stmt->execute([
        'title' => $title,
        'content' => $content,
        'category_id' => $category_id,
        'department_id' => $department_id,
        'knowledge_type' => $knowledge_type,
        'status' => $new_status,
        'version' => $new_version,
        'description' => $description,
        'problem' => $problem,
        'solution' => $solution,
        'id' => $knowledge_id
    ]);

    /*
    |--------------------------------------------------------------------------
    | Upload Attachment To Existing Knowledge
    |--------------------------------------------------------------------------
    */

    if (
        isset($_FILES['document']) &&
        $_FILES['document']['error'] === UPLOAD_ERR_OK
    ) {

        $file = $_FILES['document'];

        $original_name =
            basename($file['name']);

        $tmp_name =
            $file['tmp_name'];

        $file_size =
            (int) $file['size'];

        $extension =
            strtolower(
                pathinfo(
                    $original_name,
                    PATHINFO_EXTENSION
                )
            );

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

        if (
            !in_array(
                $extension,
                $allowed_extensions,
                true
            )
        ) {

            throw new RuntimeException(
                'Jenis file attachment tidak diperbolehkan.'
            );

        }

        if (
            $file_size <= 0 ||
            $file_size > 10 * 1024 * 1024
        ) {

            throw new RuntimeException(
                'Ukuran attachment maksimal 10 MB.'
            );

        }

        $finfo =
            new finfo(FILEINFO_MIME_TYPE);

        $mime_type =
            $finfo->file($tmp_name);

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

            throw new RuntimeException(
                'Tipe file attachment tidak valid.'
            );

        }

        $upload_directory =
            __DIR__ .
            '/../uploads/documents/';

        if (!is_dir($upload_directory)) {

            mkdir(
                $upload_directory,
                0755,
                true
            );

        }

        $generated_name =
            bin2hex(
                random_bytes(16)
            ) .
            '.' .
            $extension;

        $destination =
            $upload_directory .
            $generated_name;

        if (
            !move_uploaded_file(
                $tmp_name,
                $destination
            )
        ) {

            throw new RuntimeException(
                'Attachment gagal disimpan.'
            );

        }

        $file_path =
            'uploads/documents/' .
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
                :version
            )"
        );

        $document_stmt->execute([

            'knowledge_id' => $knowledge_id,

            'file_name' => $original_name,

            'file_path' => $file_path,

            'file_size' => $file_size,

            'mime_type' => $mime_type,

            'uploaded_by' => $user_id,

            'version' => $new_version

        ]);

    }

    /*
    |--------------------------------------------------------------------------
    | Version History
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
            :version,
            :content,
            :edited_by
        )"
    );

    $version_stmt->execute([
        'knowledge_id' => $knowledge_id,
        'version' => $new_version,
        'content' => $content,
        'edited_by' => $user_id
    ]);


    /*
    |--------------------------------------------------------------------------
    | Refresh Tags
    |--------------------------------------------------------------------------
    */

    $delete_tags = $pdo->prepare(
        "DELETE FROM knowledge_tags
         WHERE knowledge_id = :knowledge_id"
    );

    $delete_tags->execute([
        'knowledge_id' => $knowledge_id
    ]);


    $tags = [];

    if ($tags_input !== '') {

        foreach (
            explode(',', $tags_input)
            as $tag
        ) {

            $tag = trim($tag);

            if ($tag !== '') {
                $tags[] =
                    mb_substr($tag, 0, 100);
            }
        }
    }


    $tags = array_values(
        array_unique($tags)
    );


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

        $tag_id =
            $tag_stmt->fetchColumn();

        if (!$tag_id) {

            $insert_tag = $pdo->prepare(
                "INSERT INTO tags (name)
                 VALUES (:name)"
            );

            $insert_tag->execute([
                'name' => $tag_name
            ]);

            $tag_id =
                $pdo->lastInsertId();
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


    /*
    |--------------------------------------------------------------------------
    | Notify Reviewers When Rejected Is Resubmitted
    |--------------------------------------------------------------------------
    */

    if ($new_status === 'Pending') {

        $reviewer_stmt = $pdo->prepare(
            "SELECT id
             FROM users
             WHERE status = 'active'
             AND role IN ('manager', 'administrator')
             AND (
                 role = 'administrator'
                 OR department_id = :department_id
             )"
        );

        $reviewer_stmt->execute([
            'department_id' => $department_id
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
                    'Knowledge "' .
                    $title .
                    '" has been resubmitted for review.'
            ]);
        }
    }


    $pdo->commit();


    $_SESSION['knowledge_success'] =
        $new_status === 'Pending'
        ? 'Knowledge berhasil diperbaiki dan dikirim kembali untuk review.'
        : 'Draft berhasil diperbarui.';

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $_SESSION['knowledge_error'] =
        'Knowledge gagal diperbarui: ' .
        $e->getMessage();
}

header(
    'Location: ' .
    BASE_URL .
    '/knowledge/my-knowledge.php'
);

exit;