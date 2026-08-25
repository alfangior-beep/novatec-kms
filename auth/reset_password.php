<?php

session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

$token = trim($_GET['token'] ?? '');

if ($token === '') {
    header(
        'Location: ' .
        BASE_URL .
        '/login.php'
    );
    exit;
}

$token_hash = hash(
    'sha256',
    $token
);

try {

    $stmt = $pdo->prepare(
        "SELECT
            pr.id,
            pr.user_id,
            u.email

         FROM password_resets pr

         INNER JOIN users u
            ON u.id = pr.user_id

         WHERE pr.token_hash = :token_hash
         AND pr.used_at IS NULL
         AND pr.expires_at > NOW()

         LIMIT 1"
    );

    $stmt->execute([
        'token_hash' => $token_hash
    ]);

    $reset = $stmt->fetch();

    if (!$reset) {
        $error = 'Reset link tidak valid atau sudah kedaluwarsa.';
    }

} catch (PDOException $e) {

    $reset = null;
    $error = 'Reset link tidak dapat diproses.';
}

$page_title = 'Reset Password';

$error = $_SESSION['forgot_error'] ?? ($error ?? null);

unset($_SESSION['forgot_error']);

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
                    <i class="bi bi-shield-lock"></i>
                </div>

                <h1>
                    Reset Password
                </h1>

                <p>
                    Create a new password for your account.
                </p>

            </div>


            <?php if (!empty($error)): ?>

            <div class="alert alert-danger auth-alert">

                <i class="bi bi-exclamation-circle me-2"></i>

                <?= htmlspecialchars($error) ?>

            </div>

            <?php else: ?>

            <form action="<?= BASE_URL ?>/auth/reset_password_process.php" method="POST">

                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">


                <div class="mb-3">

                    <label class="form-label">
                        New Password
                    </label>

                    <input type="password" name="new_password" class="form-control" minlength="6"
                        autocomplete="new-password" required>

                </div>


                <div class="mb-4">

                    <label class="form-label">
                        Confirm New Password
                    </label>

                    <input type="password" name="confirm_password" class="form-control" minlength="6"
                        autocomplete="new-password" required>

                </div>


                <button type="submit" class="btn btn-primary w-100 auth-submit">
                    <i class="bi bi-check2-circle me-2"></i>
                    Reset Password
                </button>

            </form>

            <?php endif; ?>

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