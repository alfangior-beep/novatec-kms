<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>

<nav class="topbar">
    <div class="topbar-left">
        <button type="button" class="btn btn-light sidebar-toggle" id="sidebarToggle" aria-label="Toggle sidebar">
            <i class="bi bi-list"></i>
        </button>

        <a href="<?= BASE_URL ?>/dashboard/index.php" class="topbar-brand">
            <span class="brand-icon">
                <i class="bi bi-book-half"></i>
            </span>

            <span class="brand-text">
                Novatec Knowledge Hub
            </span>
        </a>
    </div>

    <div class="topbar-center">
        <form action="<?= BASE_URL ?>/knowledge/index.php" method="GET" class="global-search">
            <i class="bi bi-search"></i>

            <input type="search" name="q" placeholder="Search knowledge, SOP, troubleshooting..." autocomplete="off">

            <kbd>Ctrl</kbd>
            <kbd>K</kbd>
        </form>
    </div>

    <div class="topbar-right">

        <?php

        require_once __DIR__ . '/../config/database.php';

        $navbar_unread_count = 0;

        if (isset($_SESSION['user_id'])) {

            try {

                $notification_count_stmt = $pdo->prepare(
                    "SELECT COUNT(*)
                    FROM notifications
                    WHERE user_id = :user_id
                    AND is_read = 0"
                );

                $notification_count_stmt->execute([
                    'user_id' => $_SESSION['user_id']
                ]);

                $navbar_unread_count = (int)
                    $notification_count_stmt->fetchColumn();

            } catch (PDOException $e) {

                $navbar_unread_count = 0;
            }
        }

        ?>

        <a href="<?= BASE_URL ?>/notifications/index.php" class="topbar-action" title="Notifications">
            <i class="bi bi-bell"></i>

            <?php if ($navbar_unread_count > 0): ?>

            <span class="notification-badge">
                <?= $navbar_unread_count > 99
                        ? '99+'
                        : $navbar_unread_count ?>
            </span>

            <?php endif; ?>
        </a>

        <div class="dropdown">
            <button class="profile-button dropdown-toggle" type="button" data-bs-toggle="dropdown"
                aria-expanded="false">
                <span class="profile-avatar">
                    <i class="bi bi-person"></i>
                </span>

                <span class="profile-info">
                    <strong>
                        <?= htmlspecialchars($_SESSION['user_name'] ?? 'Guest') ?>
                    </strong>

                    <small>
                        <?= htmlspecialchars(
                            ucfirst($_SESSION['user_role'] ?? 'Guest')
                        ) ?>
                    </small>
                </span>
            </button>

            <ul class="dropdown-menu dropdown-menu-end profile-menu">

                <li>
                    <a class="dropdown-item" href="<?= BASE_URL ?>/profile.php">
                        <i class="bi bi-person-circle"></i>
                        Profile
                    </a>
                </li>

                <li>
                    <a class="dropdown-item" href="<?= BASE_URL ?>/notifications/index.php">
                        <i class="bi bi-bell"></i>
                        Notifications
                    </a>
                </li>

                <li>
                    <hr class="dropdown-divider">
                </li>

                <li>
                    <a class="dropdown-item text-danger" href="<?= BASE_URL ?>/logout.php">
                        <i class="bi bi-box-arrow-right"></i>
                        Sign Out
                    </a>
                </li>

            </ul>
        </div>

    </div>
</nav>