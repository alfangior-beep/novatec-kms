<?php

require_once __DIR__ . '/config/database.php';

/*
|--------------------------------------------------------------------------
| Helper
|--------------------------------------------------------------------------
*/

function e($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}


/*
|--------------------------------------------------------------------------
| Base URL
|--------------------------------------------------------------------------
*/

$base_url = defined('BASE_URL')
    ? BASE_URL
    : '/myweb/novatec-kms2';


/*
|--------------------------------------------------------------------------
| Statistics
|--------------------------------------------------------------------------
*/

$total_knowledge = 0;
$total_users = 0;
$total_categories = 0;
$total_views = 0;

try {

    $total_knowledge = (int) $pdo
        ->query(
            "SELECT COUNT(*)
             FROM knowledge
             WHERE status = 'Published'"
        )
        ->fetchColumn();


    $total_users = (int) $pdo
        ->query(
            "SELECT COUNT(*)
             FROM users
             WHERE status = 'active'"
        )
        ->fetchColumn();


    $total_categories = (int) $pdo
        ->query(
            "SELECT COUNT(*)
             FROM categories"
        )
        ->fetchColumn();


    $total_views = (int) $pdo
        ->query(
            "SELECT COALESCE(SUM(views), 0)
             FROM knowledge
             WHERE status = 'Published'"
        )
        ->fetchColumn();

} catch (PDOException $e) {

    // Keep landing page functional if statistics fail.
}


/*
|--------------------------------------------------------------------------
| Latest Knowledge
|--------------------------------------------------------------------------
*/

$latest_knowledge = [];

try {

    $stmt = $pdo->query(
        "SELECT
            k.id,
            k.title,
            k.description,
            k.knowledge_type,
            k.version,
            k.views,
            k.updated_at,

            c.name AS category_name,
            d.name AS department_name,

            u.name AS author_name

         FROM knowledge k

         LEFT JOIN categories c
            ON c.id = k.category_id

         LEFT JOIN departments d
            ON d.id = k.department_id

         LEFT JOIN users u
            ON u.id = k.author_id

         WHERE k.status = 'Published'

         ORDER BY k.updated_at DESC

         LIMIT 6"
    );

    $latest_knowledge = $stmt->fetchAll();

} catch (PDOException $e) {

    $latest_knowledge = [];
}


/*
|--------------------------------------------------------------------------
| Most Viewed Knowledge
|--------------------------------------------------------------------------
*/

$most_viewed = [];

try {

    $stmt = $pdo->query(
        "SELECT
            k.id,
            k.title,
            k.description,
            k.knowledge_type,
            k.version,
            k.views,

            c.name AS category_name,
            d.name AS department_name

         FROM knowledge k

         LEFT JOIN categories c
            ON c.id = k.category_id

         LEFT JOIN departments d
            ON d.id = k.department_id

         WHERE k.status = 'Published'

         ORDER BY k.views DESC

         LIMIT 5"
    );

    $most_viewed = $stmt->fetchAll();

} catch (PDOException $e) {

    $most_viewed = [];
}


/*
|--------------------------------------------------------------------------
| Categories
|--------------------------------------------------------------------------
*/

$categories = [];

try {

    $stmt = $pdo->query(
        "SELECT
            c.id,
            c.name,

            COUNT(k.id) AS knowledge_count

         FROM categories c

         LEFT JOIN knowledge k
            ON k.category_id = c.id
            AND k.status = 'Published'

         GROUP BY
            c.id,
            c.name

         ORDER BY knowledge_count DESC, c.name ASC

         LIMIT 6"
    );

    $categories = $stmt->fetchAll();

} catch (PDOException $e) {

    $categories = [];
}


/*
|--------------------------------------------------------------------------
| Category Icons
|--------------------------------------------------------------------------
*/

$category_icons = [
    'Production' => 'bi-cpu',
    'Maintenance' => 'bi-tools',
    'Engineering' => 'bi-gear-wide-connected',
    'Quality Control' => 'bi-shield-check',
    'Human Resources' => 'bi-people',
    'Information Technology' => 'bi-diagram-3',
    'IT' => 'bi-diagram-3',
];

