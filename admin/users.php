<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SESSION['user_role'] !== 'administrator') {
    http_response_code(403);
    exit('Access denied.');
}

$page_title = 'User Management';

$search = trim($_GET['q'] ?? '');

$success = $_SESSION['user_success'] ?? null;
$error = $_SESSION['user_error'] ?? null;

unset(
    $_SESSION['user_success'],
    $_SESSION['user_error']
);

$where = '';
$params = [];

if ($search !== '') {

    $where = "
        WHERE
            u.name LIKE :name
            OR u.email LIKE :email
            OR d.name LIKE :department
            OR u.role LIKE :role
    ";

    $search_value = '%' . $search . '%';

    $params = [
        'name' => $search_value,
        'email' => $search_value,
        'department' => $search_value,
        'role' => $search_value
    ];
}

try {

    $stmt = $pdo->prepare(
        "SELECT
            u.id,
            u.name,
            u.email,
            u.role,
            u.status,
            u.created_at,
            u.updated_at,

            d.name AS department_name

         FROM users u

         LEFT JOIN departments d
            ON d.id = u.department_id

         {$where}

         ORDER BY u.created_at DESC"
    );

    $stmt->execute($params);

    $users = $stmt->fetchAll();


    $department_stmt = $pdo->query(
        "SELECT id, name
         FROM departments
         ORDER BY name"
    );

    $departments = $department_stmt->fetchAll();

} catch (PDOException $e) {

    $users = [];
    $departments = [];

    $error = 'Tidak dapat mengambil data user.';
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

                        <span>User Management</span>

                    </div>

                    <h1 class="page-title">
                        User Management
                    </h1>

                    <p class="page-subtitle">
                        Manage users, roles, departments, and account status.
                    </p>

                </div>

                <div>

                    <button
                        type="button"
                        class="btn btn-primary"
                        data-bs-toggle="modal"
                        data-bs-target="#userModal"
                        onclick="prepareAddUser()"
                    >
                        <i class="bi bi-person-plus me-1"></i>
                        Add User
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


            <!-- SEARCH -->

            <div class="card mb-4">

                <div class="card-body p-3">

                    <form
                        method="GET"
                        action="<?= BASE_URL ?>/admin/users.php"
                    >

                        <div class="row g-2">

                            <div class="col-md-10">

                                <div class="search-box">

                                    <i class="bi bi-search"></i>

                                    <input
                                        type="search"
                                        name="q"
                                        class="form-control"
                                        value="<?= htmlspecialchars($search) ?>"
                                        placeholder="Search name, email, role, or department..."
                                    >

                                </div>

                            </div>

                            <div class="col-md-2 d-grid">

                                <button
                                    type="submit"
                                    class="btn btn-primary"
                                >
                                    Search
                                </button>

                            </div>

                        </div>

                    </form>

                </div>

            </div>


            <!-- TABLE -->

            <div class="card">

                <div class="card-header bg-white border-0 pt-4 px-4">

                    <h5 class="mb-1 fw-600">
                        Users
                    </h5>

                    <p class="mb-0 text-secondary-custom fs-12">
                        <?= number_format(count($users)) ?>
                        user(s) found.
                    </p>

                </div>

                <div class="card-body px-4 pb-4">

                    <?php if (!empty($users)): ?>

                        <div class="table-responsive">

                            <table class="table align-middle">

                                <thead>

                                    <tr>

                                        <th>User</th>
                                        <th>Department</th>
                                        <th>Role</th>
                                        <th>Status</th>
                                        <th>Created</th>
                                        <th>Action</th>

                                    </tr>

                                </thead>

                                <tbody>

                                    <?php foreach ($users as $user): ?>

                                        <tr>

                                            <td>

                                                <div class="d-flex align-items-center gap-2">

                                                    <div class="admin-user-avatar">
                                                        <i class="bi bi-person"></i>
                                                    </div>

                                                    <div>

                                                        <div class="fw-600">
                                                            <?= htmlspecialchars(
                                                                $user['name']
                                                            ) ?>
                                                        </div>

                                                        <div class="text-muted-custom fs-12">
                                                            <?= htmlspecialchars(
                                                                $user['email']
                                                            ) ?>
                                                        </div>

                                                    </div>

                                                </div>

                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $user['department_name'] ?? '-'
                                                ) ?>
                                            </td>

                                            <td>

                                                <?php

                                                $role_class =
                                                    match ($user['role']) {
                                                        'administrator'
                                                            => 'badge-danger-soft',

                                                        'manager'
                                                            => 'badge-warning-soft',

                                                        default
                                                            => 'badge-blue-soft'
                                                    };

                                                ?>

                                                <span
                                                    class="badge-soft <?= $role_class ?>"
                                                >
                                                    <?= htmlspecialchars(
                                                        ucfirst(
                                                            $user['role']
                                                        )
                                                    ) ?>
                                                </span>

                                            </td>

                                            <td>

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

                                            </td>

                                            <td>

                                                <?= date(
                                                    'd M Y',
                                                    strtotime(
                                                        $user['created_at']
                                                    )
                                                ) ?>

                                            </td>

                                            <td>

                                                <div class="d-flex gap-1">

                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-outline-primary"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#userModal"
                                                        onclick='prepareEditUser(<?= json_encode($user) ?>)'
                                                        title="Edit"
                                                    >
                                                        <i class="bi bi-pencil"></i>
                                                    </button>


                                                    <form
                                                        action="<?= BASE_URL ?>/admin/user_process.php"
                                                        method="POST"
                                                        class="d-inline"
                                                    >

                                                        <input
                                                            type="hidden"
                                                            name="action"
                                                            value="toggle_status"
                                                        >

                                                        <input
                                                            type="hidden"
                                                            name="user_id"
                                                            value="<?= (int) $user['id'] ?>"
                                                        >

                                                        <button
                                                            type="submit"
                                                            class="btn btn-sm btn-outline-<?= $user['status'] === 'active'
                                                                ? 'danger'
                                                                : 'success' ?>"
                                                            title="<?= $user['status'] === 'active'
                                                                ? 'Deactivate'
                                                                : 'Activate' ?>"
                                                        >
                                                            <i class="bi bi-<?= $user['status'] === 'active'
                                                                ? 'person-x'
                                                                : 'person-check' ?>"></i>
                                                        </button>

                                                    </form>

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
                                <i class="bi bi-people"></i>
                            </div>

                            <h5>
                                No users found
                            </h5>

                            <p>
                                Try another search or add a new user.
                            </p>

                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </main>

