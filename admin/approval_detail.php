<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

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

$knowledge_id = (int) ($_GET['id'] ?? 0);

if ($knowledge_id <= 0) {
    header('Location: ' . BASE_URL . '/admin/approvals.php');
    exit;
}

$user_role = $_SESSION['user_role'];
$department_id = (int) $_SESSION['department_id'];

try {

    $stmt = $pdo->prepare(
        "SELECT
            k.*,

            u.name AS author_name,
            u.email AS author_email,

            d.name AS department_name,

            c.name AS category_name

         FROM knowledge k

         INNER JOIN users u
            ON u.id = k.author_id

         LEFT JOIN departments d
            ON d.id = k.department_id

         LEFT JOIN categories c
            ON c.id = k.category_id

         WHERE k.id = :id
         AND k.status = 'Pending'
         AND (
             :role = 'administrator'
             OR k.department_id = :department_id
         )

         LIMIT 1"
    );

    $stmt->execute([
        'id' => $knowledge_id,
        'role' => $user_role,
        'department_id' => $department_id
    ]);

    $knowledge = $stmt->fetch();

    if (!$knowledge) {
        header('Location: ' . BASE_URL . '/admin/approvals.php');
        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | Tags
    |--------------------------------------------------------------------------
    */

    $tag_stmt = $pdo->prepare(
        "SELECT t.name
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
    | Attachments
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

} catch (PDOException $e) {

    header('Location: ' . BASE_URL . '/admin/approvals.php');
    exit;
}

$page_title = 'Review Knowledge';

require_once __DIR__ . '/../includes/header.php';

?>

<div class="app-layout">

    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-wrapper">

        <div class="main-content">

            <div class="article-container">

                <div class="breadcrumb mb-3">

                    <a href="<?= BASE_URL ?>/admin/approvals.php">
                        Approval
                    </a>

                    <span class="mx-1">/</span>

                    <span>
                        Review Knowledge
                    </span>

                </div>


                <article class="article">

                    <div class="d-flex justify-content-between align-items-start gap-3 mb-3">

                        <div>

                            <div class="d-flex flex-wrap gap-2 mb-3">

                                <span class="badge-soft badge-warning-soft">
                                    Pending Review
                                </span>

                                <span class="badge-soft">
                                    <?= htmlspecialchars(
                                        $knowledge['knowledge_type']
                                    ) ?>
                                </span>

                            </div>

                            <h1 class="article-title mb-2">
                                <?= htmlspecialchars(
                                    $knowledge['title']
                                ) ?>
                            </h1>

                            <p class="text-secondary-custom">
                                <?= htmlspecialchars(
                                    $knowledge['description']
                                ) ?>
                            </p>

                        </div>

                    </div>


                    <div class="article-meta-grid mb-4">

                        <div class="article-meta-item">

                            <i class="bi bi-person"></i>

                            <div>
                                <small>Author</small>
                                <strong>
                                    <?= htmlspecialchars(
                                        $knowledge['author_name']
                                    ) ?>
                                </strong>
                            </div>

                        </div>

                        <div class="article-meta-item">

                            <i class="bi bi-building"></i>

                            <div>
                                <small>Department</small>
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
                                <small>Category</small>
                                <strong>
                                    <?= htmlspecialchars(
                                        $knowledge['category_name'] ?? '-'
                                    ) ?>
                                </strong>
                            </div>

                        </div>

                        <div class="article-meta-item">

                            <i class="bi bi-calendar3"></i>

                            <div>
                                <small>Submitted</small>
                                <strong>
                                    <?= date(
                                        'd F Y H:i',
                                        strtotime(
                                            $knowledge['created_at']
                                        )
                                    ) ?>
                                </strong>
                            </div>

                        </div>

                    </div>


                    <div class="article-content">

                        <?php if (!empty($knowledge['problem'])): ?>

                        <h2>Problem</h2>

                        <p>
                            <?= nl2br(
                                    htmlspecialchars(
                                        $knowledge['problem']
                                    )
                                ) ?>
                        </p>

                        <?php endif; ?>


                        <h2>Knowledge</h2>

                        <div>
                            <?= nl2br(
                                htmlspecialchars(
                                    $knowledge['content']
                                )
                            ) ?>
                        </div>


                        <?php if (!empty($knowledge['solution'])): ?>

                        <h2>Recommended Solution</h2>

                        <p>
                            <?= nl2br(
                                    htmlspecialchars(
                                        $knowledge['solution']
                                    )
                                ) ?>
                        </p>

                        <?php endif; ?>


                        <?php if (!empty($tags)): ?>

                        <h2>Tags</h2>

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


                        <?php if (!empty($documents)): ?>

                        <h2>Attachments</h2>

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

                        <?php endif; ?>

                    </div>


                    <!-- =================================================
                         APPROVAL ACTION
                    ================================================== -->

                    <section class="approval-decision">

                        <div>

                            <h3>
                                Review Decision
                            </h3>

                            <p>
                                Approve this knowledge to publish it
                                to the Knowledge Base, or reject it
                                and provide a revision reason.
                            </p>

                        </div>


                        <div class="approval-actions">

                            <form action="<?= BASE_URL ?>/admin/approval_process.php" method="POST">

                                <input type="hidden" name="knowledge_id" value="<?= $knowledge_id ?>">

                                <input type="hidden" name="action" value="approve">

                                <button type="submit" class="btn btn-success"
                                    onclick="return confirm('Approve and publish this knowledge?');">
                                    <i class="bi bi-check-lg me-1"></i>
                                    Approve & Publish
                                </button>

                            </form>


                            <button type="button" class="btn btn-outline-danger" data-bs-toggle="collapse"
                                data-bs-target="#rejectForm">
                                <i class="bi bi-x-lg me-1"></i>
                                Reject
                            </button>

                        </div>


                        <div class="collapse mt-3" id="rejectForm">

                            <form action="<?= BASE_URL ?>/admin/approval_process.php" method="POST" class="reject-form">

                                <input type="hidden" name="knowledge_id" value="<?= $knowledge_id ?>">

                                <input type="hidden" name="action" value="reject">

                                <label for="rejection_reason" class="form-label">
                                    Rejection Reason
                                </label>

                                <textarea id="rejection_reason" name="rejection_reason" class="form-control mb-2"
                                    rows="4" maxlength="2000" placeholder="Explain what needs to be corrected..."
                                    required></textarea>

                                <button type="submit" class="btn btn-danger">
                                    <i class="bi bi-x-circle me-1"></i>
                                    Reject Knowledge
                                </button>

                            </form>

                        </div>

                    </section>

                </article>

            </div>

        </div>

    </main>

</div>

<?php

require_once __DIR__ . '/../includes/footer.php';

?>