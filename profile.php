<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/config/database.php';

$page_title = 'My Profile';

$user_id = (int) $_SESSION['user_id'];

$success = $_SESSION['profile_success'] ?? null;
$error = $_SESSION['profile_error'] ?? null;

unset(
    $_SESSION['profile_success'],
    $_SESSION['profile_error']
);

try {

    $stmt = $pdo->prepare(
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

         WHERE u.id = :id

         LIMIT 1"
    );

    $stmt->execute([
        'id' => $user_id
    ]);

    $user = $stmt->fetch();

    if (!$user) {
        session_destroy();

        header(
            'Location: ' .
            BASE_URL .
            '/login.php'
        );

        exit;
    }

} catch (PDOException $e) {

    $user = null;
    $error = 'Data profile tidak dapat dimuat.';
}

require_once __DIR__ . '/includes/header.php';

?>

<div class="app-layout">

    <?php require_once __DIR__ . '/includes/navbar.php'; ?>
    <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-wrapper">

        <div class="main-content">

            <div class="page-header">

                <div>

                    <div class="breadcrumb mb-2">

                        <a href="<?= BASE_URL ?>/dashboard/index.php">
                            Dashboard
                        </a>

                        <span class="mx-1">/</span>

                        <span>Profile</span>

                    </div>

                    <h1 class="page-title">
                        My Profile
                    </h1>

                    <p class="page-subtitle">
                        View your account information and update your profile.
                    </p>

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


            <?php if ($user): ?>

                <div class="row g-4">


                    <!-- PROFILE CARD -->

                    <div class="col-lg-4">

                        <div class="card profile-card">

                            <div class="card-body text-center p-4">

                                <div class="profile-large-avatar">
                                    <i class="bi bi-person"></i>
                                </div>

                                <h4>
                                    <?= htmlspecialchars(
                                        $user['name']
                                    ) ?>
                                </h4>

                                <p class="text-secondary-custom mb-3">
                                    <?= htmlspecialchars(
                                        $user['email']
                                    ) ?>
                                </p>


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

                                <div class="d-flex justify-content-center gap-2 flex-wrap">

                                    <span
                                        class="badge-soft <?= $role_class ?>"
                                    >
                                        <?= htmlspecialchars(
                                            ucfirst(
                                                $user['role']
                                            )
                                        ) ?>
                                    </span>

                                    <span class="badge-soft badge-success-soft">
                                        <?= htmlspecialchars(
                                            ucfirst(
                                                $user['status']
                                            )
                                        ) ?>
                                    </span>

                                </div>


                                <div class="profile-info-list mt-4">

                                    <div>

                                        <span>
                                            Department
                                        </span>

                                        <strong>
                                            <?= htmlspecialchars(
                                                $user['department_name'] ?? '-'
                                            ) ?>
                                        </strong>

                                    </div>


                                    <div>

                                        <span>
                                            Member Since
                                        </span>

                                        <strong>
                                            <?= date(
                                                'd M Y',
                                                strtotime(
                                                    $user['created_at']
                                                )
                                            ) ?>
                                        </strong>

                                    </div>

                                </div>

                            </div>

                        </div>

                    </div>


                    <!-- ACCOUNT SETTINGS -->

                    <div class="col-lg-8">

                        <div class="card">

                            <div class="card-header bg-white border-0 pt-4 px-4">

                                <h5 class="fw-600 mb-1">
                                    Account Settings
                                </h5>

                                <p class="text-secondary-custom fs-12 mb-0">
                                    Update your name, email, or password.
                                </p>

                            </div>

                            <div class="card-body px-4 pb-4">

                                <form
                                    action="<?= BASE_URL ?>/profile_update.php"
                                    method="POST"
                                >

                                    <div class="mb-3">

                                        <label
                                            for="name"
                                            class="form-label"
                                        >
                                            Name
                                        </label>

                                        <input
                                            type="text"
                                            id="name"
                                            name="name"
                                            class="form-control"
                                            maxlength="100"
                                            value="<?= htmlspecialchars(
                                                $user['name']
                                            ) ?>"
                                            required
                                        >

                                    </div>


                                    <div class="mb-3">

                                        <label
                                            for="email"
                                            class="form-label"
                                        >
                                            Email
                                        </label>

                                        <input
                                            type="email"
                                            id="email"
                                            name="email"
                                            class="form-control"
                                            maxlength="150"
                                            value="<?= htmlspecialchars(
                                                $user['email']
                                            ) ?>"
                                            required
                                        >

                                    </div>


                                    <hr class="my-4">


                                    <h6 class="fw-600 mb-1">
                                        Change Password
                                    </h6>

                                    <p class="text-secondary-custom fs-12 mb-3">
                                        Leave blank if you do not want to change
                                        your password.
                                    </p>


                                    <div class="mb-3">

                                        <label
                                            for="current_password"
                                            class="form-label"
                                        >
                                            Current Password
                                        </label>

                                        <input
                                            type="password"
                                            id="current_password"
                                            name="current_password"
                                            class="form-control"
                                            autocomplete="current-password"
                                        >

                                    </div>


                                    <div class="mb-3">

                                        <label
                                            for="new_password"
                                            class="form-label"
                                        >
                                            New Password
                                        </label>

                                        <input
                                            type="password"
                                            id="new_password"
                                            name="new_password"
                                            class="form-control"
                                            minlength="6"
                                            autocomplete="new-password"
                                        >

                                    </div>


                                    <div class="mb-4">

                                        <label
                                            for="confirm_password"
                                            class="form-label"
                                        >
                                            Confirm New Password
                                        </label>

                                        <input
                                            type="password"
                                            id="confirm_password"
                                            name="confirm_password"
                                            class="form-control"
                                            minlength="6"
                                            autocomplete="new-password"
                                        >

                                    </div>


                                    <button
                                        type="submit"
                                        class="btn btn-primary"
                                    >
                                        <i class="bi bi-save me-1"></i>
                                        Save Changes
                                    </button>

                                </form>

                            </div>

                        </div>

                    </div>

                </div>

            <?php endif; ?>

        </div>

    </main>

</div>

<?php

require_once __DIR__ . '/includes/footer.php';

?>