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

    $stmt = $pdo->prepare(
        "SELECT
            k.*,

            d.name AS department_name,
            c.name AS category_name

         FROM knowledge k

         LEFT JOIN departments d
            ON d.id = k.department_id

         LEFT JOIN categories c
            ON c.id = k.category_id

         WHERE k.id = :id
         AND k.author_id = :author_id
         AND k.status IN (
            'Draft',
            'Pending',
            'Rejected',
            'Archived'
         )

         LIMIT 1"
    );

    $stmt->execute([
        'id' => $knowledge_id,
        'author_id' => $user_id
    ]);

    $knowledge = $stmt->fetch();

    if (!$knowledge) {

        $_SESSION['knowledge_error'] =
            'Submission tidak ditemukan atau tidak dapat diakses.';

        header(
            'Location: ' .
            BASE_URL .
            '/knowledge/my-knowledge.php'
        );

        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | Tags
    |--------------------------------------------------------------------------
    */

    $tag_stmt = $pdo->prepare(
        "SELECT
            t.name

         FROM knowledge_tags kt

         INNER JOIN tags t
            ON t.id = kt.tag_id

         WHERE kt.knowledge_id = :knowledge_id

         ORDER BY t.name"
    );

    $tag_stmt->execute([
        'knowledge_id' => $knowledge_id
    ]);

    $tags = $tag_stmt->fetchAll();


    /*
    |--------------------------------------------------------------------------
    | Documents
    |--------------------------------------------------------------------------
    */

    $document_stmt = $pdo->prepare(
        "SELECT
            id,
            file_name,
            file_size,
            mime_type,
            version,
            created_at

         FROM documents

         WHERE knowledge_id = :knowledge_id

         ORDER BY created_at DESC"
    );

    $document_stmt->execute([
        'knowledge_id' => $knowledge_id
    ]);

    $documents = $document_stmt->fetchAll();


    /*
    |--------------------------------------------------------------------------
    | Version History
    |--------------------------------------------------------------------------
    */

    $version_stmt = $pdo->prepare(
        "SELECT
            kv.version,
            kv.created_at,
            u.name AS editor_name

         FROM knowledge_versions kv

         INNER JOIN users u
            ON u.id = kv.edited_by

         WHERE kv.knowledge_id = :knowledge_id

         ORDER BY kv.created_at DESC"
    );

    $version_stmt->execute([
        'knowledge_id' => $knowledge_id
    ]);

    $versions = $version_stmt->fetchAll();

} catch (PDOException $e) {

    $_SESSION['knowledge_error'] =
        'Tidak dapat mengambil submission.';

    header(
        'Location: ' .
        BASE_URL .
        '/knowledge/my-knowledge.php'
    );

    exit;
}

$page_title = 'View Submission';

require_once __DIR__ . '/../includes/header.php';

?>

