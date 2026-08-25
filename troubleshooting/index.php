<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$page_title = 'Troubleshooting Center';

$machine = trim($_GET['machine'] ?? '');
$problem = trim($_GET['problem'] ?? '');

$results = [];
$searched = ($machine !== '' || $problem !== '');

$machines = [];
$problems = [];

try {

    /*
    |--------------------------------------------------------------------------
    | Machine / Department Options
    |--------------------------------------------------------------------------
    */

    $machine_stmt = $pdo->query(
        "SELECT DISTINCT
            d.id,
            d.name
         FROM departments d

         INNER JOIN knowledge k
            ON k.department_id = d.id

         WHERE k.status = 'Published'

         ORDER BY d.name"
    );

    $machines = $machine_stmt->fetchAll();


    /*
    |--------------------------------------------------------------------------
    | Problem / Knowledge Types
    |--------------------------------------------------------------------------
    */

    $problem_stmt = $pdo->query(
        "SELECT DISTINCT knowledge_type
         FROM knowledge

         WHERE status = 'Published'
         AND knowledge_type = 'Troubleshooting'

         ORDER BY knowledge_type"
    );

    $problems = $problem_stmt->fetchAll();


    /*
    |--------------------------------------------------------------------------
    | Search Troubleshooting
    |--------------------------------------------------------------------------
    */

    if ($searched) {

        $where = [
            "k.status = 'Published'",
            "k.knowledge_type = 'Troubleshooting'"
        ];

        $params = [];

        if ($machine !== '') {

            $where[] = "(
                d.name LIKE :machine
                OR k.title LIKE :machine_title
                OR k.content LIKE :machine_content
                OR k.description LIKE :machine_description
            )";

            $machine_value = '%' . $machine . '%';

            $params['machine'] = $machine_value;
            $params['machine_title'] = $machine_value;
            $params['machine_content'] = $machine_value;
            $params['machine_description'] = $machine_value;
        }

        if ($problem !== '') {

            $where[] = "(
                k.title LIKE :problem_title
                OR k.problem LIKE :problem_text
                OR k.solution LIKE :problem_solution
                OR k.content LIKE :problem_content
            )";

            $problem_value = '%' . $problem . '%';

            $params['problem_title'] = $problem_value;
            $params['problem_text'] = $problem_value;
            $params['problem_solution'] = $problem_value;
            $params['problem_content'] = $problem_value;
        }

        $where_sql = implode(' AND ', $where);

        $sql = "
            SELECT
                k.id,
                k.title,
                k.description,
                k.problem,
                k.solution,
                k.content,
                k.knowledge_type,
                k.version,
                k.views,
                k.updated_at,

                d.name AS department_name

            FROM knowledge k

            LEFT JOIN departments d
                ON d.id = k.department_id

            WHERE {$where_sql}

            ORDER BY k.views DESC, k.updated_at DESC

            LIMIT 10
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        $results = $stmt->fetchAll();
    }

} catch (PDOException $e) {

    $machines = [];
    $problems = [];
    $results = [];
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

                        <span>Troubleshooting</span>

                    </div>

                    <h1 class="page-title">
                        Troubleshooting Center
                    </h1>

                    <p class="page-subtitle">
                        Find manufacturing troubleshooting knowledge
                        and recommended solutions.
                    </p>

                </div>

            </div>


            <!-- =================================================
                 SEARCH PANEL
            ================================================== -->

            <div class="troubleshooting-search-card">

                <div class="troubleshooting-search-header">

                    <div class="troubleshooting-search-icon">
                        <i class="bi bi-tools"></i>
                    </div>

                    <div>

                        <h5>
                            Find a Solution
                        </h5>

                        <p>
                            Describe the machine or problem you are experiencing.
                        </p>

                    </div>

                </div>


                <form
                    method="GET"
                    action="<?= BASE_URL ?>/troubleshooting/index.php"
                >

                    <div class="row g-3">

                        <div class="col-lg-6">

                            <label
                                for="machine"
                                class="form-label"
                            >
                                Machine / Area
                            </label>

                            <input
                                type="text"
                                id="machine"
                                name="machine"
                                class="form-control"
                                value="<?= htmlspecialchars($machine) ?>"
                                placeholder="Example: SMT Machine, Production..."
                            >

                        </div>


                        <div class="col-lg-6">

                            <label
                                for="problem"
                                class="form-label"
                            >
                                Problem
                            </label>

                            <input
                                type="text"
                                id="problem"
                                name="problem"
                                class="form-control"
                                value="<?= htmlspecialchars($problem) ?>"
                                placeholder="Example: Abnormal Vibration..."
                            >

                        </div>


                        <div class="col-12">

                            <div class="d-flex flex-wrap gap-2">

                                <button
                                    type="submit"
                                    class="btn btn-primary"
                                >
                                    <i class="bi bi-search me-1"></i>
                                    Find Solution
                                </button>

                                <?php if ($searched): ?>

                                    <a
                                        href="<?= BASE_URL ?>/troubleshooting/index.php"
                                        class="btn btn-outline-primary"
                                    >
                                        Clear
                                    </a>

                                <?php endif; ?>

                            </div>

                        </div>

                    </div>

                </form>

            </div>


            <!-- =================================================
                 RESULTS
            ================================================== -->

            <?php if ($searched): ?>

                <div class="d-flex justify-content-between align-items-center mt-4 mb-3">

                    <div>

                        <h5 class="fw-600 mb-1">
                            Troubleshooting Results
                        </h5>

                        <p class="text-secondary-custom fs-12 mb-0">

                            <strong>
                                <?= number_format(count($results)) ?>
                            </strong>

                            matching solution(s) found.

                        </p>

                    </div>

                </div>


                <?php if (!empty($results)): ?>

                    <div class="row g-3">

                        <?php foreach ($results as $result): ?>

                            <div class="col-lg-6">

                                <article class="troubleshooting-result-card">

                                    <div class="d-flex justify-content-between gap-2 mb-3">

                                        <span class="badge-soft badge-danger-soft">
                                            Troubleshooting
                                        </span>

                                        <span class="text-muted-custom fs-12">
                                            v<?= htmlspecialchars(
                                                $result['version']
                                            ) ?>
                                        </span>

                                    </div>


                                    <h3>
                                        <?= htmlspecialchars(
                                            $result['title']
                                        ) ?>
                                    </h3>


                                    <p class="troubleshooting-result-description">
                                        <?= htmlspecialchars(
                                            $result['description'] ?? ''
                                        ) ?>
                                    </p>


                                    <div class="troubleshooting-block">

                                        <div class="troubleshooting-block-title">
                                            <i class="bi bi-exclamation-triangle"></i>
                                            Possible Problem
                                        </div>

                                        <p>
                                            <?= nl2br(
                                                htmlspecialchars(
                                                    $result['problem'] ?? ''
                                                )
                                            ) ?>
                                        </p>

                                    </div>


                                    <div class="troubleshooting-block solution">

                                        <div class="troubleshooting-block-title">
                                            <i class="bi bi-check-circle"></i>
                                            Recommended Action
                                        </div>

                                        <p>
                                            <?= nl2br(
                                                htmlspecialchars(
                                                    $result['solution'] ?? ''
                                                )
                                            ) ?>
                                        </p>

                                    </div>


                                    <div class="troubleshooting-result-meta">

                                        <span>
                                            <i class="bi bi-building"></i>
                                            <?= htmlspecialchars(
                                                $result['department_name'] ?? '-'
                                            ) ?>
                                        </span>

                                        <span>
                                            <i class="bi bi-eye"></i>
                                            <?= number_format(
                                                (int) $result['views']
                                            ) ?>
                                        </span>

                                        <span>
                                            <i class="bi bi-calendar3"></i>
                                            <?= date(
                                                'd M Y',
                                                strtotime(
                                                    $result['updated_at']
                                                )
                                            ) ?>
                                        </span>

                                    </div>


                                    <div class="mt-3">

                                        <a
                                            href="<?= BASE_URL ?>/knowledge/detail.php?id=<?= (int) $result['id'] ?>"
                                            class="btn btn-sm btn-outline-primary"
                                        >
                                            Read Full Knowledge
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
                                <i class="bi bi-search"></i>
                            </div>

                            <h5>
                                No troubleshooting solution found
                            </h5>

                            <p class="mb-3">
                                Try another machine or problem keyword.
                            </p>

                            <a
                                href="<?= BASE_URL ?>/knowledge/index.php?type=Troubleshooting"
                                class="btn btn-sm btn-outline-primary"
                            >
                                Browse Troubleshooting Knowledge
                            </a>

                        </div>

                    </div>

                <?php endif; ?>

            <?php else: ?>

                <!-- =================================================
                     INITIAL STATE
                ================================================== -->

                <div class="row g-4 mt-1">

                    <div class="col-lg-8">

                        <div class="card h-100">

                            <div class="card-body p-4">

                                <div class="d-flex align-items-start gap-3">

                                    <div class="troubleshooting-tip-icon">
                                        <i class="bi bi-lightbulb"></i>
                                    </div>

                                    <div>

                                        <h5 class="fw-600 mb-2">
                                            How to use Troubleshooting Center
                                        </h5>

                                        <p class="text-secondary-custom fs-12 mb-3">
                                            Enter the machine, area, or problem
                                            you are experiencing. The system will
                                            search published troubleshooting knowledge.
                                        </p>

                                        <div class="troubleshooting-example">

                                            <span>
                                                Machine
                                            </span>

                                            <strong>
                                                SMT Machine
                                            </strong>

                                            <i class="bi bi-arrow-right"></i>

                                            <span>
                                                Problem
                                            </span>

                                            <strong>
                                                Abnormal Vibration
                                            </strong>

                                        </div>

                                    </div>

                                </div>

                            </div>

                        </div>

                    </div>


                    <div class="col-lg-4">

                        <div class="card h-100">

                            <div class="card-body p-4">

                                <h6 class="fw-600 mb-3">
                                    Quick Access
                                </h6>

                                <div class="d-flex flex-column gap-2">

                                    <a
                                        href="<?= BASE_URL ?>/knowledge/index.php?type=Troubleshooting"
                                        class="quick-troubleshooting-link"
                                    >
                                        <i class="bi bi-tools"></i>
                                        All Troubleshooting
                                        <i class="bi bi-chevron-right ms-auto"></i>
                                    </a>

                                    <a
                                        href="<?= BASE_URL ?>/knowledge/index.php?type=SOP"
                                        class="quick-troubleshooting-link"
                                    >
                                        <i class="bi bi-journal-text"></i>
                                        SOP
                                        <i class="bi bi-chevron-right ms-auto"></i>
                                    </a>

                                </div>

                            </div>

                        </div>

                    </div>

                </div>

            <?php endif; ?>

        </div>

    </main>

</div>

<?php

require_once __DIR__ . '/../includes/footer.php';

?>