<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$page_title = 'Knowledge Base';

$search = trim($_GET['q'] ?? '');
$department = (int) ($_GET['department'] ?? 0);
$knowledge_type = trim($_GET['type'] ?? '');
$sort = $_GET['sort'] ?? 'latest';
$view = $_GET['view'] ?? 'grid';

$allowed_types = [
    'SOP',
    'Troubleshooting',
    'Best Practice',
    'Tutorial',
    'Training',
    'Policy'
];

if (!in_array($knowledge_type, $allowed_types, true)) {
    $knowledge_type = '';
}

$allowed_sort = [
    'latest',
    'most_viewed',
    'highest_rated'
];

if (!in_array($sort, $allowed_sort, true)) {
    $sort = 'latest';
}

if (!in_array($view, ['grid', 'list'], true)) {
    $view = 'grid';
}

$page = max(1, (int) ($_GET['page'] ?? 1));
$per_page = 9;
$offset = ($page - 1) * $per_page;

$where = [
    "k.status = 'Published'"
];

$params = [];

/*
|--------------------------------------------------------------------------
| Search
|--------------------------------------------------------------------------
*/

if ($search !== '') {

    $where[] = "(
        k.title LIKE :search_title
        OR k.content LIKE :search_content
        OR k.description LIKE :search_description
        OR k.problem LIKE :search_problem
        OR k.solution LIKE :search_solution
        OR d.name LIKE :search_department
        OR c.name LIKE :search_category
        OR u.name LIKE :search_author
        OR EXISTS (
            SELECT 1
            FROM knowledge_tags kt_search
            INNER JOIN tags t_search
                ON t_search.id = kt_search.tag_id
            WHERE kt_search.knowledge_id = k.id
            AND t_search.name LIKE :search_tag
        )
    )";

    $search_value = '%' . $search . '%';

    $params['search_title'] = $search_value;
    $params['search_content'] = $search_value;
    $params['search_description'] = $search_value;
    $params['search_problem'] = $search_value;
    $params['search_solution'] = $search_value;
    $params['search_department'] = $search_value;
    $params['search_category'] = $search_value;
    $params['search_author'] = $search_value;
    $params['search_tag'] = $search_value;
}

/*
|--------------------------------------------------------------------------
| Department Filter
|--------------------------------------------------------------------------
*/

if ($department > 0) {

    $where[] = "k.department_id = :department";

    $params['department'] = $department;
}

/*
|--------------------------------------------------------------------------
| Knowledge Type Filter
|--------------------------------------------------------------------------
*/

if ($knowledge_type !== '') {

    $where[] = "k.knowledge_type = :knowledge_type";

    $params['knowledge_type'] = $knowledge_type;
}

$where_sql = implode(' AND ', $where);

/*
|--------------------------------------------------------------------------
| Sorting
|--------------------------------------------------------------------------
*/

switch ($sort) {

    case 'most_viewed':
        $order_sql = 'k.views DESC, k.updated_at DESC';
        break;

    case 'highest_rated':
        $order_sql = 'average_rating DESC, rating_count DESC, k.updated_at DESC';
        break;

    default:
        $order_sql = 'k.updated_at DESC';
        break;
}

