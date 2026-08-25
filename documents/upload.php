<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$page_title = 'Upload Document';

$error = $_SESSION['document_error'] ?? null;

unset($_SESSION['document_error']);

try {

    $knowledge_stmt = $pdo->query(
        "SELECT
            k.id,
            k.title,
            d.name AS department_name

         FROM knowledge k

         LEFT JOIN departments d
            ON d.id = k.department_id

         WHERE k.status = 'Published'

         ORDER BY k.title"
    );

    $knowledge_list = $knowledge_stmt->fetchAll();

} catch (PDOException $e) {

    $knowledge_list = [];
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

                        <a href="<?= BASE_URL ?>/dashboard/index.php">
                            Dashboard
                        </a>

                        <span class="mx-1">/</span>

                        <a href="<?= BASE_URL ?>/documents/index.php">
                            Documents
                        </a>

                        <span class="mx-1">/</span>

                        <span>Upload</span>

                    </div>

                    <h1 class="page-title">
                        Upload Document
                    </h1>

                    <p class="page-subtitle">
                        Upload a document and associate it with published knowledge.
                    </p>

                </div>

            </div>


            <?php if ($error): ?>

                <div class="alert alert-danger">

                    <i class="bi bi-exclamation-circle me-2"></i>

                    <?= htmlspecialchars($error) ?>

                </div>

            <?php endif; ?>


            <div class="row justify-content-center">

                <div class="col-xl-8">

                    <div class="card">

                        <div class="card-body p-4">

                            <form
                                action="<?= BASE_URL ?>/documents/upload_process.php"
                                method="POST"
                                enctype="multipart/form-data"
                            >

                                <div class="mb-4">

                                    <label
                                        for="knowledge_id"
                                        class="form-label"
                                    >
                                        Related Knowledge
                                    </label>

                                    <select
                                        id="knowledge_id"
                                        name="knowledge_id"
                                        class="form-select"
                                        required
                                    >

                                        <option value="">
                                            Select knowledge
                                        </option>

                                        <?php foreach ($knowledge_list as $knowledge): ?>

                                            <option
                                                value="<?= (int) $knowledge['id'] ?>"
                                            >
                                                <?= htmlspecialchars(
                                                    $knowledge['title']
                                                ) ?>

                                                —
                                                <?= htmlspecialchars(
                                                    $knowledge['department_name'] ?? '-'
                                                ) ?>

                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                </div>


                                <div class="mb-4">

                                    <label
                                        for="document"
                                        class="form-label"
                                    >
                                        Document File
                                    </label>

                                    <input
                                        type="file"
                                        id="document"
                                        name="document"
                                        class="form-control"
                                        accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png"
                                        required
                                    >

                                    <div class="form-text">
                                        Allowed:
                                        PDF, DOC, DOCX, XLS, XLSX,
                                        PPT, PPTX, JPG, JPEG, PNG.
                                        Maximum 20 MB.
                                    </div>

                                </div>


                                <div class="upload-info-box mb-4">

                                    <div class="upload-info-icon">
                                        <i class="bi bi-shield-check"></i>
                                    </div>

                                    <div>

                                        <strong>
                                            Secure file upload
                                        </strong>

                                        <p>
                                            Files are renamed server-side
                                            and validated by extension,
                                            MIME type, and size.
                                        </p>

                                    </div>

                                </div>


                                <div class="d-flex gap-2">

                                    <button
                                        type="submit"
                                        class="btn btn-primary"
                                    >
                                        <i class="bi bi-cloud-upload me-1"></i>
                                        Upload Document
                                    </button>

                                    <a
                                        href="<?= BASE_URL ?>/documents/index.php"
                                        class="btn btn-outline-primary"
                                    >
                                        Cancel
                                    </a>

                                </div>

                            </form>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </main>

</div>

<?php

require_once __DIR__ . '/../includes/footer.php';

?>