?>
<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description"
        content="Novatec Knowledge Hub - Centralized knowledge management system for Novatec Electrindo.">

    <title>
        Novatec Knowledge Hub
    </title>


    <!-- Bootstrap -->

    <link rel="stylesheet" href="<?= e($base_url) ?>/assets/css/bootstrap.min.css">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

    <!-- Main CSS -->

    <link rel="stylesheet" href="<?= e($base_url) ?>/assets/css/style.css">


    <style>
    /* =====================================================
           LANDING PAGE
        ====================================================== */

    body {
        background: #f7f9fc;
    }


    /* =====================================================
           NAVBAR
        ====================================================== */

    .landing-navbar {

        position: absolute;

        top: 0;
        left: 0;

        width: 100%;

        z-index: 20;

        padding: 20px 0;

    }


    .landing-navbar .navbar-brand {

        display: flex;
        align-items: center;

        gap: 10px;

        color: #ffffff;

        font-weight: 700;

        text-decoration: none;

    }


    .landing-brand-icon {

        width: 42px;
        height: 42px;

        display: flex;

        align-items: center;
        justify-content: center;

        border-radius: 12px;

        background: rgba(255, 255, 255, .14);

        backdrop-filter: blur(10px);

        font-size: 20px;

    }


    .landing-navbar .nav-link {

        color: rgba(255, 255, 255, .85);

        font-weight: 500;

        margin-left: 12px;

    }


    .landing-navbar .nav-link:hover {

        color: #ffffff;

    }


    /* =====================================================
           HERO
        ====================================================== */

    .hero-section {
        position: relative;
        min-height: 680px;
        display: flex;
        align-items: center;
        overflow: hidden;
        color: #ffffff;

        background:
            linear-gradient(180deg,
                rgba(7, 25, 45, .88) 0%,
                rgba(10, 43, 70, .78) 48%,
                rgba(15, 63, 92, .68) 72%,
                rgba(247, 249, 252, 1) 100%),
            url("<?= e($base_url) ?>/assets/images/hero-bg.png") center / cover no-repeat;
    }

    .hero-section::after {
        content: "";

        position: absolute;

        left: 0;
        right: 0;
        bottom: 0;

        height: 180px;

        background:
            linear-gradient(to bottom,
                rgba(247, 249, 252, 0),
                #f7f9fc);

        pointer-events: none;

        z-index: 2;
    }


    .hero-content {

        position: relative;

        z-index: 3;

        padding-top: 70px;

    }


    .hero-badge {

        display: inline-flex;

        align-items: center;

        gap: 8px;

        padding: 8px 14px;

        border-radius: 999px;

        background: rgba(255, 255, 255, .12);

        border: 1px solid rgba(255, 255, 255, .18);

        backdrop-filter: blur(10px);

        font-size: 13px;

        margin-bottom: 22px;

    }


    .hero-title {
        color: #ffffff;

        max-width: 760px;

        font-size: clamp(42px,
                6vw,
                72px);

        line-height: 1.04;

        font-weight: 800;

        letter-spacing: -2px;

        margin-bottom: 24px;

    }


    .hero-title span {

        opacity: .72;

    }


    .hero-description {

        max-width: 650px;

        color: rgba(255, 255, 255, .78);

        font-size: 18px;

        line-height: 1.7;

        margin-bottom: 32px;

    }


    /* =====================================================
           SEARCH
        ====================================================== */

    .hero-search {

        max-width: 720px;

    }


    .hero-search-box {

        display: flex;

        align-items: center;

        gap: 12px;

        padding: 8px 10px 8px 18px;

        border-radius: 16px;

        background: #ffffff;

        box-shadow:
            0 20px 60px rgba(0, 0, 0, .18);

    }


    .hero-search-box i {

        color: #718096;

        font-size: 20px;

    }


    .hero-search-box input {

        flex: 1;

        min-width: 0;

        border: 0;

        outline: none;

        font-size: 15px;

        padding: 12px 0;

    }


    .hero-search-box button {

        border: 0;

        border-radius: 11px;

        padding: 12px 20px;

        background: #0d6efd;

        color: #ffffff;

        font-weight: 600;

    }


    /* =====================================================
           STATS
        ====================================================== */

    .hero-stats {

        color: rgba(0, 0, 0, 0.6);
        display: flex;

        flex-wrap: wrap;

        gap: 36px;

        margin-top: 40px;

    }


    .hero-stat strong {

        display: block;

        font-size: 25px;

        font-weight: 700;

    }


    .hero-stat span {

        display: block;

        margin-top: 2px;

        color: rgba(0, 0, 0, 0.8);

        font-size: 12px;

    }


    /* =====================================================
           SECTION
        ====================================================== */

    .landing-section {

        padding: 90px 0;

    }


    .section-heading {

        margin-bottom: 34px;

    }


    .section-heading h2 {

        margin-bottom: 8px;

        font-size: 30px;

        font-weight: 750;

        letter-spacing: -.5px;

    }


    .section-heading p {

        color: #7b8794;

        margin: 0;

    }


    /* =====================================================
           KNOWLEDGE CARD
        ====================================================== */

    .knowledge-card {

        height: 100%;

        border: 1px solid #e7ebf0;

        border-radius: 18px;

        background: #ffffff;

        padding: 22px;

        transition:
            transform .25s ease,
            box-shadow .25s ease,
            border-color .25s ease;

    }


    .knowledge-card:hover {

        transform: translateY(-5px);

        border-color: #d9e2ef;

        box-shadow:
            0 16px 40px rgba(28, 45, 70, .09);

    }


    .knowledge-card-top {

        display: flex;

        align-items: center;

        justify-content: space-between;

        gap: 12px;

        margin-bottom: 18px;

    }


    .knowledge-type {

        display: inline-flex;

        align-items: center;

        padding: 5px 9px;

        border-radius: 7px;

        background: #eef5ff;

        color: #3478d4;

        font-size: 11px;

        font-weight: 600;

    }


    .knowledge-version {

        color: #8b95a1;

        font-size: 11px;

    }


    .knowledge-card h3 {

        font-size: 17px;

        line-height: 1.4;

        margin-bottom: 10px;

    }


    .knowledge-card h3 a {

        color: #1e293b;

        text-decoration: none;

    }


    .knowledge-card h3 a:hover {

        color: #0d6efd;

    }


    .knowledge-description {

        display: -webkit-box;

        -webkit-line-clamp: 2;

        -webkit-box-orient: vertical;

        overflow: hidden;

        color: #7b8794;

        font-size: 13px;

        line-height: 1.65;

        min-height: 42px;

    }


    .knowledge-meta {

        display: flex;

        flex-wrap: wrap;

        gap: 14px;

        margin-top: 20px;

        padding-top: 15px;

        border-top: 1px solid #edf0f4;

        color: #87919d;

        font-size: 11px;

    }


    .knowledge-meta span {

        display: inline-flex;

        align-items: center;

        gap: 5px;

    }


    /* =====================================================
           CATEGORY
        ====================================================== */

    .category-card {

        display: flex;

        align-items: center;

        gap: 16px;

        height: 100%;

        padding: 20px;

        border: 1px solid #e7ebf0;

        border-radius: 16px;

        background: #ffffff;

        color: #1e293b;

        text-decoration: none;

        transition: all .25s ease;

    }


    .category-card:hover {

        transform: translateY(-3px);

        border-color: #cdddf2;

        box-shadow:
            0 12px 30px rgba(28, 45, 70, .07);

    }


    .category-icon {

        width: 46px;
        height: 46px;

        flex-shrink: 0;

        display: flex;

        align-items: center;
        justify-content: center;

        border-radius: 12px;

        background: #eef5ff;

        color: #2874d0;

        font-size: 20px;

    }


    .category-card strong {

        display: block;

        font-size: 14px;

    }


    .category-card small {

        color: #8a95a1;

        font-size: 11px;

    }


    /* =====================================================
           MOST VIEWED
        ====================================================== */

    .popular-list {

        overflow: hidden;

        border: 1px solid #e7ebf0;

        border-radius: 18px;

        background: #ffffff;

    }


    .popular-item {

        display: flex;

        align-items: center;

        gap: 18px;

        padding: 20px 22px;

        text-decoration: none;

        color: inherit;

        border-bottom: 1px solid #edf0f4;

        transition: background .2s ease;

    }


    .popular-item:last-child {

        border-bottom: 0;

    }


    .popular-item:hover {

        background: #f8fafc;

    }


    .popular-number {

        width: 30px;

        flex-shrink: 0;

        color: #b0bac5;

        font-size: 13px;

        font-weight: 700;

        text-align: center;

    }


    .popular-content {

        flex: 1;

        min-width: 0;

    }


    .popular-content strong {

        display: block;

        overflow: hidden;

        text-overflow: ellipsis;

        white-space: nowrap;

        font-size: 14px;

    }


    .popular-content small {

        color: #8a95a1;

        font-size: 11px;

    }


    .popular-views {

        display: flex;

        align-items: center;

        gap: 5px;

        color: #7d8792;

        font-size: 11px;

        white-space: nowrap;

    }


    /* =====================================================
           CTA
        ====================================================== */

    .cta-section {

        padding-bottom: 90px;

    }


    .cta-card {

        position: relative;

        overflow: hidden;

        padding: 50px;

        border-radius: 24px;

        background:
            linear-gradient(120deg,
                #102c4a,
                #175a7a);

        color: #ffffff;

    }


    .cta-card::after {

        content: "";

        position: absolute;

        width: 260px;
        height: 260px;

        right: -80px;
        top: -100px;

        border-radius: 50%;

        background: rgba(255, 255, 255, .07);

    }


    .cta-card h2 {

        position: relative;

        z-index: 2;
        color: #ffffff;

        font-weight: 750;

    }


    .cta-card p {

        position: relative;

        z-index: 2;

        max-width: 600px;

        color: rgba(255, 255, 255, .7);

    }


    /* =====================================================
           FOOTER
        ====================================================== */

    .landing-footer {

        padding: 35px 0;

        border-top: 1px solid #e7ebf0;

        background: #ffffff;

        color: #87919d;

        font-size: 12px;

    }


    /* =====================================================
           LAZY REVEAL
        ====================================================== */

    .lazy-section {

        opacity: 0;

        transform: translateY(20px);

        transition:
            opacity .6s ease,
            transform .6s ease;

    }


    .lazy-section.is-visible {

        opacity: 1;

        transform: translateY(0);

    }


    /* =====================================================
           MOBILE
        ====================================================== */

    @media (max-width: 767px) {

        .hero-section {

            min-height: 650px;

        }


        .hero-title {

            font-size: 42px;

            letter-spacing: -1.5px;

        }


        .hero-description {

            font-size: 15px;

        }


        .hero-search-box {

            flex-wrap: wrap;

            padding: 10px 14px;

        }


        .hero-search-box input {

            width: 100%;

            flex-basis: 70%;

        }


        .hero-search-box button {

            flex: 1;

        }


        .hero-stats {

            gap: 22px;

        }


        .landing-section {

            padding: 65px 0;

        }


        .cta-card {

            padding: 32px 25px;

        }

    }
    </style>

</head>


<body>


    <!-- =========================================================
     NAVBAR
========================================================== -->

    <nav class="landing-navbar">

        <div class="container">

            <div class="d-flex align-items-center justify-content-between">

                <a href="<?= e($base_url) ?>/index.php" class="navbar-brand">

                    <span class="landing-brand-icon">

                        <i class="bi bi-book-half"></i>

                    </span>

                    <span>
                        Novatec Knowledge Hub
                    </span>

                </a>


                <div class="d-flex align-items-center gap-2">

                    <a href="<?= e($base_url) ?>/knowledge/index.php" class="nav-link d-none d-md-block">
                        Knowledge
                    </a>

                    <a href="<?= e($base_url) ?>/login.php" class="btn btn-light btn-sm px-3">
                        Sign In
                    </a>

                </div>

            </div>

        </div>

    </nav>



    <!-- =========================================================
     HERO
========================================================== -->

    <section class="hero-section">

        <div class="container">

            <div class="hero-content">

                <div class="hero-badge">

                    <i class="bi bi-stars"></i>

                    Novatec Knowledge Management System

                </div>


                <h1 class="hero-title">

                    Knowledge that
                    <span>moves Novatec forward.</span>

                </h1>


                <p class="hero-description">

                    Find procedures, troubleshooting guides,
                    best practices, and organizational knowledge
                    in one centralized workspace.

                </p>


                <div class="hero-search">

                    <form action="<?= e($base_url) ?>/knowledge/index.php" method="GET">

                        <div class="hero-search-box">

                            <i class="bi bi-search"></i>

                            <input type="search" name="q" placeholder="Search knowledge, SOP, troubleshooting..."
                                autocomplete="off" aria-label="Search knowledge">

                            <button type="submit">

                                Search

                            </button>

                        </div>

                    </form>

                </div>


                <div class="hero-stats">

                    <div class="hero-stat">

                        <strong>
                            <?= number_format($total_knowledge) ?>
                        </strong>

                        <span>
                            Published Knowledge
                        </span>

                    </div>


                    <div class="hero-stat">

                        <strong>
                            <?= number_format($total_users) ?>
                        </strong>

                        <span>
                            Active Users
                        </span>

                    </div>


                    <div class="hero-stat">

                        <strong>
                            <?= number_format($total_categories) ?>
                        </strong>

                        <span>
                            Categories
                        </span>

                    </div>


                    <div class="hero-stat">

                        <strong>
                            <?= number_format($total_views) ?>
                        </strong>

                        <span>
                            Total Views
                        </span>

                    </div>

                </div>

            </div>

        </div>

    </section>



    <!-- =========================================================
     LATEST KNOWLEDGE
========================================================== -->

    <section class="landing-section lazy-section">

        <div class="container">

            <div class="section-heading">

                <h2>
                    Latest Knowledge
                </h2>

                <p>
                    Recently updated knowledge from across Novatec.
                </p>

            </div>


            <div class="row g-4">

                <?php if (!empty($latest_knowledge)): ?>

                <?php foreach ($latest_knowledge as $knowledge): ?>

                <div class="col-md-6 col-xl-4">

                    <article class="knowledge-card">

                        <div class="knowledge-card-top">

                            <span class="knowledge-type">

                                <?= e(
                                        $knowledge['knowledge_type']
                                    ) ?>

                            </span>

                            <span class="knowledge-version">

                                v<?= e(
                                        $knowledge['version']
                                    ) ?>

                            </span>

                        </div>


                        <h3>

                            <a href="<?= e($base_url) ?>/knowledge/detail.php?id=<?= (int) $knowledge['id'] ?>">

                                <?= e(
                                        $knowledge['title']
                                    ) ?>

                            </a>

                        </h3>


                        <p class="knowledge-description">

                            <?= e(
                                    $knowledge['description']
                                ) ?>

                        </p>


                        <div class="knowledge-meta">

                            <span>

                                <i class="bi bi-building"></i>

                                <?= e(
                                        $knowledge['department_name']
                                        ?? 'General'
                                    ) ?>

                            </span>


                            <span>

                                <i class="bi bi-eye"></i>

                                <?= number_format(
                                        (int) $knowledge['views']
                                    ) ?>

                            </span>


                            <span>

                                <i class="bi bi-calendar3"></i>

                                <?= date(
                                        'd M Y',
                                        strtotime(
                                            $knowledge['updated_at']
                                        )
                                    ) ?>

                            </span>

                        </div>

                    </article>

                </div>

                <?php endforeach; ?>

                <?php else: ?>

                <div class="col-12">

                    <div class="text-center py-5 text-muted">

                        <i class="bi bi-journal-x fs-1"></i>

                        <p class="mt-3">
                            No published knowledge available.
                        </p>

                    </div>

                </div>

                <?php endif; ?>

            </div>


            <div class="text-center mt-5">

                <a href="<?= e($base_url) ?>/knowledge/index.php" class="btn btn-outline-primary px-4">

                    Browse All Knowledge

                    <i class="bi bi-arrow-right ms-1"></i>

                </a>

            </div>

        </div>

    </section>



    <!-- =========================================================
     CATEGORIES
========================================================== -->

    <section class="landing-section bg-white lazy-section">

        <div class="container">

            <div class="section-heading">

                <h2>
                    Explore by Department
                </h2>

                <p>
                    Quickly access knowledge from different areas.
                </p>

            </div>


            <div class="row g-3">

                <?php foreach ($categories as $category): ?>

                <?php

                $icon =
                    $category_icons[
                        $category['name']
                    ]
                    ?? 'bi-folder2-open';

                ?>

                <div class="col-6 col-md-4">

                    <a href="<?= e($base_url) ?>/knowledge/index.php?category=<?= (int) $category['id'] ?>"
                        class="category-card">

                        <span class="category-icon">

                            <i class="bi <?= e($icon) ?>"></i>

                        </span>


                        <span>

                            <strong>
                                <?= e($category['name']) ?>
                            </strong>

                            <small>

                                <?= number_format(
                                    (int) $category['knowledge_count']
                                ) ?>

                                knowledge

                            </small>

                        </span>

                    </a>

                </div>

                <?php endforeach; ?>

            </div>

        </div>

    </section>



    <!-- =========================================================
     MOST VIEWED
========================================================== -->

    <section class="landing-section lazy-section">

        <div class="container">

            <div class="row g-5 align-items-start">

                <div class="col-lg-5">

                    <div class="section-heading">

                        <h2>
                            Most Viewed Knowledge
                        </h2>

                        <p>
                            The knowledge your organization
                            accesses most frequently.
                        </p>

                    </div>


                    <a href="<?= e($base_url) ?>/knowledge/index.php?sort=views" class="btn btn-outline-primary">

                        Explore Popular Knowledge

                        <i class="bi bi-arrow-right ms-1"></i>

                    </a>

                </div>


                <div class="col-lg-7">

                    <div class="popular-list">

                        <?php foreach ($most_viewed as $index => $knowledge): ?>

                        <a href="<?= e($base_url) ?>/knowledge/detail.php?id=<?= (int) $knowledge['id'] ?>"
                            class="popular-item">

                            <span class="popular-number">

                                <?= $index + 1 ?>

                            </span>


                            <span class="popular-content">

                                <strong>

                                    <?= e(
                                        $knowledge['title']
                                    ) ?>

                                </strong>

                                <small>

                                    <?= e(
                                        $knowledge['department_name']
                                        ?? 'General'
                                    ) ?>

                                </small>

                            </span>


                            <span class="popular-views">

                                <i class="bi bi-eye"></i>

                                <?= number_format(
                                    (int) $knowledge['views']
                                ) ?>

                            </span>

                        </a>

                        <?php endforeach; ?>

                    </div>

                </div>

            </div>

        </div>

    </section>



    <!-- =========================================================
     CTA
========================================================== -->

    <section class="cta-section lazy-section">

        <div class="container">

            <div class="cta-card">

                <h2>

                    Have knowledge to share?

                </h2>


                <p>

                    Turn your experience, procedures,
                    troubleshooting solutions, and best practices
                    into reusable organizational knowledge.

                </p>


                <a href="<?= e($base_url) ?>/login.php" class="btn btn-light px-4 mt-2">

                    Start Contributing

                    <i class="bi bi-arrow-right ms-1"></i>

                </a>

            </div>

        </div>

    </section>



    <!-- =========================================================
     FOOTER
========================================================== -->

    <footer class="landing-footer">

        <div class="container">

            <div class="d-flex flex-column flex-md-row justify-content-between gap-2">

                <span>

                    © <?= date('Y') ?>
                    Novatec Knowledge Hub

                </span>


                <span>

                    Centralized Knowledge Management System

                </span>

            </div>

        </div>

    </footer>



    <!-- Bootstrap JS -->

    <script src="<?= e($base_url) ?>/assets/js/bootstrap.bundle.min.js"></script>


    <script>
    /*
|--------------------------------------------------------------------------
| Lazy Section Reveal
|--------------------------------------------------------------------------
*/

    document.addEventListener(
        'DOMContentLoaded',
        function() {

            const sections =
                document.querySelectorAll(
                    '.lazy-section'
                );


            if (
                !('IntersectionObserver' in window)
            ) {

                sections.forEach(
                    section =>
                    section.classList.add(
                        'is-visible'
                    )
                );

                return;

            }


            const observer =
                new IntersectionObserver(
                    function(entries) {

                        entries.forEach(
                            function(entry) {

                                if (
                                    entry.isIntersecting
                                ) {

                                    entry.target
                                        .classList
                                        .add(
                                            'is-visible'
                                        );

                                    observer.unobserve(
                                        entry.target
                                    );

                                }

                            }
                        );

                    }, {
                        rootMargin: '0px 0px -80px 0px',
                        threshold: 0.08
                    }
                );


            sections.forEach(
                section =>
                observer.observe(section)
            );

        }
    );
    </script>

</body>

</html>