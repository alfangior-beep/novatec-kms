<?php

session_start();

require_once __DIR__ . '/../config/config.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/dashboard/index.php');
    exit;
}

$error = $_SESSION['forgot_error'] ?? null;
$success = $_SESSION['forgot_success'] ?? null;

unset(
    $_SESSION['forgot_error'],
    $_SESSION['forgot_success']
);

$page_title = 'Forgot Password';

require_once __DIR__ . '/../includes/header.php';

?>

<div class="auth-page">

    <div class="auth-container">

        <div class="auth-brand">

            <a href="<?= BASE_URL ?>/index.php">

                <span class="brand-icon">
                    <i class="bi bi-book-half"></i>
                </span>

                <span>
                    Novatec Knowledge Hub
                </span>

            </a>

        </div>


        <div class="auth-card">

            <div class="auth-header">

                <div class="auth-icon">
                    <i class="bi bi-key"></i>
                </div>

                <h1>
                    Forgot Password?
                </h1>

                <p>
                    Enter your account email to request a password reset.
                </p>

            </div>


            <?php if ($error): ?>

                <div class="alert alert-danger auth-alert">

                    <i class="bi bi-exclamation-circle me-2"></i>

                    <?= htmlspecialchars($error) ?>

                </div>

            <?php endif; ?>


            <?php if ($success): ?>

                <div class="alert alert-success auth-alert">

                    <i class="bi bi-check-circle me-2"></i>

                    <?= htmlspecialchars($success) ?>

                </div>

            <?php endif; ?>

            <?php if (!empty($_SESSION['dev_reset_url'])): ?>

                <div class="alert alert-warning auth-alert">

                    <strong>
                        Development Reset Link
                    </strong>

                    <div class="mt-2">

                        <a
                            href="<?= htmlspecialchars($_SESSION['dev_reset_url']) ?>"
                            class="text-break"
                        >
                            <?= htmlspecialchars($_SESSION['dev_reset_url']) ?>
                        </a>

                    </div>

                </div>

                <?php unset($_SESSION['dev_reset_url']); ?>

            <?php endif; ?>

            <form
                action="<?= BASE_URL ?>/auth/forgot_password_process.php"
                method="POST"
            >

                <div class="mb-4">

                    <label
                        for="email"
                        class="form-label"
                    >
                        Email
                    </label>

                    <div class="input-icon">

                        <i class="bi bi-envelope"></i>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="form-control"
                            placeholder="Enter your account email"
                            autocomplete="email"
                            required
                        >

                    </div>

                </div>


                <button
                    type="submit"
                    class="btn btn-primary w-100 auth-submit"
                >
                    <i class="bi bi-send me-2"></i>
                    Request Password Reset
                </button>

            </form>

        </div>


        <div class="auth-footer">

            <a href="<?= BASE_URL ?>/login.php">

                <i class="bi bi-arrow-left me-1"></i>

                Back to Sign In

            </a>

        </div>

    </div>

</div>

<?php

require_once __DIR__ . '/../includes/footer.php';

?>