try {

    /*
    |--------------------------------------------------------------------------
    | Total Results
    |--------------------------------------------------------------------------
    */

    $count_sql = "
        SELECT COUNT(*)
        FROM knowledge k

        INNER JOIN users u
            ON u.id = k.author_id

        LEFT JOIN departments d
            ON d.id = k.department_id

        LEFT JOIN categories c
            ON c.id = k.category_id

        WHERE {$where_sql}
    ";

    $count_stmt = $pdo->prepare($count_sql);
    $count_stmt->execute($params);

    $total_results = (int) $count_stmt->fetchColumn();

    $total_pages = max(
        1,
        (int) ceil($total_results / $per_page)
    );

    if ($page > $total_pages) {
        $page = $total_pages;
        $offset = ($page - 1) * $per_page;
    }


    /*
    |--------------------------------------------------------------------------
    | Knowledge List
    |--------------------------------------------------------------------------
    */

    $sql = "
        SELECT
            k.id,
            k.title,
            k.description,
            k.knowledge_type,
            k.version,
            k.views,
            k.updated_at,

            u.name AS author_name,

            d.name AS department_name,

            c.name AS category_name,

            COALESCE(AVG(r.rating), 0) AS average_rating,

            COUNT(r.id) AS rating_count

        FROM knowledge k

        INNER JOIN users u
            ON u.id = k.author_id

        LEFT JOIN departments d
            ON d.id = k.department_id

        LEFT JOIN categories c
            ON c.id = k.category_id

        LEFT JOIN ratings r
            ON r.knowledge_id = k.id

        WHERE {$where_sql}

        GROUP BY
            k.id,
            k.title,
            k.description,
            k.knowledge_type,
            k.version,
            k.views,
            k.updated_at,
            u.name,
            d.name,
            c.name

        ORDER BY {$order_sql}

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

    $knowledge_list = $stmt->fetchAll();


    /*
    |--------------------------------------------------------------------------
    | Departments
    |--------------------------------------------------------------------------
    */

    $department_stmt = $pdo->query(
        "SELECT id, name
         FROM departments
         ORDER BY name"
    );

    $departments = $department_stmt->fetchAll();


} catch (PDOException $e) {

    $knowledge_list = [];
    $departments = [];
    $total_results = 0;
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

                        <span>Knowledge Base</span>
                    </div>

                    <h1 class="page-title">
                        Knowledge Base
                    </h1>

                    <p class="page-subtitle">
                        Discover SOPs, troubleshooting guides,
                        best practices, tutorials, and training knowledge.
                    </p>
                </div>

                <div>
                    <a
                        href="<?= BASE_URL ?>/knowledge/create.php"
                        class="btn btn-primary"
                    >
                        <i class="bi bi-plus-lg me-1"></i>
                        Add Knowledge
                    </a>
                </div>

            </div>


            <!-- =================================================
                 SEARCH & FILTER
            ================================================== -->

            <div class="card mb-4">

                <div class="card-body p-3">

                    <form
                        method="GET"
                        action="<?= BASE_URL ?>/knowledge/index.php"
                    >

                        <div class="row g-2">

                            <div class="col-lg-5">

                                <div class="search-box">

                                    <i class="bi bi-search"></i>

                                    <input
                                        type="search"
                                        name="q"
                                        class="form-control"
                                        value="<?= htmlspecialchars($search) ?>"
                                        placeholder="Search knowledge, SOP, troubleshooting..."
                                    >

                                </div>

                            </div>

                            <div class="col-md-4 col-lg-2">

                                <select
                                    name="department"
                                    class="form-select"
                                >

                                    <option value="0">
                                        All Departments
                                    </option>

                                    <?php foreach ($departments as $item): ?>

                                        <option
                                            value="<?= (int) $item['id'] ?>"
                                            <?= $department === (int) $item['id'] ? 'selected' : '' ?>
                                        >
                                            <?= htmlspecialchars($item['name']) ?>
                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>

                            <div class="col-md-4 col-lg-2">

                                <select
                                    name="type"
                                    class="form-select"
                                >

                                    <option value="">
                                        All Types
                                    </option>

                                    <?php foreach ($allowed_types as $type): ?>

                                        <option
                                            value="<?= htmlspecialchars($type) ?>"
                                            <?= $knowledge_type === $type ? 'selected' : '' ?>
                                        >
                                            <?= htmlspecialchars($type) ?>
                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>

                            <div class="col-md-4 col-lg-2">

                                <select
                                    name="sort"
                                    class="form-select"
                                >

                                    <option
                                        value="latest"
                                        <?= $sort === 'latest' ? 'selected' : '' ?>
                                    >
                                        Latest
                                    </option>

                                    <option
                                        value="most_viewed"
                                        <?= $sort === 'most_viewed' ? 'selected' : '' ?>
                                    >
                                        Most Viewed
                                    </option>

                                    <option
                                        value="highest_rated"
                                        <?= $sort === 'highest_rated' ? 'selected' : '' ?>
                                    >
                                        Highest Rated
                                    </option>

                                </select>

                            </div>

                            <div class="col-lg-1 d-grid">

                                <button
                                    type="submit"
                                    class="btn btn-primary"
                                    title="Search"
                                >
                                    <i class="bi bi-search"></i>
                                </button>

                            </div>

                        </div>

                    </form>

                </div>

            </div>


            <!-- =================================================
                 RESULT TOOLBAR
            ================================================== -->

            <div class="d-flex justify-content-between align-items-center mb-3">

                <div class="text-secondary-custom fs-12">

                    <?php if ($search !== ''): ?>

                        <strong>
                            <?= number_format($total_results) ?>
                        </strong>

                        results found for
                        <strong>
                            "<?= htmlspecialchars($search) ?>"
                        </strong>

                    <?php else: ?>

                        <strong>
                            <?= number_format($total_results) ?>
                        </strong>

                        knowledge articles found.

                    <?php endif; ?>

                </div>

                <div class="btn-group">

                    <a
                        href="?<?= http_build_query(array_merge($_GET, ['view' => 'grid'])) ?>"
                        class="btn btn-sm <?= $view === 'grid' ? 'btn-primary' : 'btn-outline-primary' ?>"
                        title="Grid View"
                    >
                        <i class="bi bi-grid"></i>
                    </a>

                    <a
                        href="?<?= http_build_query(array_merge($_GET, ['view' => 'list'])) ?>"
                        class="btn btn-sm <?= $view === 'list' ? 'btn-primary' : 'btn-outline-primary' ?>"
                        title="List View"
                    >
                        <i class="bi bi-list"></i>
                    </a>

                </div>

            </div>


            <!-- =================================================
                 KNOWLEDGE RESULTS
            ================================================== -->

            <?php if (!empty($knowledge_list)): ?>

                <?php if ($view === 'grid'): ?>

                    <div class="row g-3">

                        <?php foreach ($knowledge_list as $knowledge): ?>

                            <div class="col-md-6 col-xl-4">

                                <article class="knowledge-card card-hover">

                                    <div class="d-flex justify-content-between align-items-center gap-2">

                                        <span class="badge-soft badge-blue-soft">
                                            <?= htmlspecialchars($knowledge['knowledge_type']) ?>
                                        </span>

                                        <span class="text-muted-custom fs-12">
                                            v<?= htmlspecialchars($knowledge['version']) ?>
                                        </span>

                                    </div>

                                    <h3 class="knowledge-title">

                                        <a
                                            href="<?= BASE_URL ?>/knowledge/detail.php?id=<?= (int) $knowledge['id'] ?>"
                                        >
                                            <?= htmlspecialchars($knowledge['title']) ?>
                                        </a>

                                    </h3>

                                    <p class="knowledge-description">
                                        <?= htmlspecialchars($knowledge['description'] ?? '') ?>
                                    </p>

                                    <div class="knowledge-meta">

                                        <span>
                                            <i class="bi bi-person"></i>
                                            <?= htmlspecialchars($knowledge['author_name']) ?>
                                        </span>

                                        <span>
                                            <i class="bi bi-building"></i>
                                            <?= htmlspecialchars($knowledge['department_name'] ?? '-') ?>
                                        </span>

                                    </div>

                                    <div class="knowledge-meta mt-2">

                                        <span>
                                            <i class="bi bi-eye"></i>
                                            <?= number_format((int) $knowledge['views']) ?>
                                        </span>

                                        <span>
                                            <i class="bi bi-star-fill"></i>
                                            <?= number_format((float) $knowledge['average_rating'], 1) ?>
                                        </span>

                                        <span>
                                            <i class="bi bi-calendar3"></i>
                                            <?= date('d M Y', strtotime($knowledge['updated_at'])) ?>
                                        </span>

                                    </div>

                                    <div class="mt-3">

                                        <a
                                            href="<?= BASE_URL ?>/knowledge/detail.php?id=<?= (int) $knowledge['id'] ?>"
                                            class="btn btn-sm btn-outline-primary"
                                        >
                                            Read Knowledge
                                            <i class="bi bi-arrow-right ms-1"></i>
                                        </a>

                                    </div>

                                </article>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="card">

                        <div class="table-responsive">

                            <table class="table align-middle">

                                <thead>

                                    <tr>
                                        <th>Knowledge</th>
                                        <th>Type</th>
                                        <th>Department</th>
                                        <th>Author</th>
                                        <th>Views</th>
                                        <th>Rating</th>
                                        <th>Updated</th>
                                        <th></th>
                                    </tr>

                                </thead>

                                <tbody>

                                    <?php foreach ($knowledge_list as $knowledge): ?>

                                        <tr>

                                            <td>

                                                <a
                                                    href="<?= BASE_URL ?>/knowledge/detail.php?id=<?= (int) $knowledge['id'] ?>"
                                                    class="fw-600"
                                                >
                                                    <?= htmlspecialchars($knowledge['title']) ?>
                                                </a>

                                                <div class="text-muted-custom fs-12">
                                                    v<?= htmlspecialchars($knowledge['version']) ?>
                                                </div>

                                            </td>

                                            <td>
                                                <span class="badge-soft">
                                                    <?= htmlspecialchars($knowledge['knowledge_type']) ?>
                                                </span>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($knowledge['department_name'] ?? '-') ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($knowledge['author_name']) ?>
                                            </td>

                                            <td>
                                                <?= number_format((int) $knowledge['views']) ?>
                                            </td>

                                            <td>
                                                <i class="bi bi-star-fill"></i>
                                                <?= number_format((float) $knowledge['average_rating'], 1) ?>
                                            </td>

                                            <td>
                                                <?= date('d M Y', strtotime($knowledge['updated_at'])) ?>
                                            </td>

                                            <td>

                                                <a
                                                    href="<?= BASE_URL ?>/knowledge/detail.php?id=<?= (int) $knowledge['id'] ?>"
                                                    class="btn btn-sm btn-outline-primary"
                                                >
                                                    View
                                                </a>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                    </div>

                <?php endif; ?>


                <!-- =================================================
                     PAGINATION
                ================================================== -->

                <?php if ($total_pages > 1): ?>

                    <nav class="mt-4" aria-label="Knowledge pagination">

                        <ul class="pagination pagination-sm justify-content-center">

                            <?php

                            $query = $_GET;

                            $query['view'] = $view;

                            ?>

                            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">

                                <?php

                                $query['page'] = $page - 1;

                                ?>

                                <a
                                    class="page-link"
                                    href="?<?= http_build_query($query) ?>"
                                >
                                    <i class="bi bi-chevron-left"></i>
                                </a>

                            </li>


                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>

                                <?php

                                if (
                                    $i !== 1 &&
                                    $i !== $total_pages &&
                                    abs($i - $page) > 2
                                ) {
                                    continue;
                                }

                                $query['page'] = $i;

                                ?>

                                <li class="page-item <?= $page === $i ? 'active' : '' ?>">

                                    <a
                                        class="page-link"
                                        href="?<?= http_build_query($query) ?>"
                                    >
                                        <?= $i ?>
                                    </a>

                                </li>

                            <?php endfor; ?>


                            <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">

                                <?php

                                $query['page'] = $page + 1;

                                ?>

                                <a
                                    class="page-link"
                                    href="?<?= http_build_query($query) ?>"
                                >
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
                            <i class="bi bi-search"></i>
                        </div>

                        <h5>
                            No knowledge found
                        </h5>

                        <p class="mb-3">
                            Try another keyword, department,
                            or knowledge type.
                        </p>

                        <a
                            href="<?= BASE_URL ?>/knowledge/index.php"
                            class="btn btn-sm btn-outline-primary"
                        >
                            Clear Filters
                        </a>

                    </div>

                </div>

            <?php endif; ?>

        </div>

    </main>

</div>

<?php

require_once __DIR__ . '/../includes/footer.php';

?>