<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/admin/approvals.php');
    exit;
}

if (
    !in_array(
        $_SESSION['user_role'],
        ['manager', 'administrator'],
        true
    )
) {
    http_response_code(403);
    exit('Access denied.');
}

$knowledge_id = (int) ($_POST['knowledge_id'] ?? 0);
$action = trim($_POST['action'] ?? '');
$rejection_reason = trim(
    $_POST['rejection_reason'] ?? ''
);

$user_id = (int) $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];
$department_id = (int) $_SESSION['department_id'];

if (
    $knowledge_id <= 0 ||
    !in_array($action, ['approve', 'reject'], true)
) {
    $_SESSION['approval_error'] =
        'Permintaan approval tidak valid.';

    header(
        'Location: ' .
        BASE_URL .
        '/admin/approvals.php'
    );

    exit;
}

if (
    $action === 'reject' &&
    $rejection_reason === ''
) {
    $_SESSION['approval_error'] =
        'Alasan rejection wajib diisi.';

    header(
        'Location: ' .
        BASE_URL .
        '/admin/approval_detail.php?id=' .
        $knowledge_id
    );

    exit;
}

try {

    $pdo->beginTransaction();


    /*
    |--------------------------------------------------------------------------
    | Get Submission
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare(
        "SELECT
            id,
            title,
            author_id,
            department_id,
            status,
            version,
            parent_id

         FROM knowledge

         WHERE id = :id

         LIMIT 1

         FOR UPDATE"
    );

    $stmt->execute([
        'id' => $knowledge_id
    ]);

    $knowledge = $stmt->fetch();

    if (!$knowledge) {

        throw new RuntimeException(
            'Knowledge tidak ditemukan.'
        );
    }


    if ($knowledge['status'] !== 'Pending') {

        throw new RuntimeException(
            'Knowledge sudah diproses sebelumnya.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Authorization
    |--------------------------------------------------------------------------
    */

    if (
        $user_role !== 'administrator' &&
        (int) $knowledge['department_id'] !== $department_id
    ) {

        throw new RuntimeException(
            'Anda tidak memiliki akses untuk memproses knowledge ini.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | APPROVE
    |--------------------------------------------------------------------------
    */

    if ($action === 'approve') {

        /*
        |--------------------------------------------------------------------------
        | Revision
        |--------------------------------------------------------------------------
        */

        if (!empty($knowledge['parent_id'])) {

            $parent_id = (int) $knowledge['parent_id'];


            /*
            | Lock old published article
            */

            $parent_stmt = $pdo->prepare(
                "SELECT
                    id,
                    status,
                    title

                 FROM knowledge

                 WHERE id = :id

                 LIMIT 1

                 FOR UPDATE"
            );

            $parent_stmt->execute([
                'id' => $parent_id
            ]);

            $parent = $parent_stmt->fetch();


            if ($parent) {

                /*
                | Archive old version
                */

                if ($parent['status'] === 'Published') {

                    $archive_stmt = $pdo->prepare(
                        "UPDATE knowledge

                         SET
                            status = 'Archived',
                            updated_at = CURRENT_TIMESTAMP

                         WHERE id = :id"
                    );

                    $archive_stmt->execute([
                        'id' => $parent_id
                    ]);
                }
            }
        }


        /*
        |--------------------------------------------------------------------------
        | Publish New Version
        |--------------------------------------------------------------------------
        */

        $publish_stmt = $pdo->prepare(
            "UPDATE knowledge

             SET
                status = 'Published',
                rejection_reason = NULL,
                updated_at = CURRENT_TIMESTAMP

             WHERE id = :id
             AND status = 'Pending'"
        );

        $publish_stmt->execute([
            'id' => $knowledge_id
        ]);


        /*
        |--------------------------------------------------------------------------
        | Notify Author
        |--------------------------------------------------------------------------
        */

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
            'user_id' => $knowledge['author_id'],
            'message' =>
                'Knowledge "' .
                $knowledge['title'] .
                '" has been approved and published.'
        ]);


        $_SESSION['approval_success'] =
            'Knowledge berhasil disetujui dan dipublikasikan.';
    }


    /*
    |--------------------------------------------------------------------------
    | REJECT
    |--------------------------------------------------------------------------
    */

    elseif ($action === 'reject') {

        if (mb_strlen($rejection_reason) > 2000) {

            $rejection_reason =
                mb_substr(
                    $rejection_reason,
                    0,
                    2000
                );
        }


        $reject_stmt = $pdo->prepare(
            "UPDATE knowledge

             SET
                status = 'Rejected',
                rejection_reason = :rejection_reason,
                updated_at = CURRENT_TIMESTAMP

             WHERE id = :id
             AND status = 'Pending'"
        );

        $reject_stmt->execute([
            'id' => $knowledge_id,
            'rejection_reason' => $rejection_reason
        ]);


        /*
        |--------------------------------------------------------------------------
        | Notify Author
        |--------------------------------------------------------------------------
        */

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
            'user_id' => $knowledge['author_id'],
            'message' =>
                'Knowledge "' .
                $knowledge['title'] .
                '" was rejected. Reason: ' .
                $rejection_reason
        ]);


        $_SESSION['approval_success'] =
            'Knowledge berhasil ditolak.';
    }


    $pdo->commit();

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $_SESSION['approval_error'] =
        $e->getMessage();
}

header(
    'Location: ' .
    BASE_URL .
    '/admin/approvals.php'
);

exit;