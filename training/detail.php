<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$training_id = (int) ($_GET['id'] ?? 0);

if ($training_id <= 0) {
    header('Location: ' . BASE_URL . '/training/index.php');
    exit;
}

try {

    $stmt = $pdo->prepare(
        "SELECT
            k.id,
            k.title,
            k.content,
            k.description,
            k.solution,
            k.version,
            k.views,
            k.updated_at,

            u.name AS author_name,

            d.name AS department_name

         FROM knowledge k

         LEFT JOIN users u
            ON u.id = k.author_id

         LEFT JOIN departments d
            ON d.id = k.department_id

         WHERE k.id = :id
         AND k.status = 'Published'
         AND k.knowledge_type = 'Training'

         LIMIT 1"
    );

    $stmt->execute([
        'id' => $training_id
    ]);

    $training = $stmt->fetch();

    if (!$training) {
        header('Location: ' . BASE_URL . '/training/index.php');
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
         WHERE id = :id"
    );

    $view_stmt->execute([
        'id' => $training_id
    ]);

    $training['views']++;


    /*
    |--------------------------------------------------------------------------
    | Related Training
    |--------------------------------------------------------------------------
    */

    $related_stmt = $pdo->prepare(
        "SELECT
            id,
            title,
            version,
            views

         FROM knowledge

         WHERE status = 'Published'
         AND knowledge_type = 'Training'
         AND id <> :id
         AND department_id = (
             SELECT department_id
             FROM knowledge
             WHERE id = :id_2
         )

         ORDER BY views DESC

         LIMIT 3"
    );

    $related_stmt->execute([
        'id' => $training_id,
        'id_2' => $training_id
    ]);

    $related_training = $related_stmt->fetchAll();

} catch (PDOException $e) {

    header('Location: ' . BASE_URL . '/training/index.php');
    exit;
}

$page_title = $training['title'];

require_once __DIR__ . '/../includes/header.php';

?>

<div class="app-layout">

    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-wrapper">

        <div class="main-content">

            <div class="article-container">

                <div class="breadcrumb mb-3">

                    <a href="<?= BASE_URL ?>/dashboard/index.php">
                        Dashboard
                    </a>

                    <span class="mx-1">/</span>

                    <a href="<?= BASE_URL ?>/training/index.php">
                        Training & Learning
                    </a>

                    <span class="mx-1">/</span>

                    <span>Training Detail</span>

                </div>


                <article class="article">

                    <!-- =================================================
                         TRAINING HEADER
                    ================================================== -->

                    <header class="article-header">

                        <div class="d-flex flex-wrap gap-2 mb-3">

                            <span class="badge-soft badge-blue-soft">
                                Training
                            </span>

                            <span class="badge-soft">
                                v<?= htmlspecialchars(
                                    $training['version']
                                ) ?>
                            </span>

                        </div>

                        <h1 class="article-title">
                            <?= htmlspecialchars(
                                $training['title']
                            ) ?>
                        </h1>

                        <?php if (!empty($training['description'])): ?>

                            <p class="text-secondary-custom mb-4">
                                <?= htmlspecialchars(
                                    $training['description']
                                ) ?>
                            </p>

                        <?php endif; ?>


                        <div class="article-meta-grid">

                            <div class="article-meta-item">

                                <i class="bi bi-building"></i>

                                <div>

                                    <small>
                                        Department
                                    </small>

                                    <strong>
                                        <?= htmlspecialchars(
                                            $training['department_name'] ?? '-'
                                        ) ?>
                                    </strong>

                                </div>

                            </div>


                            <div class="article-meta-item">

                                <i class="bi bi-person"></i>

                                <div>

                                    <small>
                                        Instructor / Author
                                    </small>

                                    <strong>
                                        <?= htmlspecialchars(
                                            $training['author_name'] ?? '-'
                                        ) ?>
                                    </strong>

                                </div>

                            </div>


                            <div class="article-meta-item">

                                <i class="bi bi-calendar3"></i>

                                <div>

                                    <small>
                                        Updated
                                    </small>

                                    <strong>
                                        <?= date(
                                            'd F Y',
                                            strtotime(
                                                $training['updated_at']
                                            )
                                        ) ?>
                                    </strong>

                                </div>

                            </div>


                            <div class="article-meta-item">

                                <i class="bi bi-eye"></i>

                                <div>

                                    <small>
                                        Views
                                    </small>

                                    <strong>
                                        <?= number_format(
                                            (int) $training['views']
                                        ) ?>
                                    </strong>

                                </div>

                            </div>

                        </div>

                    </header>


                    <!-- =================================================
                         PROGRESS
                    ================================================== -->

                    <section class="training-detail-progress">

                        <div class="training-detail-progress-header">

                            <div>

                                <strong>
                                    Learning Progress
                                </strong>

                                <small>
                                    Complete this material at your own pace.
                                </small>

                            </div>

                            <span>
                                0%
                            </span>

                        </div>

                        <div class="progress">

                            <div
                                class="progress-bar"
                                role="progressbar"
                                style="width: 0%"
                                aria-valuenow="0"
                                aria-valuemin="0"
                                aria-valuemax="100"
                            ></div>

                        </div>

                        <small class="text-muted-custom">
                            Progress tracking will be expanded in a future version.
                        </small>

                    </section>


                    <!-- =================================================
                         TRAINING CONTENT
                    ================================================== -->

                    <div class="article-content">

                        <h2>
                            Training Material
                        </h2>

                        <div>
                            <?= nl2br(
                                htmlspecialchars(
                                    $training['content']
                                )
                            ) ?>
                        </div>


                        <?php if (!empty($training['solution'])): ?>

                            <h2>
                                Key Takeaways
                            </h2>

                            <div>
                                <?= nl2br(
                                    htmlspecialchars(
                                        $training['solution']
                                    )
                                ) ?>
                            </div>

                        <?php endif; ?>

                    </div>


                    <!-- =================================================
                         COMPLETION
                    ================================================== -->

                    <section class="training-completion">

                        <div class="training-completion-icon">
                            <i class="bi bi-check-circle"></i>
                        </div>

                        <div>

                            <h3>
                                Finished this training?
                            </h3>

                            <p>
                                Review the material and apply it
                                in your daily work.
                            </p>

                        </div>

                    </section>

                </article>


                <!-- =================================================
                     RELATED TRAINING
                ================================================== -->

                <?php if (!empty($related_training)): ?>

                    <section class="related-section">

                        <div class="mb-3">

                            <h3 class="h5 fw-600 mb-1">
                                Related Training
                            </h3>

                            <p class="text-secondary-custom fs-12 mb-0">
                                Other learning material from the same department.
                            </p>

                        </div>

                        <div class="row g-3">

                            <?php foreach ($related_training as $related): ?>

                                <div class="col-md-4">

                                    <a
                                        href="<?= BASE_URL ?>/training/detail.php?id=<?= (int) $related['id'] ?>"
                                        class="related-card"
                                    >

                                        <span class="badge-soft badge-blue-soft">
                                            Training
                                        </span>

                                        <h5>
                                            <?= htmlspecialchars(
                                                $related['title']
                                            ) ?>
                                        </h5>

                                        <div class="related-meta">

                                            <span>
                                                v<?= htmlspecialchars(
                                                    $related['version']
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