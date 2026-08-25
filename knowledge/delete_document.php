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

$document_id =
    (int) ($_POST['document_id'] ?? 0);

$knowledge_id =
    (int) ($_POST['knowledge_id'] ?? 0);


if (
    $document_id <= 0 ||
    $knowledge_id <= 0
) {

    $_SESSION['knowledge_error'] =
        'Document tidak valid.';

    header(
        'Location: ' .
        BASE_URL .
        '/knowledge/my-knowledge.php'
    );

    exit;
}


/*
|--------------------------------------------------------------------------
| Verify Document + Knowledge Ownership
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare(
    "SELECT
        d.id,
        d.file_path,
        d.file_name,
        d.knowledge_id,
        k.title,
        k.author_id
     FROM documents d
     INNER JOIN knowledge k
        ON k.id = d.knowledge_id
     WHERE d.id = :document_id
     AND d.knowledge_id = :knowledge_id
     AND k.author_id = :author_id
     LIMIT 1"
);

$stmt->execute([

    'document_id' => $document_id,

    'knowledge_id' => $knowledge_id,

    'author_id' => $user_id

]);

$document =
    $stmt->fetch();


if (!$document) {

    $_SESSION['knowledge_error'] =
        'Anda tidak memiliki akses untuk menghapus document ini.';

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
| Delete Database Record
|--------------------------------------------------------------------------
*/

try {

    $pdo->beginTransaction();


    $delete_stmt = $pdo->prepare(
        "DELETE FROM documents
         WHERE id = :id
         AND knowledge_id = :knowledge_id"
    );

    $delete_stmt->execute([

        'id' => $document_id,

        'knowledge_id' => $knowledge_id

    ]);


    /*
    |--------------------------------------------------------------------------
    | Delete Physical File
    |--------------------------------------------------------------------------
    */

    $physical_path =
        __DIR__ .
        '/../' .
        ltrim(
            $document['file_path'],
            '/'
        );


    if (
        is_file($physical_path)
    ) {

        unlink($physical_path);

    }


    $pdo->commit();


    $_SESSION['knowledge_success'] =
        'Document "' .
        $document['file_name'] .
        '" berhasil dihapus.';


} catch (Throwable $e) {

    if ($pdo->inTransaction()) {

        $pdo->rollBack();

    }

    $_SESSION['knowledge_error'] =
        'Document gagal dihapus: ' .
        $e->getMessage();
}


header(
    'Location: ' .
    BASE_URL .
    '/knowledge/edit.php?id=' .
    $knowledge_id
);

exit;