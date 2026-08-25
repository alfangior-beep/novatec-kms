<?php
$current_path = $_SERVER['REQUEST_URI'];
?>

<aside class="sidebar" id="sidebar">

    <div class="sidebar-header">
        <a href="<?= BASE_URL ?>/dashboard/index.php" class="sidebar-logo">
            <span class="brand-icon">
                <i class="bi bi-book-half"></i>
            </span>

            <span class="brand-text">
                Novatec
            </span>
        </a>
    </div>

    <div class="sidebar-content">

        <div class="sidebar-section">
            <div class="sidebar-section-title">
                Workspace
            </div>

            <a href="<?= BASE_URL ?>/dashboard/index.php"
                class="sidebar-link <?= str_contains($current_path, '/dashboard/') ? 'active' : '' ?>">
                <i class="bi bi-grid-1x2-fill"></i>
                <span>Dashboard</span>
            </a>

            <a href="<?= BASE_URL ?>/knowledge/index.php"
                class="sidebar-link <?= str_contains($current_path, '/knowledge/') ? 'active' : '' ?>">
                <i class="bi bi-journal-text"></i>
                <span>Knowledge</span>
            </a>

            <a href="<?= BASE_URL ?>/documents/index.php"
                class="sidebar-link <?= str_contains($current_path, '/documents/') ? 'active' : '' ?>">
                <i class="bi bi-folder2-open"></i>
                <span>Documents</span>
            </a>

            <a href="<?= BASE_URL ?>/troubleshooting/index.php"
                class="sidebar-link <?= str_contains($current_path, '/troubleshooting/') ? 'active' : '' ?>">
                <i class="bi bi-tools"></i>
                <span>Troubleshooting</span>
            </a>

            <a href="<?= BASE_URL ?>/training/index.php"
                class="sidebar-link <?= str_contains($current_path, '/training/') ? 'active' : '' ?>">
                <i class="bi bi-mortarboard"></i>
                <span>Training</span>
            </a>

            <a href="<?= BASE_URL ?>/knowledge/my-knowledge.php"
                class="sidebar-link <?= str_contains($current_path, 'my-knowledge') ? 'active' : '' ?>">
                <i class="bi bi-file-earmark-person"></i>
                <span>My Knowledge</span>
            </a>
        </div>

        <div class="sidebar-section">
            <div class="sidebar-section-title">
                Departments
            </div>

            <a href="<?= BASE_URL ?>/knowledge/index.php?department=1" class="sidebar-link">
                <i class="bi bi-cpu"></i>
                <span>Production</span>
            </a>

            <a href="<?= BASE_URL ?>/knowledge/index.php?department=2" class="sidebar-link">
                <i class="bi bi-gear"></i>
                <span>Engineering</span>
            </a>

            <a href="<?= BASE_URL ?>/knowledge/index.php?department=3" class="sidebar-link">
                <i class="bi bi-tools"></i>
                <span>Maintenance</span>
            </a>

            <a href="<?= BASE_URL ?>/knowledge/index.php?department=4" class="sidebar-link">
                <i class="bi bi-check2-circle"></i>
                <span>Quality Control</span>
            </a>

            <a href="<?= BASE_URL ?>/knowledge/index.php?department=5" class="sidebar-link">
                <i class="bi bi-people"></i>
                <span>Human Resources</span>
            </a>

            <a href="<?= BASE_URL ?>/knowledge/index.php?department=6" class="sidebar-link">
                <i class="bi bi-pc-display"></i>
                <span>Information Technology</span>
            </a>
        </div>

        <?php if (
            isset($_SESSION['user_role']) &&
            in_array($_SESSION['user_role'], ['manager', 'administrator'])
        ): ?>

        <div class="sidebar-section">

            <div class="sidebar-section-title">
                Management
            </div>

            <?php if ($_SESSION['user_role'] === 'manager'): ?>

            <a href="<?= BASE_URL ?>/admin/approvals.php" class="sidebar-link">
                <i class="bi bi-check2-square"></i>
                <span>Approval</span>
            </a>

            <a href="<?= BASE_URL ?>/admin/reports.php" class="sidebar-link">
                <i class="bi bi-bar-chart"></i>
                <span>Department Statistics</span>
            </a>

            <?php endif; ?>

            <?php if ($_SESSION['user_role'] === 'administrator'): ?>

            <a href="<?= BASE_URL ?>/admin/index.php"
                class="sidebar-link <?= str_contains($current_path, '/admin/index.php') ? 'active' : '' ?>">
                <i class="bi bi-speedometer2"></i>
                <span>Admin Dashboard</span>
            </a>

            <a href="<?= BASE_URL ?>/admin/users.php"
                class="sidebar-link <?= str_contains($current_path, '/admin/users.php') ? 'active' : '' ?>">
                <i class="bi bi-person-gear"></i>
                <span>User Management</span>
            </a>

            <a href="<?= BASE_URL ?>/admin/categories.php"
                class="sidebar-link <?= str_contains($current_path, '/admin/categories.php') ? 'active' : '' ?>">
                <i class="bi bi-tags"></i>
                <span>Categories</span>
            </a>

            <a href="<?= BASE_URL ?>/admin/approvals.php"
                class="sidebar-link <?= str_contains($current_path, '/admin/approvals.php') ? 'active' : '' ?>">
                <i class="bi bi-check2-square"></i>
                <span>Approval</span>
            </a>

            <a href="<?= BASE_URL ?>/admin/reports.php"
                class="sidebar-link <?= str_contains($current_path, '/admin/reports.php') ? 'active' : '' ?>">
                <i class="bi bi-bar-chart-line"></i>
                <span>Reports</span>
            </a>

            <?php endif; ?>

        </div>

        <?php endif; ?>

        <div class="sidebar-section sidebar-bottom">

            <a href="<?= BASE_URL ?>/reports/knowledge_report.php" class="sidebar-link" target="_blank"
                rel="noopener noreferrer">
                <i class="bi bi-printer"></i>
                <span>Knowledge Report</span>
            </a>

            <a href="<?= BASE_URL ?>/profile.php" class="sidebar-link">
                <i class="bi bi-person-circle"></i>
                <span>Profile</span>
            </a>

        </div>

    </div>

    <div class="sidebar-footer">

        <div class="sidebar-footer-card">
            <div class="sidebar-footer-icon">
                <i class="bi bi-lightbulb"></i>
            </div>

            <div>
                <strong>Knowledge Tip</strong>
                <p>
                    Share what you know.
                    Help others learn.
                </p>
            </div>
        </div>

    </div>

</aside>