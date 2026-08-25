<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$page_title = 'Training & Learning';

try {

    $stmt = $pdo->query(
        "SELECT
            k.id,
            k.title,
            k.description,
            k.content,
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

         WHERE k.status = 'Published'
         AND k.knowledge_type = 'Training'

         ORDER BY k.updated_at DESC"
    );

    $training_list = $stmt->fetchAll();

} catch (PDOException $e) {

    $training_list = [];
}

require_once __DIR__ . '/../includes/header.php';

?>

<div class="app-layout">

    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-wrapper">

        <div class="main-content">

            <!-- =================================================
                 PAGE HEADER
            ================================================== -->

            <div class="page-header">

                <div>

                    <div class="breadcrumb mb-2">

                        <a href="<?= BASE_URL ?>/dashboard/index.php">
                            Dashboard
                        </a>

                        <span class="mx-1">/</span>

                        <span>Training & Learning</span>

                    </div>

                    <h1 class="page-title">
                        Training & Learning
                    </h1>

                    <p class="page-subtitle">
                        Access training materials and learning knowledge
                        from across Novatec.
                    </p>

                </div>

            </div>


            <!-- =================================================
                 TRAINING INTRO
            ================================================== -->

            <div class="training-hero mb-4">

                <div class="training-hero-icon">
                    <i class="bi bi-mortarboard"></i>
                </div>

                <div>

                    <span class="section-eyebrow">
                        LEARNING CENTER
                    </span>

                    <h2>
                        Learn. Apply. Improve.
                    </h2>

                    <p>
                        Build practical knowledge through training materials,
                        procedures, and experience shared across the company.
                    </p>

                </div>

            </div>


            <!-- =================================================
                 TRAINING LIST
            ================================================== -->

            <div class="d-flex justify-content-between align-items-center mb-3">

                <div>

                    <h5 class="fw-600 mb-1">
                        Available Training
                    </h5>

                    <p class="text-secondary-custom fs-12 mb-0">
                        <?= number_format(count($training_list)) ?>
                        training material(s) available.
                    </p>

                </div>

            </div>


            <?php if (!empty($training_list)): ?>

                <div class="row g-3">

                    <?php foreach ($training_list as $training): ?>

                        <div class="col-md-6 col-xl-4">

                            <article class="training-card">

                                <div class="training-card-top">

                                    <div class="training-icon">
                                        <i class="bi bi-mortarboard"></i>
                                    </div>

                                    <span class="badge-soft badge-blue-soft">
                                        Training
                                    </span>

                                </div>


                                <h3>
                                    <?= htmlspecialchars(
                                        $training['title']
                                    ) ?>
                                </h3>


                                <p class="training-description">
                                    <?= htmlspecialchars(
                                        $training['description'] ?? ''
                                    ) ?>
                                </p>


                                <div class="training-meta">

                                    <span>
                                        <i class="bi bi-building"></i>
                                        <?= htmlspecialchars(
                                            $training['department_name'] ?? '-'
                                        ) ?>
                                    </span>

                                    <span>
                                        <i class="bi bi-person"></i>
                                        <?= htmlspecialchars(
                                            $training['author_name'] ?? '-'
                                        ) ?>
                                    </span>

                                </div>


                                <div class="training-progress">

                                    <div class="d-flex justify-content-between mb-1">

                                        <span>
                                            Progress
                                        </span>

                                        <strong>
                                            0%
                                        </strong>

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

                                </div>


                                <div class="training-footer">

                                    <span class="text-muted-custom fs-12">

                                        v<?= htmlspecialchars(
                                            $training['version']
                                        ) ?>

                                        ·

                                        <?= date(
                                            'd M Y',
                                            strtotime(
                                                $training['updated_at']
                                            )
                                        ) ?>

                                    </span>

                                    <a
                                        href="<?= BASE_URL ?>/training/detail.php?id=<?= (int) $training['id'] ?>"
                                        class="btn btn-sm btn-outline-primary"
                                    >
                                        Start Learning
                                        <i class="bi bi-arrow-right ms-1"></i>
                                    </a>

                                </div>

                            </article>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="card">

                    <div class="empty-state">

                        <div class="empty-state-icon">
                            <i class="bi bi-mortarboard"></i>
                        </div>

                        <h5>
                            No training available
                        </h5>

                        <p>
                            Training materials will appear here
                            when they are published.
                        </p>

                    </div>

                </div>

            <?php endif; ?>

        </div>

    </main>

</div>

<?php

require_once __DIR__ . '/../includes/footer.php';

?>