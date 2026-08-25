<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SESSION['user_role'] !== 'administrator') {
    http_response_code(403);
    exit('Access denied.');
}

$page_title = 'Category Management';

$success = $_SESSION['category_success'] ?? null;
$error = $_SESSION['category_error'] ?? null;

unset(
    $_SESSION['category_success'],
    $_SESSION['category_error']
);

try {

    $stmt = $pdo->query(
        "SELECT
            c.id,
            c.name,
            c.icon,
            c.department_id,

            d.name AS department_name,

            COUNT(k.id) AS knowledge_count

         FROM categories c

         LEFT JOIN departments d
            ON d.id = c.department_id

         LEFT JOIN knowledge k
            ON k.category_id = c.id

         GROUP BY
            c.id,
            c.name,
            c.icon,
            c.department_id,
            d.name

         ORDER BY c.name"
    );

    $categories = $stmt->fetchAll();


    $department_stmt = $pdo->query(
        "SELECT id, name
         FROM departments
         ORDER BY name"
    );

    $departments = $department_stmt->fetchAll();

} catch (PDOException $e) {

    $categories = [];
    $departments = [];

    $error = 'Tidak dapat mengambil data kategori.';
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

                        <span>Categories</span>

                    </div>

                    <h1 class="page-title">
                        Category Management
                    </h1>

                    <p class="page-subtitle">
                        Manage knowledge categories and their departments.
                    </p>

                </div>

                <div>

                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#categoryModal"
                        onclick="prepareAddCategory()">
                        <i class="bi bi-plus-lg me-1"></i>
                        Add Category
                    </button>

                </div>

            </div>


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


            <div class="row g-3">

                <?php if (!empty($categories)): ?>

                <?php foreach ($categories as $category): ?>

                <div class="col-md-6 col-xl-4">

                    <div class="category-card">

                        <div class="category-card-header">

                            <div class="category-icon-preview">

                                <i class="bi <?= htmlspecialchars(
                                            $category['icon'] ?: 'bi-folder'
                                        ) ?>"></i>

                            </div>

                            <div class="dropdown">

                                <button class="btn btn-sm btn-light" type="button" data-bs-toggle="dropdown"
                                    aria-expanded="false">
                                    <i class="bi bi-three-dots"></i>
                                </button>

                                <ul class="dropdown-menu dropdown-menu-end">

                                    <li>

                                        <button type="button" class="dropdown-item" data-bs-toggle="modal"
                                            data-bs-target="#categoryModal"
                                            onclick='prepareEditCategory(<?= json_encode($category) ?>)'>
                                            <i class="bi bi-pencil me-2"></i>
                                            Edit
                                        </button>

                                    </li>

                                    <li>
                                        <hr class="dropdown-divider">
                                    </li>

                                    <li>

                                        <form action="<?= BASE_URL ?>/admin/category_process.php" method="POST"
                                            onsubmit="return confirm('Hapus kategori ini?');">

                                            <input type="hidden" name="action" value="delete">

                                            <input type="hidden" name="category_id"
                                                value="<?= (int) $category['id'] ?>">

                                            <button type="submit" class="dropdown-item text-danger">
                                                <i class="bi bi-trash3 me-2"></i>
                                                Delete
                                            </button>

                                        </form>

                                    </li>

                                </ul>

                            </div>

                        </div>


                        <h5>
                            <?= htmlspecialchars(
                                        $category['name']
                                    ) ?>
                        </h5>


                        <div class="category-meta">

                            <span>
                                <i class="bi bi-building"></i>

                                <?= htmlspecialchars(
                                            $category['department_name'] ?? 'All Departments'
                                        ) ?>

                            </span>

                            <span>
                                <i class="bi bi-journal-text"></i>

                                <?= number_format(
                                            (int) $category['knowledge_count']
                                        ) ?>

                                knowledge

                            </span>

                        </div>


                        <div class="category-card-footer">

                            <span class="text-muted-custom fs-12">
                                <?= htmlspecialchars(
                                            $category['icon'] ?: 'bi-folder'
                                        ) ?>
                            </span>

                            <span class="badge-soft">
                                Category
                            </span>

                        </div>

                    </div>

                </div>

                <?php endforeach; ?>

                <?php else: ?>

                <div class="col-12">

                    <div class="card">

                        <div class="empty-state">

                            <div class="empty-state-icon">
                                <i class="bi bi-tags"></i>
                            </div>

                            <h5>
                                No categories found
                            </h5>

                            <p class="mb-3">
                                Create your first knowledge category.
                            </p>

                            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal"
                                data-bs-target="#categoryModal" onclick="prepareAddCategory()">
                                <i class="bi bi-plus-lg me-1"></i>
                                Add Category
                            </button>

                        </div>

                    </div>

                </div>

                <?php endif; ?>

            </div>

        </div>

    </main>