<div class="app-layout">

    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-wrapper">

        <div class="main-content">

            <div class="article-container">

                <!-- =================================================
                     BREADCRUMB
                ================================================== -->

                <div class="breadcrumb mb-3">

                    <a href="<?= BASE_URL ?>/dashboard/index.php">
                        Dashboard
                    </a>

                    <span class="mx-1">/</span>

                    <a href="<?= BASE_URL ?>/knowledge/my-knowledge.php">
                        My Knowledge
                    </a>

                    <span class="mx-1">/</span>

                    <span>
                        Submission
                    </span>

                </div>


                <article class="article">

                    <!-- =================================================
                         HEADER
                    ================================================== -->

                    <header class="article-header">

                        <div class="d-flex flex-wrap gap-2 mb-3">

                            <?php if ($knowledge['status'] === 'Pending'): ?>

                            <span class="badge-soft badge-warning-soft">
                                <i class="bi bi-hourglass-split me-1"></i>
                                Pending Review
                            </span>

                            <?php elseif ($knowledge['status'] === 'Rejected'): ?>

                            <span class="badge-soft badge-danger-soft">
                                <i class="bi bi-x-circle me-1"></i>
                                Rejected
                            </span>

                            <?php elseif ($knowledge['status'] === 'Draft'): ?>

                            <span class="badge-soft">
                                <i class="bi bi-file-earmark me-1"></i>
                                Draft
                            </span>

                            <?php elseif ($knowledge['status'] === 'Archived'): ?>

                            <span class="badge-soft badge-secondary-soft">
                                <i class="bi bi-archive me-1"></i>
                                Archived
                            </span>

                            <?php endif; ?>

                            <span class="badge-soft">
                                <?= htmlspecialchars(
                                    $knowledge['knowledge_type']
                                ) ?>
                            </span>

                            <?php if (!empty($knowledge['category_name'])): ?>

                            <span class="badge-soft">
                                <?= htmlspecialchars(
                                        $knowledge['category_name']
                                    ) ?>
                            </span>

                            <?php endif; ?>

                        </div>


                        <h1 class="article-title">
                            <?= htmlspecialchars(
                                $knowledge['title']
                            ) ?>
                        </h1>


                        <?php if (!empty($knowledge['description'])): ?>

                        <p class="text-secondary-custom mb-4">
                            <?= htmlspecialchars(
                                    $knowledge['description']
                                ) ?>
                        </p>

                        <?php endif; ?>


                        <!-- =================================================
                             STATUS NOTICE
                        ================================================== -->

                        <?php if ($knowledge['status'] === 'Pending'): ?>

                        <div class="submission-status-box pending">

                            <div class="submission-status-icon">
                                <i class="bi bi-hourglass-split"></i>
                            </div>

                            <div>

                                <strong>
                                    Your knowledge is being reviewed
                                </strong>

                                <p>
                                    This submission is currently waiting
                                    for review by a Manager or Administrator.
                                </p>

                            </div>

                        </div>

                        <?php else: ?>

                        <div class="submission-status-box rejected">

                            <div class="submission-status-icon">
                                <i class="bi bi-exclamation-triangle"></i>
                            </div>

                            <div>

                                <strong>
                                    Revision required
                                </strong>

                                <p>
                                    This knowledge was rejected and can
                                    be edited before being resubmitted.
                                </p>

                            </div>

                        </div>

                        <?php endif; ?>

                        <?php if ($knowledge['status'] === 'Archived'): ?>

                        <div class="submission-status-box">

                            <div class="submission-status-icon">
                                <i class="bi bi-archive"></i>
                            </div>

                            <div>

                                <strong>
                                    Archived Version
                                </strong>

                                <p>
                                    This is an older version of this knowledge.
                                    It is kept as part of the knowledge version history
                                    and is no longer the active published version.
                                </p>

                            </div>

                        </div>

                        <?php endif; ?>

                        <!-- =================================================
                             REJECTION REASON
                        ================================================== -->

                        <?php if (
                            $knowledge['status'] === 'Rejected' &&
                            !empty($knowledge['rejection_reason'])
                        ): ?>

                        <div class="rejection-reason-box">

                            <div class="rejection-reason-header">

                                <i class="bi bi-chat-square-text"></i>

                                <strong>
                                    Reviewer Feedback
                                </strong>

                            </div>

                            <p>
                                <?= nl2br(
                                        htmlspecialchars(
                                            $knowledge['rejection_reason']
                                        )
                                    ) ?>
                            </p>

                        </div>

                        <?php endif; ?>


                        <!-- =================================================
                             META
                        ================================================== -->

                        <div class="article-meta-grid mt-4">

                            <div class="article-meta-item">

                                <i class="bi bi-building"></i>

                                <div>

                                    <small>
                                        Department
                                    </small>

                                    <strong>
                                        <?= htmlspecialchars(
                                            $knowledge['department_name'] ?? '-'
                                        ) ?>
                                    </strong>

                                </div>

                            </div>


                            <div class="article-meta-item">

                                <i class="bi bi-folder"></i>

                                <div>

                                    <small>
                                        Category
                                    </small>

                                    <strong>
                                        <?= htmlspecialchars(
                                            $knowledge['category_name'] ?? '-'
                                        ) ?>
                                    </strong>

                                </div>

                            </div>


                            <div class="article-meta-item">

                                <i class="bi bi-file-earmark-text"></i>

                                <div>

                                    <small>
                                        Version
                                    </small>

                                    <strong>
                                        v<?= htmlspecialchars(
                                            $knowledge['version']
                                        ) ?>
                                    </strong>

                                </div>

                            </div>


                            <div class="article-meta-item">

                                <i class="bi bi-calendar3"></i>

                                <div>

                                    <small>
                                        Submitted
                                    </small>

                                    <strong>
                                        <?= date(
                                            'd M Y H:i',
                                            strtotime(
                                                $knowledge['created_at']
                                            )
                                        ) ?>
                                    </strong>

                                </div>

                            </div>

                        </div>

                    </header>


                    <!-- =================================================
                         CONTENT
                    ================================================== -->

                    <div class="article-content">

                        <?php if (!empty($knowledge['problem'])): ?>

                        <h2>
                            Problem
                        </h2>

                        <p>
                            <?= nl2br(
                                    htmlspecialchars(
                                        $knowledge['problem']
                                    )
                                ) ?>
                        </p>

                        <?php endif; ?>


                        <h2>
                            Knowledge
                        </h2>

                        <div>
                            <?= nl2br(
                                htmlspecialchars(
                                    $knowledge['content']
                                )
                            ) ?>
                        </div>


                        <?php if (!empty($knowledge['solution'])): ?>

                        <h2>
                            Recommended Solution
                        </h2>

                        <p>
                            <?= nl2br(
                                    htmlspecialchars(
                                        $knowledge['solution']
                                    )
                                ) ?>
                        </p>

                        <?php endif; ?>


                        <?php if (!empty($tags)): ?>

                        <h2>
                            Tags
                        </h2>

                        <div class="d-flex flex-wrap gap-2">

                            <?php foreach ($tags as $tag): ?>

                            <span class="badge-soft">
                                #<?= htmlspecialchars(
                                            $tag['name']
                                        ) ?>
                            </span>

                            <?php endforeach; ?>

                        </div>

                        <?php endif; ?>

                    </div>


                    <!-- =================================================
                         ATTACHMENTS
                    ================================================== -->

                    <?php if (!empty($documents)): ?>

                    <section class="article-section">

                        <h3 class="article-section-title">
                            <i class="bi bi-paperclip me-1"></i>
                            Attachments
                        </h3>

                        <div class="document-list">

                            <?php foreach ($documents as $document): ?>

                            <div class="document-item">

                                <div class="document-icon">
                                    <i class="bi bi-file-earmark"></i>
                                </div>

                                <div class="document-info">

                                    <strong>
                                        <?= htmlspecialchars(
                                                    $document['file_name']
                                                ) ?>
                                    </strong>

                                    <small>

                                        <?= number_format(
                                                    $document['file_size'] / 1024,
                                                    1
                                                ) ?>

                                        KB

                                        ·

                                        v<?= htmlspecialchars(
                                                    $document['version']
                                                ) ?>

                                    </small>

                                </div>

                                <a href="<?= BASE_URL ?>/documents/download.php?id=<?= (int) $document['id'] ?>"
                                    class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-download"></i>
                                    Download
                                </a>

                            </div>

                            <?php endforeach; ?>

                        </div>

                    </section>

                    <?php endif; ?>


                    <!-- =================================================
                         VERSION HISTORY
                    ================================================== -->

                    <?php if (!empty($versions)): ?>

                    <section class="article-section">

                        <h3 class="article-section-title">
                            <i class="bi bi-clock-history me-1"></i>
                            Version History
                        </h3>

                        <div class="version-list">

                            <?php foreach ($versions as $version): ?>

                            <div class="version-item">

                                <div class="version-number">
                                    v<?= htmlspecialchars(
                                                $version['version']
                                            ) ?>
                                </div>

                                <div class="version-info">

                                    <strong>
                                        <?= htmlspecialchars(
                                                    $version['editor_name']
                                                ) ?>
                                    </strong>

                                    <small>
                                        <?= date(
                                                    'd M Y H:i',
                                                    strtotime(
                                                        $version['created_at']
                                                    )
                                                ) ?>
                                    </small>

                                </div>

                            </div>

                            <?php endforeach; ?>

                        </div>

                    </section>

                    <?php endif; ?>


                    <!-- =================================================
                         ACTIONS
                    ================================================== -->

                    <section class="submission-actions">

                        <?php if ($knowledge['status'] === 'Rejected'): ?>

                        <a href="<?= BASE_URL ?>/knowledge/edit.php?id=<?= $knowledge_id ?>" class="btn btn-primary">
                            <i class="bi bi-pencil me-1"></i>
                            Edit & Resubmit
                        </a>

                        <?php endif; ?>


                        <a href="<?= BASE_URL ?>/knowledge/my-knowledge.php" class="btn btn-outline-primary">
                            <i class="bi bi-arrow-left me-1"></i>
                            Back to My Knowledge
                        </a>

                    </section>

                </article>

            </div>

        </div>

    </main>

</div>

<?php

require_once __DIR__ . '/../includes/footer.php';

?>