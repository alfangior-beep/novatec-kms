<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$page_title = 'My Knowledge';

$user_id = (int) $_SESSION['user_id'];

$success = $_SESSION['knowledge_success'] ?? null;
$error = $_SESSION['knowledge_error'] ?? null;

unset(
    $_SESSION['knowledge_success'],
    $_SESSION['knowledge_error']
);

try {

    /*
    |--------------------------------------------------------------------------
    | Summary
    |--------------------------------------------------------------------------
    */

    $summary_stmt = $pdo->prepare(
        "SELECT
            SUM(status = 'Published') AS published_count,
            SUM(status = 'Pending') AS pending_count,
            SUM(status = 'Rejected') AS rejected_count,
            SUM(status = 'Draft') AS draft_count
         FROM knowledge
         WHERE author_id = :author_id"
    );

    $summary_stmt->execute([
        'author_id' => $user_id
    ]);

    $summary = $summary_stmt->fetch();

    $published_count = (int) ($summary['published_count'] ?? 0);
    $pending_count = (int) ($summary['pending_count'] ?? 0);
    $rejected_count = (int) ($summary['rejected_count'] ?? 0);
    $draft_count = (int) ($summary['draft_count'] ?? 0);


    /*
    |--------------------------------------------------------------------------
    | Knowledge List
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare(
        "SELECT
            k.id,
            k.parent_id,
            k.title,
            k.knowledge_type,
            k.status,
            k.version,
            k.views,
            k.rejection_reason,
            k.created_at,
            k.updated_at,

            d.name AS department_name,
            c.name AS category_name,

            parent_k.title AS parent_title,
            parent_k.version AS parent_version

        FROM knowledge k

        LEFT JOIN departments d
            ON d.id = k.department_id

        LEFT JOIN categories c
            ON c.id = k.category_id

        LEFT JOIN knowledge parent_k
            ON parent_k.id = k.parent_id

        WHERE k.author_id = :author_id

        ORDER BY k.updated_at DESC"

    );

    $stmt->execute([
        'author_id' => $user_id
    ]);

    $knowledge_list = $stmt->fetchAll();

} catch (PDOException $e) {

    $published_count = 0;
    $pending_count = 0;
    $rejected_count = 0;
    $draft_count = 0;

    $knowledge_list = [];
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

                        <span>My Knowledge</span>
                    </div>

                    <h1 class="page-title">
                        My Knowledge
                    </h1>

                    <p class="page-subtitle">
                        Track knowledge you have created and its review status.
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
                 ALERTS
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

                <div class="col-6 col-lg-3">

                    <div class="stat-card card">

                        <div class="stat-card-header">

                            <div>

                                <div class="stat-label">
                                    Published
                                </div>

                                <h2 class="stat-value">
                                    <?= number_format($published_count) ?>
                                </h2>

                            </div>

                            <div class="stat-icon">
                                <i class="bi bi-check2-circle"></i>
                            </div>

                        </div>

                        <div class="stat-change text-success">
                            Published knowledge
                        </div>

                    </div>

                </div>


                <div class="col-6 col-lg-3">

                    <div class="stat-card card">

                        <div class="stat-card-header">

                            <div>

                                <div class="stat-label">
                                    Pending
                                </div>

                                <h2 class="stat-value">
                                    <?= number_format($pending_count) ?>
                                </h2>

                            </div>

                            <div class="stat-icon">
                                <i class="bi bi-hourglass-split"></i>
                            </div>

                        </div>

                        <div class="stat-change text-secondary-custom">
                            Waiting for review
                        </div>

                    </div>

                </div>


                <div class="col-6 col-lg-3">

                    <div class="stat-card card">

                        <div class="stat-card-header">

                            <div>

                                <div class="stat-label">
                                    Rejected
                                </div>

                                <h2 class="stat-value">
                                    <?= number_format($rejected_count) ?>
                                </h2>

                            </div>

                            <div class="stat-icon">
                                <i class="bi bi-x-circle"></i>
                            </div>

                        </div>

                        <div class="stat-change text-secondary-custom">
                            Requires revision
                        </div>

                    </div>

                </div>


                <div class="col-6 col-lg-3">

                    <div class="stat-card card">

                        <div class="stat-card-header">

                            <div>

                                <div class="stat-label">
                                    Draft
                                </div>

                                <h2 class="stat-value">
                                    <?= number_format($draft_count) ?>
                                </h2>

                            </div>

                            <div class="stat-icon">
                                <i class="bi bi-file-earmark"></i>
                            </div>

                        </div>

                        <div class="stat-change text-secondary-custom">
                            Not submitted
                        </div>

                    </div>

                </div>

            </div>


            <!-- =================================================
                 KNOWLEDGE TABLE
            ================================================== -->

            <div class="card">

                <div class="card-header bg-white border-0 pt-4 px-4">

                    <h5 class="mb-1 fw-600">
                        Your Knowledge
                    </h5>

                    <p class="mb-0 text-secondary-custom fs-12">
                        All knowledge submitted from your account.
                    </p>

                </div>

                <div class="card-body px-4 pb-4">

                    <?php if (!empty($knowledge_list)): ?>

                    <div class="table-responsive">

                        <table class="table align-middle">

                            <thead>

                                <tr>

                                    <th>
                                        Knowledge
                                    </th>

                                    <th>
                                        Category
                                    </th>

                                    <th>
                                        Status
                                    </th>

                                    <th>
                                        Views
                                    </th>

                                    <th>
                                        Updated
                                    </th>

                                    <th>
                                        Action
                                    </th>

                                </tr>

                            </thead>

                            <tbody>

                                <?php foreach ($knowledge_list as $knowledge): ?>

                                <?php

                                        $status = $knowledge['status'];

                                        switch ($status) {

                                            case 'Published':
                                                $status_class = 'badge-success-soft';
                                                break;

                                            case 'Pending':
                                                $status_class = 'badge-warning-soft';
                                                break;

                                            case 'Rejected':
                                                $status_class = 'badge-danger-soft';
                                                break;

                                            case 'Archived':
                                                $status_class = 'badge-secondary-soft';
                                                break;

                                            case 'Draft':
                                            default:
                                                $status_class = 'badge-soft';
                                                break;
                                        }

                                        ?>

                                <tr>

                                    <td>

                                        <div class="fw-600">

                                            <?= htmlspecialchars(
                                                $knowledge['title']
                                            ) ?>

                                        </div>

                                        <div class="text-muted-custom fs-12">

                                            <?= htmlspecialchars(
                                                $knowledge['knowledge_type']
                                            ) ?>

                                            ·

                                            v<?= htmlspecialchars(
                                                $knowledge['version']
                                            ) ?>

                                        </div>

                                        <?php if (!empty($knowledge['parent_id'])): ?>

                                        <div class="revision-label">

                                            <i class="bi bi-arrow-return-right"></i>

                                            Revision of:
                                            <strong>
                                                <?= htmlspecialchars(
                                                        $knowledge['parent_title'] ??
                                                        'Previous Knowledge'
                                                    ) ?>
                                            </strong>

                                            <?php if (!empty($knowledge['parent_version'])): ?>

                                            <span>
                                                v<?= htmlspecialchars(
                                                            $knowledge['parent_version']
                                                        ) ?>
                                            </span>

                                            <?php endif; ?>

                                        </div>

                                        <?php endif; ?>

                                    </td>


                                    <td>

                                        <?= htmlspecialchars(
                                                    $knowledge['category_name'] ?? '-'
                                                ) ?>

                                    </td>


                                    <td>

                                        <span class="badge-soft <?= $status_class ?>">

                                            <?php if (
                                                $status === 'Pending' &&
                                                !empty($knowledge['parent_id'])
                                            ): ?>

                                            Revision Pending

                                            <?php else: ?>

                                            <?= htmlspecialchars($status) ?>

                                            <?php endif; ?>

                                        </span>

                                        <?php if (
                                                    $status === 'Rejected' &&
                                                    !empty($knowledge['rejection_reason'])
                                                ): ?>

                                        <div class="text-danger mt-1" style="font-size:10px;">
                                            <?= htmlspecialchars(
                                                            $knowledge['rejection_reason']
                                                        ) ?>
                                        </div>

                                        <?php endif; ?>

                                    </td>


                                    <td>

                                        <?= number_format(
                                                    (int) $knowledge['views']
                                                ) ?>

                                    </td>


                                    <td>

                                        <?= date(
                                                    'd M Y',
                                                    strtotime(
                                                        $knowledge['updated_at']
                                                    )
                                                ) ?>

                                    </td>

                                    <td>

                                        <div class="d-flex gap-1">

                                            <!-- =====================================================
                                                VIEW
                                            ====================================================== -->

                                            <?php if ($status === 'Published'): ?>

                                            <a href="<?= BASE_URL ?>/knowledge/detail.php?id=<?= (int) $knowledge['id'] ?>"
                                                class="btn btn-sm btn-outline-primary" title="View Knowledge">
                                                <i class="bi bi-eye"></i>
                                            </a>

                                            <?php else: ?>

                                            <a href="<?= BASE_URL ?>/knowledge/view_submission.php?id=<?= (int) $knowledge['id'] ?>"
                                                class="btn btn-sm btn-outline-primary" title="View Submission">
                                                <i class="bi bi-eye"></i>
                                            </a>

                                            <?php endif; ?>


                                            <!-- =====================================================
                                                EDIT
                                            ====================================================== -->

                                            <?php if (
                                                $status === 'Draft' ||
                                                $status === 'Rejected' ||
                                                $status === 'Published' ||
                                                $status === 'Archived' 
                                            ): ?>

                                            <a href="<?= BASE_URL ?>/knowledge/edit.php?id=<?= (int) $knowledge['id'] ?>"
                                                class="btn btn-sm btn-outline-primary" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>

                                            <?php endif; ?>

                                            <!-- =====================================================
                                                SUBMIT ARCHIVED
                                            ====================================================== -->

                                            <?php if ($status === 'Archived'): ?>

                                            <form method="POST" action="<?= BASE_URL ?>/knowledge/update.php"
                                                class="d-inline"
                                                onsubmit="return confirm('Submit archived knowledge ini untuk review?');">

                                                <input type="hidden" name="knowledge_id"
                                                    value="<?= (int) $knowledge['id'] ?>">

                                                <input type="hidden" name="action" value="submit">

                                                <button type="submit" class="btn btn-sm btn-outline-success"
                                                    title="Submit for Review">
                                                    <i class="bi bi-send"></i>
                                                </button>

                                            </form>

                                            <?php endif; ?>

                                            <!-- =====================================================
                                                DELETE
                                            ====================================================== -->

                                            <?php if (
                                                in_array(
                                                    $status,
                                                    [
                                                        'Draft',
                                                        'Pending',
                                                        'Rejected',
                                                        'Published',
                                                        'Archived'
                                                    ],
                                                    true
                                                )
                                            ): ?>

                                            <a href="<?= BASE_URL ?>/knowledge/delete.php?id=<?= (int) $knowledge['id'] ?>"
                                                class="btn btn-sm btn-outline-danger" title="Delete" onclick="return confirm(
                                                        'Hapus knowledge ini? Data yang sudah dihapus tidak dapat dikembalikan.'
                                                    );">
                                                <i class="bi bi-trash3"></i>
                                            </a>

                                            <?php endif; ?>

                                        </div>

                                    </td>

                                </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                    <?php else: ?>

                    <div class="empty-state">

                        <div class="empty-state-icon">
                            <i class="bi bi-journal-x"></i>
                        </div>

                        <h5>
                            No knowledge yet
                        </h5>

                        <p class="mb-3">
                            You have not submitted any knowledge.
                        </p>

                        <a href="<?= BASE_URL ?>/knowledge/create.php" class="btn btn-primary btn-sm">
                            <i class="bi bi-plus-lg me-1"></i>
                            Create Knowledge
                        </a>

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