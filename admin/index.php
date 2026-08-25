<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SESSION['user_role'] !== 'administrator') {
    http_response_code(403);
    exit('Access denied.');
}

$page_title = 'Admin Dashboard';

try {

    /*
    |--------------------------------------------------------------------------
    | Statistics
    |--------------------------------------------------------------------------
    */

    $total_users = (int) $pdo->query(
        "SELECT COUNT(*) FROM users"
    )->fetchColumn();

    $active_users = (int) $pdo->query(
        "SELECT COUNT(*)
         FROM users
         WHERE status = 'active'"
    )->fetchColumn();

    $total_knowledge = (int) $pdo->query(
        "SELECT COUNT(*)
         FROM knowledge
         WHERE status = 'Published'"
    )->fetchColumn();

    $total_documents = (int) $pdo->query(
        "SELECT COUNT(*) FROM documents"
    )->fetchColumn();

    $pending_approval = (int) $pdo->query(
        "SELECT COUNT(*)
         FROM knowledge
         WHERE status = 'Pending'"
    )->fetchColumn();


    /*
    |--------------------------------------------------------------------------
    | Knowledge by Department
    |--------------------------------------------------------------------------
    */

    $department_stmt = $pdo->query(
        "SELECT
            d.name,
            COUNT(k.id) AS knowledge_count

         FROM departments d

         LEFT JOIN knowledge k
            ON k.department_id = d.id
            AND k.status = 'Published'

         GROUP BY
            d.id,
            d.name

         ORDER BY knowledge_count DESC"
    );

    $department_stats = $department_stmt->fetchAll();


    /*
    |--------------------------------------------------------------------------
    | Latest Submissions
    |--------------------------------------------------------------------------
    */

    $submission_stmt = $pdo->query(
        "SELECT
            k.id,
            k.title,
            k.status,
            k.created_at,

            u.name AS author_name,

            d.name AS department_name

         FROM knowledge k

         INNER JOIN users u
            ON u.id = k.author_id

         LEFT JOIN departments d
            ON d.id = k.department_id

         ORDER BY k.created_at DESC

         LIMIT 6"
    );

    $latest_submissions = $submission_stmt->fetchAll();


    /*
    |--------------------------------------------------------------------------
    | Latest Users
    |--------------------------------------------------------------------------
    */

    $user_stmt = $pdo->query(
        "SELECT
            u.id,
            u.name,
            u.email,
            u.role,
            u.status,
            u.created_at,

            d.name AS department_name

         FROM users u

         LEFT JOIN departments d
            ON d.id = u.department_id

         ORDER BY u.created_at DESC

         LIMIT 5"
    );

    $latest_users = $user_stmt->fetchAll();


    /*
    |--------------------------------------------------------------------------
    | Popular Knowledge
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

         LIMIT 5"
    );

    $popular_knowledge = $popular_stmt->fetchAll();

} catch (PDOException $e) {

    $total_users = 0;
    $active_users = 0;
    $total_knowledge = 0;
    $total_documents = 0;
    $pending_approval = 0;

    $department_stats = [];
    $latest_submissions = [];
    $latest_users = [];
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

                    <div class="breadcrumb mb-2">

                        <a href="<?= BASE_URL ?>/dashboard/index.php">
                            Dashboard
                        </a>

                        <span class="mx-1">/</span>

                        <span>Administration</span>

                    </div>

                    <h1 class="page-title">
                        Admin Dashboard
                    </h1>

                    <p class="page-subtitle">
                        Monitor users, knowledge, documents,
                        approvals, and system activity.
                    </p>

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
                                    Total Users
                                </div>

                                <h2 class="stat-value">
                                    <?= number_format($total_users) ?>
                                </h2>

                            </div>

                            <div class="stat-icon">
                                <i class="bi bi-people"></i>
                            </div>

                        </div>

                        <div class="stat-change text-success">

                            <i class="bi bi-person-check"></i>

                            <?= number_format($active_users) ?>
                            active users

                        </div>

                    </div>

                </div>


                <div class="col-6 col-xl-3">

                    <div class="stat-card card">

                        <div class="stat-card-header">

                            <div>

                                <div class="stat-label">
                                    Published Knowledge
                                </div>

                                <h2 class="stat-value">
                                    <?= number_format($total_knowledge) ?>
                                </h2>

                            </div>

                            <div class="stat-icon">
                                <i class="bi bi-journal-text"></i>
                            </div>

                        </div>

                        <div class="stat-change text-secondary-custom">
                            Available in Knowledge Base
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
                            Stored documents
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

                        <div class="stat-change text-warning">

                            <i class="bi bi-arrow-right"></i>

                            Requires review

                        </div>

                    </div>

                </div>

            </div>


            <div class="row g-4">


                <!-- =================================================
                     KNOWLEDGE BY DEPARTMENT
                ================================================== -->

                <div class="col-xl-7">

                    <div class="card h-100">

                        <div class="card-header bg-white border-0 pt-4 px-4">

                            <h5 class="mb-1 fw-600">
                                Knowledge by Department
                            </h5>

                            <p class="mb-0 text-secondary-custom fs-12">
                                Published knowledge distribution.
                            </p>

                        </div>

                        <div class="card-body px-4 pb-4">

                            <?php if (!empty($department_stats)): ?>

                                <div class="department-stat-list">

                                    <?php foreach ($department_stats as $item): ?>

                                        <?php
                                        $department_total =
                                            max(
                                                1,
                                                $total_knowledge
                                            );

                                        $percentage =
                                            ($item['knowledge_count'] /
                                            $department_total) * 100;
                                        ?>

                                        <div class="department-stat-item">

                                            <div class="department-stat-header">

                                                <strong>
                                                    <?= htmlspecialchars(
                                                        $item['name']
                                                    ) ?>
                                                </strong>

                                                <span>
                                                    <?= number_format(
                                                        (int) $item['knowledge_count']
                                                    ) ?>
                                                </span>

                                            </div>

                                            <div class="progress">

                                                <div
                                                    class="progress-bar"
                                                    style="width: <?= min(100, $percentage) ?>%"
                                                ></div>

                                            </div>

                                        </div>

                                    <?php endforeach; ?>

                                </div>

                            <?php else: ?>

                                <div class="empty-state py-4">

                                    <div class="empty-state-icon">
                                        <i class="bi bi-bar-chart"></i>
                                    </div>

                                    <h5>
                                        No data
                                    </h5>

                                    <p>
                                        Department statistics will appear here.
                                    </p>

                                </div>

                            <?php endif; ?>

                        </div>

                    </div>

                </div>


                <!-- =================================================
                     POPULAR KNOWLEDGE
                ================================================== -->

                <div class="col-xl-5">

                    <div class="card h-100">

                        <div class="card-header bg-white border-0 pt-4 px-4">

                            <h5 class="mb-1 fw-600">
                                Popular Knowledge
                            </h5>

                            <p class="mb-0 text-secondary-custom fs-12">
                                Most viewed published knowledge.
                            </p>

                        </div>

                        <div class="card-body px-4">

                            <?php if (!empty($popular_knowledge)): ?>

                                <div class="popular-list">

                                    <?php foreach (
                                        $popular_knowledge
                                        as $index => $item
                                    ): ?>

                                        <a
                                            href="<?= BASE_URL ?>/knowledge/detail.php?id=<?= (int) $item['id'] ?>"
                                            class="popular-item"
                                        >

                                            <div class="popular-number">
                                                <?= $index + 1 ?>
                                            </div>

                                            <div class="popular-content">

                                                <h6>
                                                    <?= htmlspecialchars(
                                                        $item['title']
                                                    ) ?>
                                                </h6>

                                                <div class="popular-meta">

                                                    <span>
                                                        <?= htmlspecialchars(
                                                            $item['department_name'] ?? '-'
                                                        ) ?>
                                                    </span>

                                                    <span>

                                                        <i class="bi bi-eye"></i>

                                                        <?= number_format(
                                                            (int) $item['views']
                                                        ) ?>

                                                    </span>

                                                </div>

                                            </div>

                                        </a>

                                    <?php endforeach; ?>

                                </div>

                            <?php else: ?>

                                <div class="empty-state py-4">

                                    <div class="empty-state-icon">
                                        <i class="bi bi-journal-x"></i>
                                    </div>

                                    <h5>
                                        No knowledge
                                    </h5>

                                    <p>
                                        No published knowledge available.
                                    </p>

                                </div>

                            <?php endif; ?>

                        </div>

                    </div>

                </div>


                <!-- =================================================
                     LATEST SUBMISSIONS
                ================================================== -->

                <div class="col-xl-7">

                    <div class="card">

                        <div class="card-header bg-white border-0 pt-4 px-4">

                            <div class="d-flex justify-content-between align-items-center">

                                <div>

                                    <h5 class="mb-1 fw-600">
                                        Latest Submissions
                                    </h5>

                                    <p class="mb-0 text-secondary-custom fs-12">
                                        Recently submitted knowledge.
                                    </p>

                                </div>

                                <?php if ($pending_approval > 0): ?>

                                    <a
                                        href="<?= BASE_URL ?>/admin/approvals.php"
                                        class="btn btn-sm btn-outline-primary"
                                    >
                                        Review
                                    </a>

                                <?php endif; ?>

                            </div>

                        </div>

                        <div class="card-body px-4 pb-4">

                            <?php if (!empty($latest_submissions)): ?>

                                <div class="table-responsive">

                                    <table class="table align-middle">

                                        <thead>

                                            <tr>

                                                <th>
                                                    Knowledge
                                                </th>

                                                <th>
                                                    Author
                                                </th>

                                                <th>
                                                    Status
                                                </th>

                                                <th>
                                                    Date
                                                </th>

                                            </tr>

                                        </thead>

                                        <tbody>

                                            <?php foreach (
                                                $latest_submissions
                                                as $item
                                            ): ?>

                                                <?php

                                                switch ($item['status']) {

                                                    case 'Published':
                                                        $status_class =
                                                            'badge-success-soft';
                                                        break;

                                                    case 'Pending':
                                                        $status_class =
                                                            'badge-warning-soft';
                                                        break;

                                                    case 'Rejected':
                                                        $status_class =
                                                            'badge-danger-soft';
                                                        break;

                                                    default:
                                                        $status_class =
                                                            'badge-soft';
                                                        break;
                                                }

                                                ?>

                                                <tr>

                                                    <td>

                                                        <a
                                                            href="<?= $item['status'] === 'Published'
                                                                ? BASE_URL . '/knowledge/detail.php?id=' . (int) $item['id']
                                                                : BASE_URL . '/admin/approval_detail.php?id=' . (int) $item['id'] ?>"
                                                            class="fw-600"
                                                        >
                                                            <?= htmlspecialchars(
                                                                $item['title']
                                                            ) ?>
                                                        </a>

                                                        <div class="text-muted-custom fs-12">
                                                            <?= htmlspecialchars(
                                                                $item['department_name'] ?? '-'
                                                            ) ?>
                                                        </div>

                                                    </td>

                                                    <td>
                                                        <?= htmlspecialchars(
                                                            $item['author_name']
                                                        ) ?>
                                                    </td>

                                                    <td>

                                                        <span
                                                            class="badge-soft <?= $status_class ?>"
                                                        >
                                                            <?= htmlspecialchars(
                                                                $item['status']
                                                            ) ?>
                                                        </span>

                                                    </td>

                                                    <td>

                                                        <?= date(
                                                            'd M Y',
                                                            strtotime(
                                                                $item['created_at']
                                                            )
                                                        ) ?>

                                                    </td>

                                                </tr>

                                            <?php endforeach; ?>

                                        </tbody>

                                    </table>

                                </div>

                            <?php else: ?>

                                <div class="empty-state py-4">

                                    <div class="empty-state-icon">
                                        <i class="bi bi-inbox"></i>
                                    </div>

                                    <h5>
                                        No submissions
                                    </h5>

                                    <p>
                                        No knowledge has been submitted yet.
                                    </p>

                                </div>

                            <?php endif; ?>

                        </div>

                    </div>

                </div>


                <!-- =================================================
                     LATEST USERS
                ================================================== -->

                <div class="col-xl-5">

                    <div class="card">

                        <div class="card-header bg-white border-0 pt-4 px-4">

                            <h5 class="mb-1 fw-600">
                                Latest Users
                            </h5>

                            <p class="mb-0 text-secondary-custom fs-12">
                                Recently added accounts.
                            </p>

                        </div>

                        <div class="card-body px-4 pb-4">

                            <?php if (!empty($latest_users)): ?>

                                <div class="admin-user-list">

                                    <?php foreach ($latest_users as $user): ?>

                                        <div class="admin-user-item">

                                            <div class="admin-user-avatar">
                                                <i class="bi bi-person"></i>
                                            </div>

                                            <div class="admin-user-info">

                                                <strong>
                                                    <?= htmlspecialchars(
                                                        $user['name']
                                                    ) ?>
                                                </strong>

                                                <small>
                                                    <?= htmlspecialchars(
                                                        $user['department_name'] ?? '-'
                                                    ) ?>
                                                </small>

                                            </div>

                                            <span
                                                class="badge-soft <?= $user['status'] === 'active'
                                                    ? 'badge-success-soft'
                                                    : 'badge-danger-soft' ?>"
                                            >
                                                <?= htmlspecialchars(
                                                    ucfirst(
                                                        $user['status']
                                                    )
                                                ) ?>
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
                                        No users
                                    </h5>

                                    <p>
                                        No users available.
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