<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$page_title = 'Notifications';

$user_id = (int) $_SESSION['user_id'];

try {

    $stmt = $pdo->prepare(
        "SELECT
            id,
            message,
            is_read,
            created_at
         FROM notifications
         WHERE user_id = :user_id
         ORDER BY created_at DESC
         LIMIT 50"
    );

    $stmt->execute([
        'user_id' => $user_id
    ]);

    $notifications = $stmt->fetchAll();


    $unread_stmt = $pdo->prepare(
        "SELECT COUNT(*)
         FROM notifications
         WHERE user_id = :user_id
         AND is_read = 0"
    );

    $unread_stmt->execute([
        'user_id' => $user_id
    ]);

    $unread_count = (int) $unread_stmt->fetchColumn();

} catch (PDOException $e) {

    $notifications = [];
    $unread_count = 0;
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

                        <span>Notifications</span>

                    </div>

                    <h1 class="page-title">
                        Notifications
                    </h1>

                    <p class="page-subtitle">
                        Updates and activity related to your knowledge.
                    </p>

                </div>


                <div class="notification-header-actions">

                    <?php if ($unread_count > 0): ?>

                    <form action="<?= BASE_URL ?>/notifications/mark_all_read.php" method="POST">

                        <button type="submit" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-check2-all me-1"></i>
                            Mark All as Read
                        </button>

                    </form>

                    <?php endif; ?>


                    <?php if (!empty($notifications)): ?>

                    <form action="<?= BASE_URL ?>/notifications/delete_all.php" method="POST"
                        onsubmit="return confirm('Hapus semua notifikasi Anda? Tindakan ini tidak dapat dibatalkan.');">

                        <button type="submit" class="btn btn-sm btn-outline-danger">
                            <i class="bi bi-trash3 me-1"></i>
                            Delete All
                        </button>

                    </form>

                    <?php endif; ?>

                </div>

            </div>


            <!-- =================================================
                 SUMMARY
            ================================================== -->

            <?php if (!empty($notifications)): ?>

            <div class="notification-toolbar">

                <div class="text-secondary-custom fs-12">

                    <strong>
                        <?= number_format(count($notifications)) ?>
                    </strong>

                    notification

                    <?php if ($unread_count > 0): ?>

                    ·

                    <strong>
                        <?= number_format($unread_count) ?>
                    </strong>

                    unread

                    <?php endif; ?>

                </div>

            </div>

            <?php endif; ?>


            <!-- =================================================
                 NOTIFICATION LIST
            ================================================== -->

            <?php if (!empty($notifications)): ?>

            <div class="notification-list">

                <?php foreach ($notifications as $notification): ?>

                <div class="notification-card <?= !(int) $notification['is_read'] ? 'unread' : '' ?>">

                    <div class="notification-icon">

                        <?php if ((int) $notification['is_read']): ?>

                        <i class="bi bi-bell"></i>

                        <?php else: ?>

                        <i class="bi bi-bell-fill"></i>

                        <?php endif; ?>

                    </div>


                    <div class="notification-content">

                        <p>
                            <?= htmlspecialchars(
                                        $notification['message']
                                    ) ?>
                        </p>

                        <small>

                            <i class="bi bi-clock me-1"></i>

                            <?= date(
                                        'd M Y H:i',
                                        strtotime(
                                            $notification['created_at']
                                        )
                                    ) ?>

                            <?php if (!(int) $notification['is_read']): ?>

                            <span class="notification-unread-label">
                                Unread
                            </span>

                            <?php endif; ?>

                        </small>

                    </div>


                    <div class="notification-action">

                        <?php if (!(int) $notification['is_read']): ?>

                        <form action="<?= BASE_URL ?>/notifications/mark_read.php" method="POST">

                            <input type="hidden" name="notification_id" value="<?= (int) $notification['id'] ?>">

                            <button type="submit" class="notification-action-button" title="Mark as read">
                                <i class="bi bi-check2"></i>
                            </button>

                        </form>

                        <?php endif; ?>


                        <form action="<?= BASE_URL ?>/notifications/delete.php" method="POST"
                            onsubmit="return confirm('Hapus notifikasi ini?');">

                            <input type="hidden" name="notification_id" value="<?= (int) $notification['id'] ?>">

                            <button type="submit" class="notification-action-button notification-delete"
                                title="Delete notification">
                                <i class="bi bi-trash3"></i>
                            </button>

                        </form>

                    </div>

                </div>

                <?php endforeach; ?>

            </div>

            <?php else: ?>

            <div class="card">

                <div class="empty-state">

                    <div class="empty-state-icon">
                        <i class="bi bi-bell-slash"></i>
                    </div>

                    <h5>
                        No notifications
                    </h5>

                    <p>
                        You're all caught up.
                    </p>

                </div>

            </div>

            <?php endif; ?>

        </div>

    </main>

</div>

<?php

require_once __DIR__ . '/../includes/footer.php';

?>