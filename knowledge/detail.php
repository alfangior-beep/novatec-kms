<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$knowledge_id = (int) ($_GET['id'] ?? 0);

if ($knowledge_id <= 0) {
    header('Location: ' . BASE_URL . '/knowledge/index.php');
    exit;
}

try {

    /*
    |--------------------------------------------------------------------------
    | Knowledge Detail
    |--------------------------------------------------------------------------
    */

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
         AND k.status = 'Published'

         LIMIT 1"
    );

    $stmt->execute([
        'id' => $knowledge_id
    ]);

    $knowledge = $stmt->fetch();

    if (!$knowledge) {
        header('Location: ' . BASE_URL . '/knowledge/index.php');
        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | Increase Views
    |--------------------------------------------------------------------------
    */

    $view_stmt = $pdo->prepare(
        "UPDATE knowledge
         SET views = views + 1
         WHERE id = :id
         AND status = 'Published'"
    );

    $view_stmt->execute([
        'id' => $knowledge_id
    ]);

    $knowledge['views']++;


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
    | Ratings
    |--------------------------------------------------------------------------
    */

    $rating_stmt = $pdo->prepare(
        "SELECT
            COALESCE(AVG(rating), 0) AS average_rating,
            COUNT(*) AS rating_count
         FROM ratings
         WHERE knowledge_id = :knowledge_id"
    );

    $rating_stmt->execute([
        'knowledge_id' => $knowledge_id
    ]);

    $rating_data = $rating_stmt->fetch();

    $average_rating = (float) ($rating_data['average_rating'] ?? 0);
    $rating_count = (int) ($rating_data['rating_count'] ?? 0);


    /*
    |--------------------------------------------------------------------------
    | Current User Rating
    |--------------------------------------------------------------------------
    */

    $user_rating_stmt = $pdo->prepare(
        "SELECT rating
         FROM ratings
         WHERE knowledge_id = :knowledge_id
         AND user_id = :user_id
         LIMIT 1"
    );

    $user_rating_stmt->execute([
        'knowledge_id' => $knowledge_id,
        'user_id' => $_SESSION['user_id']
    ]);

    $user_rating = $user_rating_stmt->fetchColumn();

    $user_rating = $user_rating !== false
        ? (int) $user_rating
        : 0;


    /*
    |--------------------------------------------------------------------------
    | Comments
    |--------------------------------------------------------------------------
    */

    $comment_stmt = $pdo->prepare(
        "SELECT
            c.id,
            c.comment,
            c.created_at,
            u.name AS user_name,
            u.role AS user_role

         FROM comments c

         INNER JOIN users u
            ON u.id = c.user_id

         WHERE c.knowledge_id = :knowledge_id

         ORDER BY c.created_at DESC"
    );

    $comment_stmt->execute([
        'knowledge_id' => $knowledge_id
    ]);

    $comments = $comment_stmt->fetchAll();


    /*
    |--------------------------------------------------------------------------
    | Attachments
    |--------------------------------------------------------------------------
    */

    $document_stmt = $pdo->prepare(
        "SELECT
            id,
            file_name,
            file_path,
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
            kv.content,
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


    /*
    |--------------------------------------------------------------------------
    | Related Knowledge
    |--------------------------------------------------------------------------
    */

    $related_stmt = $pdo->prepare(
        "SELECT
            k.id,
            k.title,
            k.knowledge_type,
            k.version,
            k.views,
            d.name AS department_name

         FROM knowledge k

         LEFT JOIN departments d
            ON d.id = k.department_id

         WHERE k.status = 'Published'
         AND k.id <> :knowledge_id
         AND (
             k.category_id = :category_id
             OR k.department_id = :department_id
         )

         ORDER BY
             CASE
                 WHEN k.category_id = :category_id_2 THEN 0
                 ELSE 1
             END,
             k.views DESC

         LIMIT 4"
    );

    $related_stmt->execute([
        'knowledge_id' => $knowledge_id,
        'category_id' => $knowledge['category_id'],
        'department_id' => $knowledge['department_id'],
        'category_id_2' => $knowledge['category_id']
    ]);

    $related_knowledge = $related_stmt->fetchAll();

} catch (PDOException $e) {

    header('Location: ' . BASE_URL . '/knowledge/index.php');
    exit;
}

$page_title = $knowledge['title'];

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

                    <a href="<?= BASE_URL ?>/knowledge/index.php">
                        Knowledge Base
                    </a>

                    <span class="mx-1">/</span>

                    <span>
                        Knowledge Detail
                    </span>

                </div>


                <!-- =================================================
                     ARTICLE
                ================================================== -->

                <article class="article">

                    <header class="article-header">

                        <div class="d-flex flex-wrap gap-2 mb-3">

                            <span class="badge-soft badge-blue-soft">
                                <?= htmlspecialchars($knowledge['knowledge_type']) ?>
                            </span>

                            <?php if (!empty($knowledge['category_name'])): ?>

                                <span class="badge-soft">
                                    <?= htmlspecialchars($knowledge['category_name']) ?>
                                </span>

                            <?php endif; ?>

                        </div>

                        <h1 class="article-title">
                            <?= htmlspecialchars($knowledge['title']) ?>
                        </h1>

                        <?php if (!empty($knowledge['description'])): ?>

                            <p class="text-secondary-custom mb-4">
                                <?= htmlspecialchars($knowledge['description']) ?>
                            </p>

                        <?php endif; ?>


                        <!-- Metadata -->

                        <div class="article-meta-grid">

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

                                <i class="bi bi-calendar3"></i>

                                <div>
                                    <small>Updated</small>

                                    <strong>
                                        <?= date(
                                            'd F Y',
                                            strtotime($knowledge['updated_at'])
                                        ) ?>
                                    </strong>
                                </div>

                            </div>


                            <div class="article-meta-item">

                                <i class="bi bi-file-earmark-text"></i>

                                <div>
                                    <small>Version</small>

                                    <strong>
                                        v<?= htmlspecialchars(
                                            $knowledge['version']
                                        ) ?>
                                    </strong>
                                </div>

                            </div>


                            <div class="article-meta-item">

                                <i class="bi bi-eye"></i>

                                <div>
                                    <small>Views</small>

                                    <strong>
                                        <?= number_format(
                                            (int) $knowledge['views']
                                        ) ?>
                                    </strong>
                                </div>

                            </div>


                            <div class="article-meta-item">

                                <i class="bi bi-star"></i>

                                <div>
                                    <small>Rating</small>

                                    <strong>
                                        <?= number_format(
                                            $average_rating,
                                            1
                                        ) ?>

                                        <span class="text-muted-custom">
                                            (<?= $rating_count ?>)
                                        </span>
                                    </strong>

                                </div>

                            </div>

                        </div>

                    </header>


                    <!-- =================================================
                         ARTICLE CONTENT
                    ================================================== -->

                    <div class="article-content">

                        <?php if (!empty($knowledge['problem'])): ?>

                            <h2>
                                Problem
                            </h2>

                            <p>
                                <?= nl2br(
                                    htmlspecialchars($knowledge['problem'])
                                ) ?>
                            </p>

                        <?php endif; ?>


                        <?php if (!empty($knowledge['content'])): ?>

                            <h2>
                                Knowledge
                            </h2>

                            <div>
                                <?= nl2br(
                                    htmlspecialchars($knowledge['content'])
                                ) ?>
                            </div>

                        <?php endif; ?>


                        <?php if (!empty($knowledge['solution'])): ?>

                            <h2>
                                Recommended Solution
                            </h2>

                            <p>
                                <?= nl2br(
                                    htmlspecialchars($knowledge['solution'])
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
                                        #<?= htmlspecialchars($tag['name']) ?>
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

                                        <a
                                            href="<?= BASE_URL ?>/documents/download.php?id=<?= (int) $document['id'] ?>"
                                            class="btn btn-sm btn-outline-primary"
                                        >
                                            <i class="bi bi-download"></i>
                                            Download
                                        </a>

                                    </div>

                                <?php endforeach; ?>

                            </div>

                        </section>

                    <?php endif; ?>


                    <!-- =================================================
                         FEEDBACK
                    ================================================== -->

                    <section class="article-feedback">

                        <div class="feedback-content">

                            <h3>
                                Was this knowledge helpful?
                            </h3>

                            <p>
                                Rate this knowledge to help us improve
                                the Knowledge Hub.
                            </p>

                        </div>

                        <form
                            action="<?= BASE_URL ?>/knowledge/rate.php"
                            method="POST"
                            class="rating-form"
                        >

                            <input
                                type="hidden"
                                name="knowledge_id"
                                value="<?= $knowledge_id ?>"
                            >

                            <div class="rating-stars">

                                <?php for ($i = 1; $i <= 5; $i++): ?>

                                    <button
                                        type="submit"
                                        name="rating"
                                        value="<?= $i ?>"
                                        class="<?= $i <= $user_rating ? 'selected' : '' ?>"
                                        title="<?= $i ?> star"
                                    >
                                        <i class="bi bi-star-fill"></i>
                                    </button>

                                <?php endfor; ?>

                            </div>

                        </form>

                    </section>


                    <!-- =================================================
                         COMMENTS
                    ================================================== -->

                    <section class="article-section">

                        <div class="d-flex justify-content-between align-items-center mb-3">

                            <h3 class="article-section-title mb-0">
                                Discussion
                            </h3>

                            <span class="text-muted-custom fs-12">
                                <?= count($comments) ?> comments
                            </span>

                        </div>


                        <form
                            action="<?= BASE_URL ?>/knowledge/comment.php"
                            method="POST"
                            class="comment-form mb-4"
                        >

                            <input
                                type="hidden"
                                name="knowledge_id"
                                value="<?= $knowledge_id ?>"
                            >

                            <textarea
                                name="comment"
                                class="form-control"
                                rows="3"
                                placeholder="Share your thoughts or experience..."
                                required
                            ></textarea>

                            <div class="text-end mt-2">

                                <button
                                    type="submit"
                                    class="btn btn-primary btn-sm"
                                >
                                    <i class="bi bi-send me-1"></i>
                                    Post Comment
                                </button>

                            </div>

                        </form>


                        <?php if (!empty($comments)): ?>

                            <div class="comments-list">

                                <?php foreach ($comments as $comment): ?>

                                    <div class="comment-item">

                                        <div class="comment-avatar">
                                            <i class="bi bi-person"></i>
                                        </div>

                                        <div class="comment-body">

                                            <div class="comment-header">

                                                <strong>
                                                    <?= htmlspecialchars(
                                                        $comment['user_name']
                                                    ) ?>
                                                </strong>

                                                <span class="badge-soft">
                                                    <?= ucfirst(
                                                        htmlspecialchars(
                                                            $comment['user_role']
                                                        )
                                                    ) ?>
                                                </span>

                                                <small>
                                                    <?= date(
                                                        'd M Y H:i',
                                                        strtotime(
                                                            $comment['created_at']
                                                        )
                                                    ) ?>
                                                </small>

                                            </div>

                                            <p>
                                                <?= nl2br(
                                                    htmlspecialchars(
                                                        $comment['comment']
                                                    )
                                                ) ?>
                                            </p>

                                        </div>

                                    </div>

                                <?php endforeach; ?>

                            </div>

                        <?php else: ?>

                            <div class="empty-state py-4">

                                <div class="empty-state-icon">
                                    <i class="bi bi-chat"></i>
                                </div>

                                <h5>
                                    No comments yet
                                </h5>

                                <p>
                                    Be the first to share your experience.
                                </p>

                            </div>

                        <?php endif; ?>

                    </section>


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
                                                    'd M Y',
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

                </article>


                <!-- =================================================
                     RELATED KNOWLEDGE
                ================================================== -->

                <?php if (!empty($related_knowledge)): ?>

                    <section class="related-section">

                        <div class="d-flex justify-content-between align-items-center mb-3">

                            <div>
                                <h3 class="h5 fw-600 mb-1">
                                    Related Knowledge
                                </h3>

                                <p class="text-secondary-custom fs-12 mb-0">
                                    Other knowledge you may find useful.
                                </p>
                            </div>

                            <a
                                href="<?= BASE_URL ?>/knowledge/index.php"
                                class="btn btn-sm btn-outline-primary"
                            >
                                Browse All
                            </a>

                        </div>

                        <div class="row g-3">

                            <?php foreach ($related_knowledge as $related): ?>

                                <div class="col-md-6 col-xl-3">

                                    <a
                                        href="<?= BASE_URL ?>/knowledge/detail.php?id=<?= (int) $related['id'] ?>"
                                        class="related-card"
                                    >

                                        <span class="badge-soft">
                                            <?= htmlspecialchars(
                                                $related['knowledge_type']
                                            ) ?>
                                        </span>

                                        <h5>
                                            <?= htmlspecialchars(
                                                $related['title']
                                            ) ?>
                                        </h5>

                                        <div class="related-meta">

                                            <span>
                                                <?= htmlspecialchars(
                                                    $related['department_name'] ?? '-'
                                                ) ?>
                                            </span>

                                            <span>
                                                <i class="bi bi-eye"></i>
                                                <?= number_format(
                                                    (int) $related['views']
                                                ) ?>
                                            </span>

                                        </div>

                                    </a>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    </section>

                <?php endif; ?>

            </div>

        </div>

    </main>

</div>

<?php

require_once __DIR__ . '/../includes/footer.php';

?>