</div>


<!-- =========================================================
     CATEGORY MODAL
========================================================= -->

<div class="modal fade" id="categoryModal" tabindex="-1" aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content">

            <div class="modal-header">

                <h5 class="modal-title" id="categoryModalTitle">
                    Add Category
                </h5>

                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>

            </div>


            <form action="<?= BASE_URL ?>/admin/category_process.php" method="POST">

                <div class="modal-body">

                    <input type="hidden" name="action" id="categoryAction" value="create">

                    <input type="hidden" name="category_id" id="categoryId" value="">


                    <div class="mb-3">

                        <label for="categoryName" class="form-label">
                            Category Name
                        </label>

                        <input type="text" id="categoryName" name="name" class="form-control" maxlength="100"
                            placeholder="Example: Production" required>

                    </div>


                    <div class="mb-3">

                        <label for="categoryIcon" class="form-label">
                            Bootstrap Icon
                        </label>

                        <input type="text" id="categoryIcon" name="icon" class="form-control" maxlength="100"
                            placeholder="bi-cpu" required>

                        <div class="form-text">
                            Contoh ikon yang sering digunakan:
                            <br>

                            <code>bi-cpu</code> — Computer / Production
                            <br>

                            <code>bi-gear</code> — Engineering / Settings
                            <br>

                            <code>bi-tools</code> — Maintenance / Tools
                            <br>

                            <code>bi-people</code> — Human Resources / Users
                            <br>

                            <code>bi-check2-circle</code> — Quality / Approval
                            <br>

                            <code>bi-pc-display</code> — Information Technology
                            <br>

                            <code>bi-shield-check</code> — Safety / Security
                            <br>

                            <code>bi-folder</code> — Documents / General
                            <br>

                            Lihat ikon lainnya di
                            <a href="https://icons.getbootstrap.com/" target="_blank" rel="noopener noreferrer">
                                Bootstrap Icons
                            </a>
                        </div>

                    </div>


                    <div class="mb-3">

                        <label for="categoryDepartment" class="form-label">
                            Department
                        </label>

                        <select id="categoryDepartment" name="department_id" class="form-select">

                            <option value="">
                                All Departments
                            </option>

                            <?php foreach ($departments as $department): ?>

                            <option value="<?= (int) $department['id'] ?>">
                                <?= htmlspecialchars(
                                        $department['name']
                                    ) ?>
                            </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div class="category-icon-live-preview">

                        <span>
                            Preview:
                        </span>

                        <i id="categoryIconPreview" class="bi bi-folder"></i>

                    </div>

                </div>


                <div class="modal-footer">

                    <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">
                        Cancel
                    </button>

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i>
                        Save Category
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


<script>
function prepareAddCategory() {

    document.getElementById('categoryModalTitle').textContent =
        'Add Category';

    document.getElementById('categoryAction').value =
        'create';

    document.getElementById('categoryId').value =
        '';

    document.getElementById('categoryName').value =
        '';

    document.getElementById('categoryIcon').value =
        'bi-folder';

    document.getElementById('categoryDepartment').value =
        '';

    updateCategoryIconPreview();

}


function prepareEditCategory(category) {

    document.getElementById('categoryModalTitle').textContent =
        'Edit Category';

    document.getElementById('categoryAction').value =
        'update';

    document.getElementById('categoryId').value =
        category.id;

    document.getElementById('categoryName').value =
        category.name;

    document.getElementById('categoryIcon').value =
        category.icon || 'bi-folder';

    document.getElementById('categoryDepartment').value =
        category.department_id || '';

    updateCategoryIconPreview();

}


function updateCategoryIconPreview() {

    const iconInput =
        document.getElementById('categoryIcon');

    const preview =
        document.getElementById('categoryIconPreview');

    const iconClass =
        iconInput.value.trim() || 'bi-folder';

    preview.className =
        'bi ' + iconClass;

}


document.addEventListener(
    'DOMContentLoaded',
    function() {

        const iconInput =
            document.getElementById('categoryIcon');

        if (iconInput) {

            iconInput.addEventListener(
                'input',
                updateCategoryIconPreview
            );

        }

    }
);
</script>

<?php

require_once __DIR__ . '/../includes/footer.php';

?>