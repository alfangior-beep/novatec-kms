<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SESSION['user_role'] !== 'administrator') {
    http_response_code(403);
    exit('Access denied.');
}

$page_title = 'Reports';

try {

    /*
    |--------------------------------------------------------------------------
    | Main Statistics
    |--------------------------------------------------------------------------
    */

    $total_knowledge = (int) $pdo->query(
        "SELECT COUNT(*)
         FROM knowledge
         WHERE status <> 'Archived'"
    )->fetchColumn();

    $published_knowledge = (int) $pdo->query(
        "SELECT COUNT(*)
         FROM knowledge
         WHERE status = 'Published'"
    )->fetchColumn();

    $pending_knowledge = (int) $pdo->query(
        "SELECT COUNT(*)
         FROM knowledge
         WHERE status = 'Pending'"
    )->fetchColumn();

    $rejected_knowledge = (int) $pdo->query(
        "SELECT COUNT(*)
         FROM knowledge
         WHERE status = 'Rejected'"
    )->fetchColumn();

    $total_views = (int) $pdo->query(
        "SELECT COALESCE(SUM(views), 0)
         FROM knowledge
         WHERE status = 'Published'"
    )->fetchColumn();

    $total_documents = (int) $pdo->query(
        "SELECT COUNT(*)
         FROM documents"
    )->fetchColumn();


    /*
    |--------------------------------------------------------------------------
    | Knowledge By Department
    |--------------------------------------------------------------------------
    */

    $department_stmt = $pdo->query(
        "SELECT
            d.id,
            d.name,

            COUNT(
                CASE
                    WHEN k.status = 'Published'
                    THEN k.id
                END
            ) AS published_count,

            COUNT(
                CASE
                    WHEN k.status = 'Pending'
                    THEN k.id
                END
            ) AS pending_count,

            COUNT(
                CASE
                    WHEN k.status = 'Rejected'
                    THEN k.id
                END
            ) AS rejected_count,

            COUNT(k.id) AS total_count

         FROM departments d

         LEFT JOIN knowledge k
            ON k.department_id = d.id

         GROUP BY
            d.id,
            d.name

         ORDER BY total_count DESC"
    );

    $department_stats = $department_stmt->fetchAll();


    /*
    |--------------------------------------------------------------------------
    | Knowledge By Type
    |--------------------------------------------------------------------------
    */

    $type_stmt = $pdo->query(
        "SELECT
            knowledge_type,
            COUNT(*) AS total_count

         FROM knowledge

         WHERE status = 'Published'

         GROUP BY knowledge_type

         ORDER BY total_count DESC"
    );

    $type_stats = $type_stmt->fetchAll();


    /*
    |--------------------------------------------------------------------------
    | Top Authors
    |--------------------------------------------------------------------------
    */

    $author_stmt = $pdo->query(
        "SELECT
            u.name,
            d.name AS department_name,
            COUNT(k.id) AS knowledge_count

         FROM users u

         LEFT JOIN departments d
            ON d.id = u.department_id

         INNER JOIN knowledge k
            ON k.author_id = u.id

         WHERE k.status = 'Published'

         GROUP BY
            u.id,
            u.name,
            d.name

         ORDER BY knowledge_count DESC

         LIMIT 10"
    );

    $author_stats = $author_stmt->fetchAll();


    /*
    |--------------------------------------------------------------------------
    | Most Viewed
    |--------------------------------------------------------------------------
    */

    $popular_stmt = $pdo->query(
        "SELECT
            k.id,
            k.title,
            k.views,
            d.name AS department_name

         FROM knowledge k

         LEFT JOIN departments d
            ON d.id = k.department_id

         WHERE k.status = 'Published'

         ORDER BY k.views DESC

         LIMIT 10"
    );

    $popular_knowledge = $popular_stmt->fetchAll();

} catch (PDOException $e) {

    $total_knowledge = 0;
    $published_knowledge = 0;
    $pending_knowledge = 0;
    $rejected_knowledge = 0;
    $total_views = 0;
    $total_documents = 0;

    $department_stats = [];
    $type_stats = [];
    $author_stats = [];
    $popular_knowledge = [];
}

require_once __DIR__ . '/../includes/header.php';

?>