</div>


<!-- =========================================================
     USER MODAL
========================================================= -->

<div
    class="modal fade"
    id="userModal"
    tabindex="-1"
    aria-hidden="true"
>

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content">

            <div class="modal-header">

                <h5
                    class="modal-title"
                    id="userModalTitle"
                >
                    Add User
                </h5>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                ></button>

            </div>


            <form
                action="<?= BASE_URL ?>/admin/user_process.php"
                method="POST"
                id="userForm"
            >

                <div class="modal-body">

                    <input
                        type="hidden"
                        name="action"
                        id="userAction"
                        value="create"
                    >

                    <input
                        type="hidden"
                        name="user_id"
                        id="userId"
                        value=""
                    >


                    <div class="mb-3">

                        <label
                            for="userName"
                            class="form-label"
                        >
                            Name
                        </label>

                        <input
                            type="text"
                            id="userName"
                            name="name"
                            class="form-control"
                            maxlength="100"
                            required
                        >

                    </div>


                    <div class="mb-3">

                        <label
                            for="userEmail"
                            class="form-label"
                        >
                            Email
                        </label>

                        <input
                            type="email"
                            id="userEmail"
                            name="email"
                            class="form-control"
                            maxlength="150"
                            required
                        >

                    </div>


                    <div
                        class="mb-3"
                        id="passwordGroup"
                    >

                        <label
                            for="userPassword"
                            class="form-label"
                        >
                            Password
                        </label>

                        <input
                            type="password"
                            id="userPassword"
                            name="password"
                            class="form-control"
                            minlength="6"
                        >

                        <div class="form-text">
                            Minimum 6 characters.
                        </div>

                    </div>


                    <div class="row g-3">

                        <div class="col-md-6">

                            <label
                                for="userRole"
                                class="form-label"
                            >
                                Role
                            </label>

                            <select
                                id="userRole"
                                name="role"
                                class="form-select"
                                required
                            >

                                <option value="employee">
                                    Employee
                                </option>

                                <option value="manager">
                                    Manager
                                </option>

                                <option value="administrator">
                                    Administrator
                                </option>

                            </select>

                        </div>


                        <div class="col-md-6">

                            <label
                                for="userDepartment"
                                class="form-label"
                            >
                                Department
                            </label>

                            <select
                                id="userDepartment"
                                name="department_id"
                                class="form-select"
                                required
                            >

                                <option value="">
                                    Select Department
                                </option>

                                <?php foreach ($departments as $department): ?>

                                    <option
                                        value="<?= (int) $department['id'] ?>"
                                    >
                                        <?= htmlspecialchars(
                                            $department['name']
                                        ) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                    </div>

                </div>


                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn btn-outline-primary"
                        data-bs-dismiss="modal"
                    >
                        Cancel
                    </button>

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        <i class="bi bi-save me-1"></i>
                        Save User
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


<script>

function prepareAddUser() {

    document.getElementById('userModalTitle').textContent =
        'Add User';

    document.getElementById('userAction').value =
        'create';

    document.getElementById('userId').value =
        '';

    document.getElementById('userName').value =
        '';

    document.getElementById('userEmail').value =
        '';

    document.getElementById('userPassword').value =
        '';

    document.getElementById('userPassword').required =
        true;

    document.getElementById('passwordGroup').style.display =
        'block';

    document.getElementById('userRole').value =
        'employee';

    document.getElementById('userDepartment').value =
        '';

}


function prepareEditUser(user) {

    document.getElementById('userModalTitle').textContent =
        'Edit User';

    document.getElementById('userAction').value =
        'update';

    document.getElementById('userId').value =
        user.id;

    document.getElementById('userName').value =
        user.name;

    document.getElementById('userEmail').value =
        user.email;

    document.getElementById('userPassword').value =
        '';

    document.getElementById('userPassword').required =
        false;

    document.getElementById('passwordGroup').style.display =
        'block';

    document.getElementById('userRole').value =
        user.role;

    document.getElementById('userDepartment').value =
        user.department_id ?? '';

}

</script>

<?php

require_once __DIR__ . '/../includes/footer.php';

?>