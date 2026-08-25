<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$page_title = 'Submit Knowledge';

try {

    $category_stmt = $pdo->query(
        "SELECT id, name
         FROM categories
         ORDER BY name"
    );

    $categories = $category_stmt->fetchAll();

    $department_stmt = $pdo->query(
        "SELECT id, name
         FROM departments
         ORDER BY name"
    );

    $departments = $department_stmt->fetchAll();

} catch (PDOException $e) {

    $categories = [];
    $departments = [];
}

$error = $_SESSION['knowledge_error'] ?? null;

$old = $_SESSION['knowledge_old'] ?? [];

unset(
    $_SESSION['knowledge_error'],
    $_SESSION['knowledge_old']
);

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
                        <a href="<?= BASE_URL ?>/dashboard/index.php">
                            Dashboard
                        </a>

                        <span class="mx-1">/</span>

                        <a href="<?= BASE_URL ?>/knowledge/index.php">
                            Knowledge
                        </a>

                        <span class="mx-1">/</span>

                        <span>Submit Knowledge</span>
                    </div>

                    <h1 class="page-title">
                        Submit Knowledge
                    </h1>

                    <p class="page-subtitle">
                        Share your experience, procedure, or solution
                        with the Novatec Knowledge Hub.
                    </p>

                </div>

            </div>

            <?php if ($error): ?>

                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-circle me-2"></i>
                    <?= htmlspecialchars($error) ?>
                </div>

            <?php endif; ?>


            <form
                action="<?= BASE_URL ?>/knowledge/save.php"
                method="POST"
                enctype="multipart/form-data"
            >

                <div class="row g-4">

                    <div class="col-xl-8">

                        <div class="card">

                            <div class="card-body p-4">

                                <h5 class="fw-600 mb-1">
                                    Knowledge Information
                                </h5>

                                <p class="text-secondary-custom fs-12 mb-4">
                                    Provide clear and accurate information
                                    so other employees can understand it easily.
                                </p>


                                <div class="mb-3">

                                    <label
                                        for="title"
                                        class="form-label"
                                    >
                                        Title
                                    </label>

                                    <input
                                        type="text"
                                        id="title"
                                        name="title"
                                        class="form-control"
                                        maxlength="255"
                                        value="<?= htmlspecialchars($old['title'] ?? '') ?>"
                                        placeholder="Example: Machine Vibration Troubleshooting"
                                        required
                                    >

                                </div>


                                <div class="row g-3 mb-3">

                                    <div class="col-md-6">

                                        <label
                                            for="category_id"
                                            class="form-label"
                                        >
                                            Category
                                        </label>

                                        <select
                                            id="category_id"
                                            name="category_id"
                                            class="form-select"
                                            required
                                        >

                                            <option value="">
                                                Select category
                                            </option>

                                            <?php foreach ($categories as $category): ?>

                                                <option
                                                    value="<?= (int) $category['id'] ?>"
                                                    <?= ((int) ($old['category_id'] ?? 0) === (int) $category['id']) ? 'selected' : '' ?>
                                                >
                                                    <?= htmlspecialchars($category['name']) ?>
                                                </option>

                                            <?php endforeach; ?>

                                        </select>

                                    </div>


                                    <div class="col-md-6">

                                        <label
                                            for="department_id"
                                            class="form-label"
                                        >
                                            Department
                                        </label>

                                        <select
                                            id="department_id"
                                            name="department_id"
                                            class="form-select"
                                            required
                                        >

                                            <option value="">
                                                Select department
                                            </option>

                                            <?php foreach ($departments as $department): ?>

                                                <option
                                                    value="<?= (int) $department['id'] ?>"
                                                    <?= ((int) ($old['department_id'] ?? 0) === (int) $department['id']) ? 'selected' : '' ?>
                                                >
                                                    <?= htmlspecialchars($department['name']) ?>
                                                </option>

                                            <?php endforeach; ?>

                                        </select>

                                    </div>

                                </div>


                                <div class="mb-3">

                                    <label
                                        for="knowledge_type"
                                        class="form-label"
                                    >
                                        Knowledge Type
                                    </label>

                                    <select
                                        id="knowledge_type"
                                        name="knowledge_type"
                                        class="form-select"
                                        required
                                    >

                                        <option value="">
                                            Select knowledge type
                                        </option>

                                        <?php

                                        $knowledge_types = [
                                            'SOP',
                                            'Troubleshooting',
                                            'Best Practice',
                                            'Tutorial',
                                            'Training',
                                            'Policy'
                                        ];

                                        ?>

                                        <?php foreach ($knowledge_types as $type): ?>

                                            <option
                                                value="<?= htmlspecialchars($type) ?>"
                                                <?= ($old['knowledge_type'] ?? '') === $type ? 'selected' : '' ?>
                                            >
                                                <?= htmlspecialchars($type) ?>
                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                </div>


                                <div class="mb-3">

                                    <label
                                        for="description"
                                        class="form-label"
                                    >
                                        Short Description
                                    </label>

                                    <textarea
                                        id="description"
                                        name="description"
                                        class="form-control"
                                        rows="3"
                                        maxlength="1000"
                                        placeholder="Briefly describe this knowledge..."
                                        required
                                    ><?= htmlspecialchars($old['description'] ?? '') ?></textarea>

                                </div>


                                <div class="mb-3">

                                    <label
                                        for="problem"
                                        class="form-label"
                                    >
                                        Problem
                                    </label>

                                    <textarea
                                        id="problem"
                                        name="problem"
                                        class="form-control"
                                        rows="4"
                                        placeholder="Describe the problem or situation..."
                                    ><?= htmlspecialchars($old['problem'] ?? '') ?></textarea>

                                </div>


                                <div class="mb-3">

                                    <label
                                        for="content"
                                        class="form-label"
                                    >
                                        Knowledge / Explanation
                                    </label>

                                    <textarea
                                        id="content"
                                        name="content"
                                        class="form-control"
                                        rows="7"
                                        placeholder="Write the main knowledge, procedure, or explanation..."
                                        required
                                    ><?= htmlspecialchars($old['content'] ?? '') ?></textarea>

                                </div>


                                <div class="mb-3">

                                    <label
                                        for="solution"
                                        class="form-label"
                                    >
                                        Recommended Solution
                                    </label>

                                    <textarea
                                        id="solution"
                                        name="solution"
                                        class="form-control"
                                        rows="5"
                                        placeholder="Describe the recommended solution..."
                                    ><?= htmlspecialchars($old['solution'] ?? '') ?></textarea>

                                </div>


                                <div class="mb-3">

                                    <label
                                        for="tags"
                                        class="form-label"
                                    >
                                        Tags
                                    </label>

                                    <input
                                        type="text"
                                        id="tags"
                                        name="tags"
                                        class="form-control"
                                        maxlength="500"
                                        value="<?= htmlspecialchars($old['tags'] ?? '') ?>"
                                        placeholder="Example: SMT, maintenance, vibration"
                                    >

                                    <div class="form-text">
                                        Separate multiple tags with commas.
                                    </div>

                                </div>

                            </div>

                        </div>

                    </div>


                    <div class="col-xl-4">

                        <div class="card mb-4">

                            <div class="card-body p-4">

                                <h5 class="fw-600 mb-1">
                                    Attachment
                                </h5>

                                <p class="text-secondary-custom fs-12 mb-3">
                                    Optional supporting document.
                                </p>

                                <label
                                    for="attachment"
                                    class="form-label"
                                >
                                    Upload File
                                </label>

                                <input
                                    type="file"
                                    id="attachment"
                                    name="attachment"
                                    class="form-control"
                                    accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png"
                                >

                                <div class="form-text">
                                    PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX,
                                    JPG, JPEG, PNG. Maximum 20 MB.
                                </div>

                            </div>

                        </div>


                        <div class="card mb-4">

                            <div class="card-body p-4">

                                <div class="d-flex align-items-start gap-3">

                                    <div class="stat-icon">
                                        <i class="bi bi-info-circle"></i>
                                    </div>

                                    <div>

                                        <h6 class="fw-600 mb-1">
                                            Review Process
                                        </h6>

                                        <p class="text-secondary-custom fs-12 mb-0">
                                            After submission, your knowledge
                                            will be marked as
                                            <strong>Pending</strong> and reviewed
                                            by a Manager or Administrator.
                                        </p>

                                    </div>

                                </div>

                            </div>

                        </div>

                        <div class="d-grid gap-2">

                            <button
                                type="submit"
                                name="action"
                                value="draft"
                                class="btn btn-outline-primary"
                            >
                                <i class="bi bi-file-earmark me-1"></i>
                                Save as Draft
                            </button>

                            <button
                                type="submit"
                                name="action"
                                value="submit"
                                class="btn btn-primary"
                            >
                                <i class="bi bi-send me-1"></i>
                                Submit for Review
                            </button>

                            <a
                                href="<?= BASE_URL ?>/knowledge/index.php"
                                class="btn btn-outline-secondary"
                            >
                                Cancel
                            </a>

                        </div>

                    </div>

                </div>

            </form>

        </div>

    </main>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const form = document.querySelector('form');

    if (!form) {
        return;
    }

    const draftButton =
        form.querySelector('button[value="draft"]');

    const submitButton =
        form.querySelector('button[value="submit"]');


    if (draftButton) {

        draftButton.addEventListener('click', function () {

            /*
             * Draft hanya membutuhkan judul.
             * Browser tidak boleh memblokir field
             * lain yang masih kosong.
             */

            form
                .querySelectorAll('[required]')
                .forEach(function (field) {

                    if (field.name !== 'title') {
                        field.removeAttribute('required');
                    }

                });

        });

    }


    if (submitButton) {

        submitButton.addEventListener('click', function () {

            /*
             * Submit kembali menggunakan
             * validasi required HTML.
             */

            const requiredFields = {
                category_id: true,
                department_id: true,
                knowledge_type: true,
                description: true,
                content: true
            };


            Object.keys(requiredFields).forEach(
                function (fieldName) {

                    const field =
                        form.querySelector(
                            '[name="' + fieldName + '"]'
                        );

                    if (field) {
                        field.setAttribute(
                            'required',
                            'required'
                        );
                    }

                }
            );

        });

    }

});
</script>

<?php

require_once __DIR__ . '/../includes/footer.php';

?>