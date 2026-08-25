<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if (!in_array(
    $_SESSION['user_role'],
    ['manager', 'administrator'],
    true
)) {
    http_response_code(403);
    exit('Access denied.');
}

$report_scope = $_SESSION['user_role'];

try {

    /*
    |--------------------------------------------------------------------------
    | Summary
    |--------------------------------------------------------------------------
    */

    if ($report_scope === 'administrator') {

        $summary_stmt = $pdo->query(
            "SELECT

                COUNT(*) AS total,

                SUM(status = 'Published') AS published,

                SUM(status = 'Pending') AS pending,

                SUM(status = 'Rejected') AS rejected

             FROM knowledge"
        );

    } else {

        $summary_stmt = $pdo->prepare(
            "SELECT

                COUNT(*) AS total,

                SUM(status = 'Published') AS published,

                SUM(status = 'Pending') AS pending,

                SUM(status = 'Rejected') AS rejected

             FROM knowledge

             WHERE department_id = :department_id"
        );

        $summary_stmt->execute([
            'department_id' => $_SESSION['department_id']
        ]);
    }

    $summary = $summary_stmt->fetch();

    $total = (int) ($summary['total'] ?? 0);
    $published = (int) ($summary['published'] ?? 0);
    $pending = (int) ($summary['pending'] ?? 0);
    $rejected = (int) ($summary['rejected'] ?? 0);


    /*
    |--------------------------------------------------------------------------
    | Department / Knowledge Data
    |--------------------------------------------------------------------------
    */

    if ($report_scope === 'administrator') {

        $stmt = $pdo->query(
            "SELECT
                k.id,
                k.title,
                k.knowledge_type,
                k.status,
                k.version,
                k.views,
                k.updated_at,

                u.name AS author_name,

                d.name AS department_name

             FROM knowledge k

             INNER JOIN users u
                ON u.id = k.author_id

             LEFT JOIN departments d
                ON d.id = k.department_id

             WHERE k.status <> 'Archived'
             ORDER BY
                d.name,
                k.updated_at DESC"
        );

    } else {

        $stmt = $pdo->prepare(
            "SELECT
                k.id,
                k.title,
                k.knowledge_type,
                k.status,
                k.version,
                k.views,
                k.updated_at,

                u.name AS author_name,

                d.name AS department_name

             FROM knowledge k

             INNER JOIN users u
                ON u.id = k.author_id

             LEFT JOIN departments d
                ON d.id = k.department_id

             WHERE k.department_id = :department_id
             AND k.status <> 'Archived'
             
             ORDER BY
                k.updated_at DESC"
        );

        $stmt->execute([
            'department_id' => $_SESSION['department_id']
        ]);
    }

    $knowledge_list = $stmt->fetchAll();

} catch (PDOException $e) {

    $total = 0;
    $published = 0;
    $pending = 0;
    $rejected = 0;

    $knowledge_list = [];
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        Knowledge Report | <?= htmlspecialchars(COMPANY_NAME) ?>
    </title>

    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/bootstrap.min.css">

    <style>
    body {
        font-family: Arial, sans-serif;
        color: #172033;
        background: #ffffff;
        font-size: 12px;
    }

    .report-container {
        max-width: 1100px;
        margin: 30px auto;
        padding: 0 20px;
    }

    .report-header {
        padding-bottom: 18px;
        margin-bottom: 20px;
        border-bottom: 2px solid #172033;
    }

    .report-header h1 {
        margin: 0 0 5px;
        font-size: 24px;
        font-weight: 700;
    }

    .report-header p {
        margin: 2px 0;
        color: #5f6b7a;
    }

    .report-meta {
        margin-top: 12px;
        color: #5f6b7a;
        font-size: 11px;
    }

    .summary-grid {
        display: grid;
        grid-template-columns:
            repeat(4, 1fr);
        gap: 10px;
        margin-bottom: 25px;
    }

    .summary-box {
        padding: 15px;

        border: 1px solid #dfe4ea;
        border-radius: 8px;
    }

    .summary-box span {
        display: block;
        margin-bottom: 4px;
        color: #5f6b7a;
        font-size: 10px;
    }

    .summary-box strong {
        font-size: 22px;
    }

    .report-section {
        margin-top: 25px;
    }

    .report-section h2 {
        padding-bottom: 7px;
        margin-bottom: 10px;

        border-bottom: 1px solid #dfe4ea;

        font-size: 15px;
    }

    .report-table {
        width: 100%;
        border-collapse: collapse;
    }

    .report-table th,
    .report-table td {
        padding: 8px;
        border: 1px solid #dfe4ea;
        text-align: left;
    }

    .report-table th {
        background: #f5f7fa;
        font-size: 10px;
        text-transform: uppercase;
    }

    .report-table td {
        font-size: 10px;
    }

    .status {
        display: inline-block;
        padding: 3px 7px;
        border-radius: 4px;

        font-size: 9px;
        font-weight: 600;
    }

    .status-published {
        background: #e8f6ed;
        color: #157347;
    }

    .status-pending {
        background: #fff6dc;
        color: #966f00;
    }

    .status-rejected {
        background: #fdeaea;
        color: #b02a37;
    }

    .report-footer {
        margin-top: 30px;
        padding-top: 12px;

        border-top: 1px solid #dfe4ea;

        color: #7c8795;
        font-size: 9px;
    }

    .print-actions {
        display: flex;
        justify-content: flex-end;
        gap: 8px;
        margin-bottom: 20px;
    }

    @media print {

        @page {
            size: A4 landscape;
            margin: 12mm;
        }

        body {
            font-size: 10px;
        }

        .report-container {
            max-width: none;
            margin: 0;
            padding: 0;
        }

        .print-actions {
            display: none !important;
        }

        .summary-grid {
            break-inside: avoid;
        }

        .report-section {
            break-inside: auto;
        }

        .report-table {
            page-break-inside: auto;
        }

        tr {
            page-break-inside: avoid;
        }

    }
    </style>

</head>

<body>

    <div class="report-container">

        <div class="print-actions">

            <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
                Print / Save PDF
            </button>

            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.close()">
                Close
            </button>

        </div>


        <header class="report-header">

            <h1>
                Knowledge Management Report
            </h1>

            <p>
                <?= htmlspecialchars(COMPANY_NAME) ?>
            </p>

            <p>
                Novatec Knowledge Hub
            </p>

            <div class="report-meta">

                Report Scope:
                <strong>
                    <?= $report_scope === 'administrator'
                    ? 'All Departments'
                    : 'Department' ?>
                </strong>

                &nbsp; | &nbsp;

                Generated:
                <strong>
                    <?= date('d F Y H:i') ?>
                </strong>

            </div>

        </header>


        <section class="summary-grid">

            <div class="summary-box">

                <span>
                    Total Knowledge
                </span>

                <strong>
                    <?= number_format($total) ?>
                </strong>

            </div>

            <div class="summary-box">

                <span>
                    Published
                </span>

                <strong>
                    <?= number_format($published) ?>
                </strong>

            </div>

            <div class="summary-box">

                <span>
                    Pending
                </span>

                <strong>
                    <?= number_format($pending) ?>
                </strong>

            </div>

            <div class="summary-box">

                <span>
                    Rejected
                </span>

                <strong>
                    <?= number_format($rejected) ?>
                </strong>

            </div>

        </section>


        <section class="report-section">

            <h2>
                Knowledge List
            </h2>

            <?php if (!empty($knowledge_list)): ?>

            <table class="report-table">

                <thead>

                    <tr>

                        <th>No.</th>
                        <th>Knowledge</th>
                        <th>Type</th>
                        <th>Department</th>
                        <th>Author</th>
                        <th>Status</th>
                        <th>Version</th>
                        <th>Views</th>
                        <th>Updated</th>

                    </tr>

                </thead>

                <tbody>

                    <?php foreach (
                        $knowledge_list
                        as $index => $knowledge
                    ): ?>

                    <?php

                        $status_class = match (
                            $knowledge['status']
                        ) {

                            'Published'
                                => 'status-published',

                            'Pending'
                                => 'status-pending',

                            'Rejected'
                                => 'status-rejected',

                            default
                                => ''
                        };

                        ?>

                    <tr>

                        <td>
                            <?= $index + 1 ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                    $knowledge['title']
                                ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                    $knowledge['knowledge_type']
                                ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                    $knowledge['department_name'] ?? '-'
                                ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                    $knowledge['author_name']
                                ) ?>
                        </td>

                        <td>

                            <span class="status <?= $status_class ?>">
                                <?= htmlspecialchars(
                                        $knowledge['status']
                                    ) ?>
                            </span>

                        </td>

                        <td>
                            v<?= htmlspecialchars(
                                    $knowledge['version']
                                ) ?>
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

                    </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

            <?php else: ?>

            <p>
                No knowledge data available.
            </p>

            <?php endif; ?>

        </section>


        <footer class="report-footer">

            Generated by
            <?= htmlspecialchars(APP_NAME) ?>

            ·

            <?= date('Y') ?>

            ·

            <?= htmlspecialchars(COMPANY_NAME) ?>

        </footer>

    </div>

</body>

</html>