<div class="app-layout">

    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-wrapper">

        <div class="main-content">

            <div class="page-header">

                <div>

                    <div class="breadcrumb mb-2">

                        <a href="<?= BASE_URL ?>/admin/index.php">
                            Admin
                        </a>

                        <span class="mx-1">/</span>

                        <span>Reports</span>

                    </div>

                    <h1 class="page-title">
                        Knowledge Reports
                    </h1>

                    <p class="page-subtitle">
                        Analyze knowledge distribution, status,
                        usage, and contribution across Novatec.
                    </p>

                </div>

                <div>

                    <a
                        href="<?= BASE_URL ?>/reports/knowledge_report.php"
                        target="_blank"
                        class="btn btn-primary"
                    >
                        <i class="bi bi-printer me-1"></i>
                        Printable Report
                    </a>

                </div>

            </div>


            <!-- =================================================
                 SUMMARY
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

                    </div>

                </div>


                <div class="col-6 col-xl-3">

                    <div class="stat-card card">

                        <div class="stat-card-header">

                            <div>

                                <div class="stat-label">
                                    Published
                                </div>

                                <h2 class="stat-value">
                                    <?= number_format($published_knowledge) ?>
                                </h2>

                            </div>

                            <div class="stat-icon">
                                <i class="bi bi-check2-circle"></i>
                            </div>

                        </div>

                    </div>

                </div>


                <div class="col-6 col-xl-3">

                    <div class="stat-card card">

                        <div class="stat-card-header">

                            <div>

                                <div class="stat-label">
                                    Pending
                                </div>

                                <h2 class="stat-value">
                                    <?= number_format($pending_knowledge) ?>
                                </h2>

                            </div>

                            <div class="stat-icon">
                                <i class="bi bi-hourglass-split"></i>
                            </div>

                        </div>

                    </div>

                </div>


                <div class="col-6 col-xl-3">

                    <div class="stat-card card">

                        <div class="stat-card-header">

                            <div>

                                <div class="stat-label">
                                    Total Views
                                </div>

                                <h2 class="stat-value">
                                    <?= number_format($total_views) ?>
                                </h2>

                            </div>

                            <div class="stat-icon">
                                <i class="bi bi-eye"></i>
                            </div>

                        </div>

                    </div>

                </div>

            </div>


            <div class="row g-4">


                <!-- =================================================
                     DEPARTMENT REPORT
                ================================================== -->

                <div class="col-xl-8">

                    <div class="card">

                        <div class="card-header bg-white border-0 pt-4 px-4">

                            <h5 class="mb-1 fw-600">
                                Knowledge by Department
                            </h5>

                            <p class="mb-0 text-secondary-custom fs-12">
                                Distribution of knowledge by department.
                            </p>

                        </div>

                        <div class="card-body px-4 pb-4">

                            <div class="table-responsive">

                                <table class="table align-middle">

                                    <thead>

                                        <tr>
                                            <th>Department</th>
                                            <th>Total</th>
                                            <th>Published</th>
                                            <th>Pending</th>
                                            <th>Rejected</th>
                                        </tr>

                                    </thead>

                                    <tbody>

                                        <?php foreach ($department_stats as $item): ?>

                                            <tr>

                                                <td class="fw-600">
                                                    <?= htmlspecialchars(
                                                        $item['name']
                                                    ) ?>
                                                </td>

                                                <td>
                                                    <?= number_format(
                                                        (int) $item['total_count']
                                                    ) ?>
                                                </td>

                                                <td>

                                                    <span class="badge-soft badge-success-soft">
                                                        <?= number_format(
                                                            (int) $item['published_count']
                                                        ) ?>
                                                    </span>

                                                </td>

                                                <td>

                                                    <span class="badge-soft badge-warning-soft">
                                                        <?= number_format(
                                                            (int) $item['pending_count']
                                                        ) ?>
                                                    </span>

                                                </td>

                                                <td>

                                                    <span class="badge-soft badge-danger-soft">
                                                        <?= number_format(
                                                            (int) $item['rejected_count']
                                                        ) ?>
                                                    </span>

                                                </td>

                                            </tr>

                                        <?php endforeach; ?>

                                    </tbody>

                                </table>

                            </div>

                        </div>

                    </div>

                </div>


                <!-- =================================================
                     TYPE REPORT
                ================================================== -->

                <div class="col-xl-4">

                    <div class="card h-100">

                        <div class="card-header bg-white border-0 pt-4 px-4">

                            <h5 class="mb-1 fw-600">
                                Knowledge by Type
                            </h5>

                            <p class="mb-0 text-secondary-custom fs-12">
                                Published knowledge types.
                            </p>

                        </div>

                        <div class="card-body px-4">

                            <div class="report-list">

                                <?php foreach ($type_stats as $item): ?>

                                    <div class="report-list-item">

                                        <span>
                                            <?= htmlspecialchars(
                                                $item['knowledge_type']
                                            ) ?>
                                        </span>

                                        <strong>
                                            <?= number_format(
                                                (int) $item['total_count']
                                            ) ?>
                                        </strong>

                                    </div>

                                <?php endforeach; ?>

                            </div>

                        </div>

                    </div>

                </div>


                <!-- =================================================
                     TOP AUTHORS
                ================================================== -->

                <div class="col-xl-6">

                    <div class="card h-100">

                        <div class="card-header bg-white border-0 pt-4 px-4">

                            <h5 class="mb-1 fw-600">
                                Top Knowledge Contributors
                            </h5>

                            <p class="mb-0 text-secondary-custom fs-12">
                                Employees with the most published knowledge.
                            </p>

                        </div>

                        <div class="card-body px-4">

                            <?php if (!empty($author_stats)): ?>

                                <div class="report-author-list">

                                    <?php foreach ($author_stats as $index => $author): ?>

                                        <div class="report-author-item">

                                            <span class="report-rank">
                                                <?= $index + 1 ?>
                                            </span>

                                            <div class="report-author-info">

                                                <strong>
                                                    <?= htmlspecialchars(
                                                        $author['name']
                                                    ) ?>
                                                </strong>

                                                <small>
                                                    <?= htmlspecialchars(
                                                        $author['department_name'] ?? '-'
                                                    ) ?>
                                                </small>

                                            </div>

                                            <span class="badge-soft badge-blue-soft">
                                                <?= number_format(
                                                    (int) $author['knowledge_count']
                                                ) ?>
                                                articles
                                            </span>

                                        </div>

                                    <?php endforeach; ?>

                                </div>

                            <?php else: ?>

                                <div class="empty-state py-4">

                                    <div class="empty-state-icon">
                                        <i class="bi bi-people"></i>
                                    </div>

                                    <h5>
                                        No data
                                    </h5>

                                    <p>
                                        Contributor data will appear here.
                                    </p>

                                </div>

                            <?php endif; ?>

                        </div>

                    </div>

                </div>


                <!-- =================================================
                     POPULAR
                ================================================== -->

                <div class="col-xl-6">

                    <div class="card h-100">

                        <div class="card-header bg-white border-0 pt-4 px-4">

                            <h5 class="mb-1 fw-600">
                                Most Viewed Knowledge
                            </h5>

                            <p class="mb-0 text-secondary-custom fs-12">
                                Knowledge with the highest views.
                            </p>

                        </div>

                        <div class="card-body px-4">

                            <?php if (!empty($popular_knowledge)): ?>

                                <div class="report-popular-list">

                                    <?php foreach ($popular_knowledge as $index => $item): ?>

                                        <a
                                            href="<?= BASE_URL ?>/knowledge/detail.php?id=<?= (int) $item['id'] ?>"
                                            class="report-popular-item"
                                        >

                                            <span class="report-rank">
                                                <?= $index + 1 ?>
                                            </span>

                                            <div class="report-author-info">

                                                <strong>
                                                    <?= htmlspecialchars(
                                                        $item['title']
                                                    ) ?>
                                                </strong>

                                                <small>
                                                    <?= htmlspecialchars(
                                                        $item['department_name'] ?? '-'
                                                    ) ?>
                                                </small>

                                            </div>

                                            <span class="report-views">
                                                <i class="bi bi-eye"></i>

                                                <?= number_format(
                                                    (int) $item['views']
                                                ) ?>
                                            </span>

                                        </a>

                                    <?php endforeach; ?>

                                </div>

                            <?php else: ?>

                                <div class="empty-state py-4">

                                    <div class="empty-state-icon">
                                        <i class="bi bi-eye"></i>
                                    </div>

                                    <h5>
                                        No data
                                    </h5>

                                    <p>
                                        View statistics will appear here.
                                    </p>

                                </div>

                            <?php endif; ?>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </main>

</div>

<?php

require_once __DIR__ . '/../includes/footer.php';

?>