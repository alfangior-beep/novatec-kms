<?php

session_start();

require_once __DIR__ . '/config/config.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/dashboard/index.php');
    exit;
}

$error = $_SESSION['login_error'] ?? null;
$old_email = $_SESSION['login_email'] ?? '';

unset(
    $_SESSION['login_error'],
    $_SESSION['login_email']
);

$page_title = 'Sign In';

require_once __DIR__ . '/includes/header.php';

?>

<div class="auth-page">

    <div class="auth-container">

        <!-- =================================================
             BRAND
        ================================================== -->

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


        <!-- =================================================
             TWO COLUMN AUTH CARD
        ================================================== -->

        <div class="auth-grid">

            <!-- =================================================
                 LOGIN COLUMN
            ================================================== -->

            <div class="auth-card login-card">

                <div class="auth-header">

                    <div class="auth-icon">
                        <i class="bi bi-person-lock"></i>
                    </div>

                    <h1>
                        Welcome back
                    </h1>

                    <p>
                        Sign in to access Novatec Knowledge Hub.
                    </p>

                </div>


                <?php if ($error): ?>

                    <div class="alert alert-danger auth-alert">

                        <i class="bi bi-exclamation-circle me-2"></i>

                        <?= htmlspecialchars($error) ?>

                    </div>

                <?php endif; ?>


                <form
                    action="<?= BASE_URL ?>/auth/login_process.php"
                    method="POST"
                    id="loginForm"
                >

                    <!-- Email -->

                    <div class="mb-3">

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
                                placeholder="Enter your email"
                                value="<?= htmlspecialchars($old_email) ?>"
                                autocomplete="email"
                                required
                            >

                        </div>

                    </div>


                    <!-- Password -->

                    <div class="mb-3">

                        <div class="d-flex justify-content-between align-items-center">

                            <label
                                for="password"
                                class="form-label"
                            >
                                Password
                            </label>

                            <a
                                href="<?= BASE_URL ?>/auth/forgot_password.php"
                                class="forgot-link"
                            >
                                Forgot Password?
                            </a>

                        </div>


                        <div class="input-icon password-input">

                            <i class="bi bi-lock"></i>

                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="form-control"
                                placeholder="Enter your password"
                                autocomplete="current-password"
                                required
                            >

                            <button
                                type="button"
                                class="password-toggle"
                                id="passwordToggle"
                                aria-label="Show password"
                            >
                                <i class="bi bi-eye"></i>
                            </button>

                        </div>

                    </div>


                    <!-- Remember -->

                    <div class="form-check mb-4">

                        <input
                            class="form-check-input"
                            type="checkbox"
                            id="remember"
                            name="remember"
                            value="1"
                        >

                        <label
                            class="form-check-label"
                            for="remember"
                        >
                            Remember me
                        </label>

                    </div>


                    <!-- Submit -->

                    <button
                        type="submit"
                        class="btn btn-primary w-100 auth-submit"
                        id="loginButton"
                    >

                        <span class="button-text">
                            Sign In
                        </span>

                        <span
                            class="spinner-border spinner-border-sm d-none"
                            id="loginSpinner"
                            role="status"
                            aria-hidden="true"
                        ></span>

                    </button>

                </form>

            </div>


            <!-- =================================================
                 DEMO ACCOUNT COLUMN
            ================================================== -->

            <div class="auth-card demo-card">

                <div class="demo-card-header">

                    <div class="demo-card-icon">
                        <i class="bi bi-info-circle"></i>
                    </div>

                    <div>

                        <h2>
                            Demo Accounts
                        </h2>

                        <p>
                            Use these accounts to explore different
                            system roles.
                        </p>

                    </div>

                </div>


                <div class="demo-account-list">

                    <!-- Administrator -->

                    <div class="demo-account-item">

                        <div class="demo-role-icon administrator">
                            <i class="bi bi-shield-check"></i>
                        </div>

                        <div class="demo-account-details">

                            <strong>
                                Administrator
                            </strong>

                            <small>
                                Full system access
                            </small>

                            <code>
                                admin@novatec.local
                            </code>

                        </div>

                    </div>


                    <!-- Manager -->

                    <div class="demo-account-item">

                        <div class="demo-role-icon manager">
                            <i class="bi bi-person-check"></i>
                        </div>

                        <div class="demo-account-details">

                            <strong>
                                Manager
                            </strong>

                            <small>
                                Department approval access
                            </small>

                            <code>
                                budi@novatec.local
                            </code>

                        </div>

                    </div>


                    <!-- Employee -->

                    <div class="demo-account-item">

                        <div class="demo-role-icon employee">
                            <i class="bi bi-person"></i>
                        </div>

                        <div class="demo-account-details">

                            <strong>
                                Employee
                            </strong>

                            <small>
                                Knowledge submission access
                            </small>

                            <code>
                                andi@novatec.local
                            </code>

                        </div>

                    </div>

                </div>


                <!-- Password -->

                <div class="demo-password-box">

                    <i class="bi bi-key"></i>

                    <div>

                        <strong>
                            Demo Password
                        </strong>

                        <code>
                            password
                        </code>

                    </div>

                </div>


                <!-- Forgot Password Info -->

                <div class="demo-reset-box">

                    <div class="demo-reset-icon">
                        <i class="bi bi-shield-lock"></i>
                    </div>

                    <div>

                        <strong>
                            Forgot Password
                        </strong>

                        <p>
                            Untuk fitur Forgot Password,
                            gunakan email lokal Novatec yang
                            terdaftar di sistem.
                        </p>

                        <code>
                            admin@novatec.local
                        </code>

                    </div>

                </div>

            </div>

        </div>


        <!-- =================================================
             FOOTER
        ================================================== -->

        <div class="auth-footer">

            <a href="<?= BASE_URL ?>/index.php">

                <i class="bi bi-arrow-left me-1"></i>

                Back to Knowledge Hub

            </a>

            <span>•</span>

            <a href="mailto:<?= htmlspecialchars(CONTACT_EMAIL) ?>">
                Contact Support
            </a>

        </div>

    </div>

</div>


<script>

document.addEventListener('DOMContentLoaded', function () {

    const password =
        document.getElementById('password');

    const passwordToggle =
        document.getElementById('passwordToggle');


    if (password && passwordToggle) {

        passwordToggle.addEventListener(
            'click',
            function () {

                const icon =
                    this.querySelector('i');

                if (password.type === 'password') {

                    password.type = 'text';

                    icon.classList.remove(
                        'bi-eye'
                    );

                    icon.classList.add(
                        'bi-eye-slash'
                    );

                    this.setAttribute(
                        'aria-label',
                        'Hide password'
                    );

                } else {

                    password.type = 'password';

                    icon.classList.remove(
                        'bi-eye-slash'
                    );

                    icon.classList.add(
                        'bi-eye'
                    );

                    this.setAttribute(
                        'aria-label',
                        'Show password'
                    );
                }

            }
        );

    }


    const form =
        document.getElementById('loginForm');

    const button =
        document.getElementById('loginButton');

    const spinner =
        document.getElementById('loginSpinner');

    const buttonText =
        button?.querySelector('.button-text');


    if (form && button) {

        form.addEventListener(
            'submit',
            function () {

                button.disabled = true;

                if (spinner) {
                    spinner.classList.remove(
                        'd-none'
                    );
                }

                if (buttonText) {
                    buttonText.textContent =
                        'Signing in...';
                }

            }
        );

    }

});

</script>

<?php

require_once __DIR__ . '/includes/footer.php';

?>