<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$knowledge_id = (int) ($_GET['id'] ?? 0);
$user_id = (int) $_SESSION['user_id'];

if ($knowledge_id <= 0) {
    header(
        'Location: ' .
        BASE_URL .
        '/knowledge/my-knowledge.php'
    );
    exit;
}

try {

    $pdo->beginTransaction();

    /*
    |--------------------------------------------------------------------------
    | Get Own Knowledge
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare(
        "SELECT
            id,
            title,
            status,
            parent_id

         FROM knowledge

         WHERE id = :id
         AND author_id = :author_id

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
            'Knowledge tidak ditemukan atau bukan milik Anda.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Remove Parent Reference
    |--------------------------------------------------------------------------
    |
    | Jika knowledge ini memiliki revision/child,
    | child tetap dipertahankan tetapi parent_id dilepas.
    |
    */

    $detach_children = $pdo->prepare(
        "UPDATE knowledge
         SET parent_id = NULL
         WHERE parent_id = :parent_id"
    );

    $detach_children->execute([
        'parent_id' => $knowledge_id
    ]);


    /*
    |--------------------------------------------------------------------------
    | Delete Knowledge Tags
    |--------------------------------------------------------------------------
    */

    $delete_tags = $pdo->prepare(
        "DELETE FROM knowledge_tags
         WHERE knowledge_id = :knowledge_id"
    );

    $delete_tags->execute([
        'knowledge_id' => $knowledge_id
    ]);


    /*
    |--------------------------------------------------------------------------
    | Delete Documents
    |--------------------------------------------------------------------------
    */

    $delete_documents = $pdo->prepare(
        "DELETE FROM documents
         WHERE knowledge_id = :knowledge_id"
    );

    $delete_documents->execute([
        'knowledge_id' => $knowledge_id
    ]);


    /*
    |--------------------------------------------------------------------------
    | Delete Version History
    |--------------------------------------------------------------------------
    */

    $delete_versions = $pdo->prepare(
        "DELETE FROM knowledge_versions
         WHERE knowledge_id = :knowledge_id"
    );

    $delete_versions->execute([
        'knowledge_id' => $knowledge_id
    ]);


    /*
    |--------------------------------------------------------------------------
    | Delete Knowledge
    |--------------------------------------------------------------------------
    |
    | Semua status milik author diperbolehkan:
    |
    | Draft
    | Pending
    | Rejected
    | Published
    | Archived
    |
    */

    $delete_stmt = $pdo->prepare(
        "DELETE FROM knowledge

         WHERE id = :id
         AND author_id = :author_id"
    );

    $delete_stmt->execute([
        'id' => $knowledge_id,
        'author_id' => $user_id
    ]);


    if ($delete_stmt->rowCount() === 0) {

        throw new RuntimeException(
            'Knowledge gagal dihapus.'
        );
    }


    $pdo->commit();


    $_SESSION['knowledge_success'] =
        'Knowledge "' .
        $knowledge['title'] .
        '" berhasil dihapus.';


} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $_SESSION['knowledge_error'] =
        'Knowledge gagal dihapus: ' .
        $e->getMessage();
}


header(
    'Location: ' .
    BASE_URL .
    '/knowledge/my-knowledge.php'
);

exit;