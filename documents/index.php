<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$page_title = 'Documents';

$user_id = (int) $_SESSION['user_id'];

$success = $_SESSION['document_success'] ?? null;

unset($_SESSION['document_success']);

$search = trim($_GET['q'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$per_page = 10;
$offset = ($page - 1) * $per_page;

$where = [];
$params = [];

if ($search !== '') {

    $where[] = "(
        doc.file_name LIKE :file_name
        OR k.title LIKE :knowledge_title
        OR u.name LIKE :uploader
    )";

    $search_value = '%' . $search . '%';

    $params['file_name'] = $search_value;
    $params['knowledge_title'] = $search_value;
    $params['uploader'] = $search_value;
}

$where_sql = '';

if (!empty($where)) {
    $where_sql = 'WHERE ' . implode(' AND ', $where);
}

try {

    /*
    |--------------------------------------------------------------------------
    | Count Documents
    |--------------------------------------------------------------------------
    */

    $count_sql = "
        SELECT COUNT(*)
        FROM documents doc

        LEFT JOIN knowledge k
            ON k.id = doc.knowledge_id

        INNER JOIN users u
            ON u.id = doc.uploaded_by

        {$where_sql}
    ";

    $count_stmt = $pdo->prepare($count_sql);
    $count_stmt->execute($params);

    $total_documents = (int) $count_stmt->fetchColumn();

    $total_pages = max(
        1,
        (int) ceil($total_documents / $per_page)
    );

    if ($page > $total_pages) {
        $page = $total_pages;
        $offset = ($page - 1) * $per_page;
    }


    /*
    |--------------------------------------------------------------------------
    | Documents
    |--------------------------------------------------------------------------
    */

    $sql = "
        SELECT
            doc.id,
            doc.file_name,
            doc.file_path,
            doc.file_size,
            doc.mime_type,
            doc.version,
            doc.created_at,

            k.id AS knowledge_id,
            k.title AS knowledge_title,

            u.name AS uploader_name,

            d.name AS department_name

        FROM documents doc

        LEFT JOIN knowledge k
            ON k.id = doc.knowledge_id

        INNER JOIN users u
            ON u.id = doc.uploaded_by

        LEFT JOIN departments d
            ON d.id = k.department_id

        {$where_sql}

        ORDER BY doc.created_at DESC

        LIMIT :limit OFFSET :offset
    ";

    $stmt = $pdo->prepare($sql);

    foreach ($params as $key => $value) {

        $stmt->bindValue(
            ':' . $key,
            $value,
            PDO::PARAM_STR
        );
    }

    $stmt->bindValue(
        ':limit',
        $per_page,
        PDO::PARAM_INT
    );

    $stmt->bindValue(
        ':offset',
        $offset,
        PDO::PARAM_INT
    );

    $stmt->execute();

    $documents = $stmt->fetchAll();


} catch (PDOException $e) {

    $documents = [];
    $total_documents = 0;
    $total_pages = 1;
    $page = 1;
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

                        <a href="<?= BASE_URL ?>/dashboard/index.php">
                            Dashboard
                        </a>

                        <span class="mx-1">/</span>

                        <span>Documents</span>

                    </div>

                    <h1 class="page-title">
                        Documents
                    </h1>

                    <p class="page-subtitle">
                        Browse documents and files attached to knowledge.
                    </p>

                </div>

                <div>

                    <a href="<?= BASE_URL ?>/documents/upload.php" class="btn btn-primary">
                        <i class="bi bi-cloud-upload me-1"></i>
                        Upload Document
                    </a>

                </div>

            </div>

            <?php if ($success): ?>

            <div class="alert alert-success">

                <i class="bi bi-check-circle me-2"></i>

                <?= htmlspecialchars($success) ?>

            </div>

            <?php endif; ?>

            <!-- =================================================
                 SEARCH
            ================================================== -->

            <div class="card mb-4">

                <div class="card-body p-3">

                    <form method="GET" action="<?= BASE_URL ?>/documents/index.php">

                        <div class="row g-2">

                            <div class="col-md-10">

                                <div class="search-box">

                                    <i class="bi bi-search"></i>

                                    <input type="search" name="q" class="form-control"
                                        value="<?= htmlspecialchars($search) ?>"
                                        placeholder="Search filename, knowledge, or uploader...">

                                </div>

                            </div>

                            <div class="col-md-2 d-grid">

                                <button type="submit" class="btn btn-primary">
                                    Search
                                </button>

                            </div>

                        </div>

                    </form>

                </div>

            </div>


            <div class="d-flex justify-content-between align-items-center mb-3">

                <span class="text-secondary-custom fs-12">

                    <strong>
                        <?= number_format($total_documents) ?>
                    </strong>

                    documents found

                </span>

            </div>


            <!-- =================================================
                 DOCUMENT LIST
            ================================================== -->

            <?php if (!empty($documents)): ?>

            <div class="row g-3">

                <?php foreach ($documents as $document): ?>

                <?php

                        $extension = strtolower(
                            pathinfo(
                                $document['file_name'],
                                PATHINFO_EXTENSION
                            )
                        );

                        $icon = 'bi-file-earmark';

                        switch ($extension) {

                            case 'pdf':
                                $icon = 'bi-file-earmark-pdf';
                                break;

                            case 'doc':
                            case 'docx':
                                $icon = 'bi-file-earmark-word';
                                break;

                            case 'xls':
                            case 'xlsx':
                                $icon = 'bi-file-earmark-excel';
                                break;

                            case 'ppt':
                            case 'pptx':
                                $icon = 'bi-file-earmark-ppt';
                                break;

                            case 'jpg':
                            case 'jpeg':
                            case 'png':
                                $icon = 'bi-file-earmark-image';
                                break;
                        }

                        ?>

                <div class="col-md-6 col-xl-4">

                    <div class="document-card">

                        <div class="document-card-header">

                            <div class="document-large-icon">
                                <i class="bi <?= $icon ?>"></i>
                            </div>

                            <div>

                                <span class="badge-soft">
                                    <?= strtoupper(
                                                htmlspecialchars(
                                                    $extension
                                                )
                                            ) ?>
                                </span>

                            </div>

                        </div>


                        <h5 class="document-card-title">

                            <?= htmlspecialchars(
                                        $document['file_name']
                                    ) ?>

                        </h5>


                        <?php if (
                                    !empty($document['knowledge_title'])
                                ): ?>

                        <a href="<?= BASE_URL ?>/knowledge/detail.php?id=<?= (int) $document['knowledge_id'] ?>"
                            class="document-related">

                            <i class="bi bi-journal-text"></i>

                            <?= htmlspecialchars(
                                            $document['knowledge_title']
                                        ) ?>

                        </a>

                        <?php else: ?>

                        <span class="document-related">
                            <i class="bi bi-journal-x"></i>
                            No related knowledge
                        </span>

                        <?php endif; ?>


                        <div class="document-card-meta">

                            <span>
                                <i class="bi bi-person"></i>
                                <?= htmlspecialchars(
                                            $document['uploader_name']
                                        ) ?>
                            </span>

                            <span>
                                <i class="bi bi-building"></i>
                                <?= htmlspecialchars(
                                            $document['department_name'] ?? '-'
                                        ) ?>
                            </span>

                            <span>
                                <i class="bi bi-hdd"></i>
                                <?= number_format(
                                            $document['file_size'] / 1024,
                                            1
                                        ) ?>
                                KB
                            </span>

                        </div>


                        <div class="document-card-footer">

                            <span class="text-muted-custom fs-12">
                                v<?= htmlspecialchars(
                                            $document['version']
                                        ) ?>

                                ·

                                <?= date(
                                            'd M Y',
                                            strtotime(
                                                $document['created_at']
                                            )
                                        ) ?>
                            </span>


                            <a href="<?= BASE_URL ?>/documents/download.php?id=<?= (int) $document['id'] ?>"
                                class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-download"></i>
                                Download
                            </a>

                        </div>

                    </div>

                </div>

                <?php endforeach; ?>

            </div>


            <!-- =================================================
                     PAGINATION
                ================================================== -->

            <?php if ($total_pages > 1): ?>

            <?php

                    $query = $_GET;

                    ?>

            <nav class="mt-4">

                <ul class="pagination pagination-sm justify-content-center">

                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">

                        <?php
                                $query['page'] = $page - 1;
                                ?>

                        <a class="page-link" href="?<?= http_build_query($query) ?>">
                            <i class="bi bi-chevron-left"></i>
                        </a>

                    </li>


                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>

                    <?php
                                $query['page'] = $i;
                                ?>

                    <li class="page-item <?= $page === $i ? 'active' : '' ?>">

                        <a class="page-link" href="?<?= http_build_query($query) ?>">
                            <?= $i ?>
                        </a>

                    </li>

                    <?php endfor; ?>


                    <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">

                        <?php
                                $query['page'] = $page + 1;
                                ?>

                        <a class="page-link" href="?<?= http_build_query($query) ?>">
                            <i class="bi bi-chevron-right"></i>
                        </a>

                    </li>

                </ul>

            </nav>

            <?php endif; ?>

            <?php else: ?>

            <div class="card">

                <div class="empty-state">

                    <div class="empty-state-icon">
                        <i class="bi bi-folder-x"></i>
                    </div>

                    <h5>
                        No documents found
                    </h5>

                    <p class="mb-3">
                        No documents match your search.
                    </p>

                    <?php if ($search !== ''): ?>

                    <a href="<?= BASE_URL ?>/documents/index.php" class="btn btn-sm btn-outline-primary">
                        Clear Search
                    </a>

                    <?php endif; ?>

                </div>

            </div>

            <?php endif; ?>

        </div>

    </main>

</div>

<?php

require_once __DIR__ . '/../includes/footer.php';

?>