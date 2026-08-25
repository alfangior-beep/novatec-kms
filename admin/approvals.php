<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

/*
|--------------------------------------------------------------------------
| Authorization
|--------------------------------------------------------------------------
*/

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

$page_title = 'Knowledge Approval';

$user_role = $_SESSION['user_role'];
$department_id = (int) $_SESSION['department_id'];

$success = $_SESSION['approval_success'] ?? null;
$error = $_SESSION['approval_error'] ?? null;

unset(
    $_SESSION['approval_success'],
    $_SESSION['approval_error']
);

try {

    /*
    |--------------------------------------------------------------------------
    | Pending Knowledge
    |--------------------------------------------------------------------------
    */

    if ($user_role === 'administrator') {

        $stmt = $pdo->query(
            "SELECT
                k.id,
                k.title,
                k.description,
                k.content,
                k.problem,
                k.solution,
                k.knowledge_type,
                k.status,
                k.version,
                k.created_at,
                k.updated_at,

                u.id AS author_id,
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

             WHERE k.status = 'Pending'

             ORDER BY k.created_at ASC"
        );

    } else {

        $stmt = $pdo->prepare(
            "SELECT
                k.id,
                k.title,
                k.description,
                k.content,
                k.problem,
                k.solution,
                k.knowledge_type,
                k.status,
                k.version,
                k.created_at,
                k.updated_at,

                u.id AS author_id,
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

             WHERE k.status = 'Pending'
             AND k.department_id = :department_id

             ORDER BY k.created_at ASC"
        );

        $stmt->execute([
            'department_id' => $department_id
        ]);
    }

    $pending_knowledge = $stmt->fetchAll();

} catch (PDOException $e) {

    $pending_knowledge = [];

    $error = 'Tidak dapat mengambil data approval.';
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

                        <span>Approval</span>

                    </div>

                    <h1 class="page-title">
                        Knowledge Approval
                    </h1>

                    <p class="page-subtitle">

                        <?php if ($user_role === 'administrator'): ?>

                            Review all knowledge submissions
                            across Novatec departments.

                        <?php else: ?>

                            Review knowledge submissions
                            from your department.

                        <?php endif; ?>

                    </p>

                </div>

            </div>


            <!-- =================================================
                 ALERT
            ================================================== -->

            <?php if ($success): ?>

                <div class="alert alert-success">

                    <i class="bi bi-check-circle me-2"></i>

                    <?= htmlspecialchars($success) ?>

                </div>

            <?php endif; ?>


            <?php if ($error): ?>

                <div class="alert alert-danger">

                    <i class="bi bi-exclamation-circle me-2"></i>

                    <?= htmlspecialchars($error) ?>

                </div>

            <?php endif; ?>


            <!-- =================================================
                 SUMMARY
            ================================================== -->

            <div class="row g-3 mb-4">

                <div class="col-6 col-md-4">

                    <div class="stat-card card">

                        <div class="stat-card-header">

                            <div>

                                <div class="stat-label">
                                    Pending Review
                                </div>

                                <h2 class="stat-value">
                                    <?= number_format(
                                        count($pending_knowledge)
                                    ) ?>
                                </h2>

                            </div>

                            <div class="stat-icon">
                                <i class="bi bi-hourglass-split"></i>
                            </div>

                        </div>

                        <div class="stat-change text-secondary-custom">
                            Awaiting decision
                        </div>

                    </div>

                </div>


                <div class="col-6 col-md-4">

                    <div class="stat-card card">

                        <div class="stat-card-header">

                            <div>

                                <div class="stat-label">
                                    Reviewer
                                </div>

                                <h2
                                    class="stat-value"
                                    style="font-size:20px;"
                                >
                                    <?= $user_role === 'administrator'
                                        ? 'Administrator'
                                        : 'Manager'
                                    ?>
                                </h2>

                            </div>

                            <div class="stat-icon">
                                <i class="bi bi-person-check"></i>
                            </div>

                        </div>

                        <div class="stat-change text-secondary-custom">
                            Current role
                        </div>

                    </div>

                </div>


                <div class="col-md-4">

                    <div class="stat-card card">

                        <div class="stat-card-header">

                            <div>

                                <div class="stat-label">
                                    Scope
                                </div>

                                <h2
                                    class="stat-value"
                                    style="font-size:20px;"
                                >
                                    <?= $user_role === 'administrator'
                                        ? 'All Departments'
                                        : 'Your Department'
                                    ?>
                                </h2>

                            </div>

                            <div class="stat-icon">
                                <i class="bi bi-diagram-3"></i>
                            </div>

                        </div>

                        <div class="stat-change text-secondary-custom">
                            Approval coverage
                        </div>

                    </div>

                </div>

            </div>


            <!-- =================================================
                 APPROVAL LIST
            ================================================== -->

            <div class="card">

                <div class="card-header bg-white border-0 pt-4 px-4">

                    <h5 class="mb-1 fw-600">
                        Pending Submissions
                    </h5>

                    <p class="mb-0 text-secondary-custom fs-12">
                        Review each submission before publishing it.
                    </p>

                </div>

                <div class="card-body px-4 pb-4">

                    <?php if (!empty($pending_knowledge)): ?>

                        <div class="approval-list">

                            <?php foreach ($pending_knowledge as $item): ?>

                                <div class="approval-card">

                                    <div class="approval-card-main">

                                        <div class="d-flex flex-wrap gap-2 mb-2">

                                            <span class="badge-soft badge-warning-soft">
                                                Pending
                                            </span>

                                            <span class="badge-soft">
                                                <?= htmlspecialchars(
                                                    $item['knowledge_type']
                                                ) ?>
                                            </span>

                                            <?php if (
                                                !empty($item['category_name'])
                                            ): ?>

                                                <span class="badge-soft">
                                                    <?= htmlspecialchars(
                                                        $item['category_name']
                                                    ) ?>
                                                </span>

                                            <?php endif; ?>

                                        </div>


                                        <h4 class="approval-title">
                                            <?= htmlspecialchars(
                                                $item['title']
                                            ) ?>
                                        </h4>


                                        <p class="approval-description">
                                            <?= htmlspecialchars(
                                                $item['description']
                                            ) ?>
                                        </p>


                                        <div class="approval-meta">

                                            <span>
                                                <i class="bi bi-person"></i>
                                                <?= htmlspecialchars(
                                                    $item['author_name']
                                                ) ?>
                                            </span>

                                            <span>
                                                <i class="bi bi-building"></i>
                                                <?= htmlspecialchars(
                                                    $item['department_name'] ?? '-'
                                                ) ?>
                                            </span>

                                            <span>
                                                <i class="bi bi-calendar3"></i>
                                                <?= date(
                                                    'd M Y H:i',
                                                    strtotime(
                                                        $item['created_at']
                                                    )
                                                ) ?>
                                            </span>

                                            <span>
                                                <i class="bi bi-file-earmark-text"></i>
                                                v<?= htmlspecialchars(
                                                    $item['version']
                                                ) ?>
                                            </span>

                                        </div>

                                    </div>


                                    <div class="approval-card-actions">

                                        <a
                                            href="<?= BASE_URL ?>/admin/approval_detail.php?id=<?= (int) $item['id'] ?>"
                                            class="btn btn-sm btn-outline-primary"
                                        >
                                            <i class="bi bi-eye me-1"></i>
                                            Review
                                        </a>

                                    </div>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    <?php else: ?>

                        <div class="empty-state">

                            <div class="empty-state-icon">
                                <i class="bi bi-check2-circle"></i>
                            </div>

                            <h5>
                                No pending submissions
                            </h5>

                            <p>
                                All knowledge submissions have been reviewed.
                            </p>

                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </main>

</div>

<?php

require_once __DIR__ . '/../includes/footer.php';

?>