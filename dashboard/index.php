<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$page_title = 'Dashboard';

$user_name = $_SESSION['user_name'];
$user_role = $_SESSION['user_role'];
$department_id = $_SESSION['department_id'];

try {

    /*
    |--------------------------------------------------------------------------
    | Total Knowledge
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->query(
        "SELECT COUNT(*) 
         FROM knowledge
         WHERE status = 'Published'"
    );

    $total_knowledge = (int) $stmt->fetchColumn();


    /*
    |--------------------------------------------------------------------------
    | Total Documents
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->query(
        "SELECT COUNT(*) FROM documents"
    );

    $total_documents = (int) $stmt->fetchColumn();


    /*
    |--------------------------------------------------------------------------
    | Total Training
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->query(
        "SELECT COUNT(*)
         FROM knowledge
         WHERE knowledge_type = 'Training'
         AND status = 'Published'"
    );

    $total_training = (int) $stmt->fetchColumn();


    /*
    |--------------------------------------------------------------------------
    | Pending Approval
    |--------------------------------------------------------------------------
    */

    if ($user_role === 'administrator') {

        $stmt = $pdo->query(
            "SELECT COUNT(*)
             FROM knowledge
             WHERE status = 'Pending'"
        );

    } elseif ($user_role === 'manager') {

        $stmt = $pdo->prepare(
            "SELECT COUNT(*)
             FROM knowledge
             WHERE status = 'Pending'
             AND department_id = :department_id"
        );

        $stmt->execute([
            'department_id' => $department_id
        ]);

    } else {

        $stmt = $pdo->prepare(
            "SELECT COUNT(*)
             FROM knowledge
             WHERE status = 'Pending'
             AND author_id = :author_id"
        );

        $stmt->execute([
            'author_id' => $_SESSION['user_id']
        ]);
    }

    $pending_approval = (int) $stmt->fetchColumn();


    /*
    |--------------------------------------------------------------------------
    | Recent Knowledge
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->query(
        "SELECT
            k.id,
            k.title,
            k.description,
            k.knowledge_type,
            k.version,
            k.views,
            k.updated_at,
            u.name AS author_name,
            d.name AS department_name,
            c.name AS category_name
         FROM knowledge k
         INNER JOIN users u
            ON u.id = k.author_id
         LEFT JOIN departments d
            ON d.id = k.department_id
         LEFT JOIN categories c
            ON c.id = k.category_id
         WHERE k.status = 'Published'
         ORDER BY k.updated_at DESC
         LIMIT 6"
    );

    $recent_knowledge = $stmt->fetchAll();


    /*
    |--------------------------------------------------------------------------
    | Popular Knowledge
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->query(
        "SELECT
            k.id,
            k.title,
            k.views,
            k.version,
            d.name AS department_name,
            c.name AS category_name,
            COALESCE(AVG(r.rating), 0) AS average_rating,
            COUNT(r.id) AS rating_count
         FROM knowledge k
         LEFT JOIN departments d
            ON d.id = k.department_id
         LEFT JOIN categories c
            ON c.id = k.category_id
         LEFT JOIN ratings r
            ON r.knowledge_id = k.id
         WHERE k.status = 'Published'
         GROUP BY
            k.id,
            k.title,
            k.views,
            k.version,
            d.name,
            c.name
         ORDER BY k.views DESC
         LIMIT 5"
    );

    $popular_knowledge = $stmt->fetchAll();

} catch (PDOException $e) {

    $total_knowledge = 0;
    $total_documents = 0;
    $total_training = 0;
    $pending_approval = 0;

    $recent_knowledge = [];
    $popular_knowledge = [];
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
                    <h1 class="page-title">
                        Good morning, <?= htmlspecialchars($user_name) ?> 👋
                    </h1>

                    <p class="page-subtitle">
                        Welcome to <?= htmlspecialchars(APP_NAME) ?>.
                        Discover and share knowledge across Novatec.
                    </p>
                </div>

                <div>
                    <a href="<?= BASE_URL ?>/knowledge/create.php" class="btn btn-primary">
                        <i class="bi bi-plus-lg me-1"></i>
                        Add Knowledge
                    </a>
                </div>

            </div>


            <!-- =================================================
                 STATISTICS
            ================================================== -->

            <div class="row g-3 mb-4">

                <div class="col-6 col-xl-3">

                    <div class="stat-card card">

                        <div class="stat-card-header">

                            <div>
                                <div class="stat-label">
                                    Total Knowledge
                                </div>

                                <h2 class="stat-value">
                                    <?= number_format($total_knowledge) ?>
                                </h2>
                            </div>

                            <div class="stat-icon">
                                <i class="bi bi-journal-text"></i>
                            </div>

                        </div>

                        <div class="stat-change text-success">
                            <i class="bi bi-arrow-up"></i>
                            Published knowledge
                        </div>

                    </div>

                </div>


                <div class="col-6 col-xl-3">

                    <div class="stat-card card">

                        <div class="stat-card-header">

                            <div>
                                <div class="stat-label">
                                    Documents
                                </div>

                                <h2 class="stat-value">
                                    <?= number_format($total_documents) ?>
                                </h2>
                            </div>

                            <div class="stat-icon">
                                <i class="bi bi-folder2-open"></i>
                            </div>

                        </div>

                        <div class="stat-change text-secondary-custom">
                            Knowledge documents
                        </div>

                    </div>

                </div>


                <div class="col-6 col-xl-3">

                    <div class="stat-card card">

                        <div class="stat-card-header">

                            <div>
                                <div class="stat-label">
                                    Training
                                </div>

                                <h2 class="stat-value">
                                    <?= number_format($total_training) ?>
                                </h2>
                            </div>

                            <div class="stat-icon">
                                <i class="bi bi-mortarboard"></i>
                            </div>

                        </div>

                        <div class="stat-change text-secondary-custom">
                            Published training
                        </div>

                    </div>

                </div>


                <div class="col-6 col-xl-3">

                    <div class="stat-card card">

                        <div class="stat-card-header">

                            <div>
                                <div class="stat-label">
                                    Pending Approval
                                </div>

                                <h2 class="stat-value">
                                    <?= number_format($pending_approval) ?>
                                </h2>
                            </div>

                            <div class="stat-icon">
                                <i class="bi bi-hourglass-split"></i>
                            </div>

                        </div>

                        <div class="stat-change text-secondary-custom">
                            <?php if ($user_role === 'employee'): ?>
                            Your submissions
                            <?php else: ?>
                            Requires review
                            <?php endif; ?>
                        </div>

                    </div>

                </div>

            </div>


            <div class="row g-4">


                <!-- =================================================
                     RECENT KNOWLEDGE
                ================================================== -->

                <div class="col-xl-8">

                    <div class="card h-100">

                        <div class="card-header bg-white border-0 pt-4 px-4">

                            <div class="d-flex justify-content-between align-items-center">

                                <div>
                                    <h5 class="mb-1 fw-600">
                                        Recent Knowledge
                                    </h5>

                                    <p class="mb-0 text-secondary-custom fs-12">
                                        Recently updated knowledge articles
                                    </p>
                                </div>

                                <a href="<?= BASE_URL ?>/knowledge/index.php" class="btn btn-sm btn-outline-primary">
                                    View All
                                </a>

                            </div>

                        </div>

                        <div class="card-body px-4 pb-4">

                            <?php if (!empty($recent_knowledge)): ?>

                            <div class="row g-3">

                                <?php foreach ($recent_knowledge as $knowledge): ?>

                                <div class="col-md-6">

                                    <a href="<?= BASE_URL ?>/knowledge/detail.php?id=<?= (int) $knowledge['id'] ?>"
                                        class="knowledge-dashboard-card">

                                        <div class="d-flex justify-content-between gap-2">

                                            <span class="badge-soft">
                                                <?= htmlspecialchars($knowledge['knowledge_type']) ?>
                                            </span>

                                            <span class="text-muted-custom fs-12">
                                                v<?= htmlspecialchars($knowledge['version']) ?>
                                            </span>

                                        </div>

                                        <h6 class="knowledge-dashboard-title">
                                            <?= htmlspecialchars($knowledge['title']) ?>
                                        </h6>

                                        <p class="knowledge-dashboard-description">
                                            <?= htmlspecialchars($knowledge['description'] ?? '') ?>
                                        </p>

                                        <div class="knowledge-dashboard-meta">

                                            <span>
                                                <i class="bi bi-person"></i>
                                                <?= htmlspecialchars($knowledge['author_name']) ?>
                                            </span>

                                            <span>
                                                <i class="bi bi-building"></i>
                                                <?= htmlspecialchars($knowledge['department_name'] ?? '-') ?>
                                            </span>

                                        </div>

                                        <div class="knowledge-dashboard-meta mt-2">

                                            <span>
                                                <i class="bi bi-eye"></i>
                                                <?= number_format((int) $knowledge['views']) ?>
                                            </span>

                                            <span>
                                                <i class="bi bi-calendar3"></i>
                                                <?= date('d M Y', strtotime($knowledge['updated_at'])) ?>
                                            </span>

                                        </div>

                                    </a>

                                </div>

                                <?php endforeach; ?>

                            </div>

                            <?php else: ?>

                            <div class="empty-state">

                                <div class="empty-state-icon">
                                    <i class="bi bi-journal-x"></i>
                                </div>

                                <h5>No knowledge found</h5>

                                <p>
                                    There is currently no published knowledge.
                                </p>

                            </div>

                            <?php endif; ?>

                        </div>

                    </div>

                </div>


                <!-- =================================================
                     POPULAR KNOWLEDGE
                ================================================== -->

                <div class="col-xl-4">

                    <div class="card h-100">

                        <div class="card-header bg-white border-0 pt-4 px-4">

                            <h5 class="mb-1 fw-600">
                                Popular Knowledge
                            </h5>

                            <p class="mb-0 text-secondary-custom fs-12">
                                Most viewed articles
                            </p>

                        </div>

                        <div class="card-body px-4">

                            <?php if (!empty($popular_knowledge)): ?>

                            <div class="popular-list">

                                <?php foreach ($popular_knowledge as $index => $knowledge): ?>

                                <a href="<?= BASE_URL ?>/knowledge/detail.php?id=<?= (int) $knowledge['id'] ?>"
                                    class="popular-item">

                                    <div class="popular-number">
                                        <?= $index + 1 ?>
                                    </div>

                                    <div class="popular-content">

                                        <h6>
                                            <?= htmlspecialchars($knowledge['title']) ?>
                                        </h6>

                                        <div class="popular-meta">

                                            <span>
                                                <?= htmlspecialchars($knowledge['department_name'] ?? '-') ?>
                                            </span>

                                            <span>
                                                <i class="bi bi-eye"></i>
                                                <?= number_format((int) $knowledge['views']) ?>
                                            </span>

                                        </div>

                                    </div>

                                </a>

                                <?php endforeach; ?>

                            </div>

                            <?php else: ?>

                            <div class="empty-state py-5">

                                <div class="empty-state-icon">
                                    <i class="bi bi-bar-chart"></i>
                                </div>

                                <h5>No data</h5>

                                <p>
                                    Popular knowledge will appear here.
                                </p>

                            </div>

                            <?php endif; ?>

                        </div>

                    </div>

                </div>

            </div>


            <!-- =================================================
                 QUICK ACCESS
            ================================================== -->

            <section class="mt-4">

                <div class="d-flex justify-content-between align-items-center mb-3">

                    <div>
                        <h5 class="mb-1 fw-600">
                            Quick Access
                        </h5>

                        <p class="mb-0 text-secondary-custom fs-12">
                            Browse knowledge by department
                        </p>
                    </div>

                    <a href="<?= BASE_URL ?>/knowledge/index.php" class="btn btn-sm btn-outline-primary">
                        All Knowledge
                    </a>

                </div>

                <div class="row g-3">

                    <?php

                    $departments = [
                        1 => ['Production', 'bi-cpu'],
                        2 => ['Engineering', 'bi-gear'],
                        3 => ['Maintenance', 'bi-tools'],
                        4 => ['Quality Control', 'bi-check2-circle'],
                        5 => ['Human Resources', 'bi-people'],
                        6 => ['Information Technology', 'bi-pc-display']
                    ];

                    ?>

                    <?php foreach ($departments as $id => $department): ?>

                    <div class="col-6 col-md-4 col-xl-2">

                        <a href="<?= BASE_URL ?>/knowledge/index.php?department=<?= $id ?>" class="quick-access-card">

                            <span class="quick-access-icon">
                                <i class="bi <?= $department[1] ?>"></i>
                            </span>

                            <strong>
                                <?= htmlspecialchars($department[0]) ?>
                            </strong>

                            <span>
                                Explore
                            </span>

                        </a>

                    </div>

                    <?php endforeach; ?>

                </div>

            </section>

        </div>

    </main>

</div>

<?php

require_once __DIR__ . '/../includes/footer.php';

?>