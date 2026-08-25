<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$knowledge_id = (int) ($_GET['id'] ?? 0);
$user_id = (int) $_SESSION['user_id'];

$document_stmt = $pdo->prepare(
    "SELECT
        id,
        file_name,
        file_path,
        file_size,
        mime_type,
        version,
        created_at
     FROM documents
     WHERE knowledge_id = :knowledge_id
     ORDER BY created_at DESC"
);

$document_stmt->execute([
    'knowledge_id' => $knowledge_id
]);

$documents =
    $document_stmt->fetchAll();

if ($knowledge_id <= 0) {
    header('Location: ' . BASE_URL . '/knowledge/my-knowledge.php');
    exit;
}

try {

    $stmt = $pdo->prepare(
        "SELECT *
         FROM knowledge
         WHERE id = :id
         AND author_id = :author_id
         AND status IN ('Draft', 'Rejected', 'Published', 'Archived')
         LIMIT 1"
    );

    $stmt->execute([
        'id' => $knowledge_id,
        'author_id' => $user_id
    ]);

    $knowledge = $stmt->fetch();

    if (!$knowledge) {

        $_SESSION['knowledge_error'] =
            'Knowledge tidak dapat diedit.';

        header(
            'Location: ' .
            BASE_URL .
            '/knowledge/my-knowledge.php'
        );

        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | Data Form
    |--------------------------------------------------------------------------
    */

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


    $tag_stmt = $pdo->prepare(
        "SELECT t.name
         FROM knowledge_tags kt

         INNER JOIN tags t
            ON t.id = kt.tag_id

         WHERE kt.knowledge_id = :knowledge_id

         ORDER BY t.name"
    );

    $tag_stmt->execute([
        'knowledge_id' => $knowledge_id
    ]);

    $tag_rows = $tag_stmt->fetchAll();

    $current_tags = array_column(
        $tag_rows,
        'name'
    );

} catch (PDOException $e) {

    $_SESSION['knowledge_error'] =
        'Tidak dapat mengambil data knowledge.';

    header(
        'Location: ' .
        BASE_URL .
        '/knowledge/my-knowledge.php'
    );

    exit;
}

$page_title = 'Edit Knowledge';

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

                        <a href="<?= BASE_URL ?>/knowledge/my-knowledge.php">
                            My Knowledge
                        </a>

                        <span class="mx-1">/</span>

                        <span>Edit</span>

                    </div>

                    <h1 class="page-title">
                        Edit Knowledge
                    </h1>

                    <p class="page-subtitle">
                        Update your knowledge and submit the changes for review.
                    </p>

                </div>

            </div>


            <?php if ($knowledge['status'] === 'Published'): ?>

            <div class="alert alert-info">

                <i class="bi bi-info-circle me-2"></i>

                <strong>Published knowledge:</strong>

                perubahan yang kamu simpan akan dibuat sebagai
                revision baru dan kembali ke status
                <strong>Pending</strong> untuk review.

            </div>

            <?php elseif ($knowledge['status'] === 'Rejected'): ?>

            <div class="alert alert-warning">

                <i class="bi bi-exclamation-triangle me-2"></i>

                <strong>Rejected:</strong>

                perbaiki knowledge berdasarkan feedback reviewer
                kemudian kirim kembali untuk review.

                <?php if (!empty($knowledge['rejection_reason'])): ?>

                <div class="mt-2">

                    <?= nl2br(
                                htmlspecialchars(
                                    $knowledge['rejection_reason']
                                )
                            ) ?>

                </div>

                <?php endif; ?>

            </div>

            <?php endif; ?>

            <form method="POST" action="<?= BASE_URL ?>/knowledge/update.php" enctype="multipart/form-data">

                <input type="hidden" name="knowledge_id" value="<?= $knowledge_id ?>">


                <div class="row g-4">

                    <div class="col-xl-8">

                        <div class="card">

                            <div class="card-body p-4">

                                <div class="mb-3">

                                    <label for="title" class="form-label">
                                        Title
                                    </label>

                                    <input type="text" id="title" name="title" class="form-control" maxlength="255"
                                        value="<?= htmlspecialchars(
                                            $knowledge['title']
                                        ) ?>" required>

                                </div>


                                <div class="row g-3 mb-3">

                                    <div class="col-md-6">

                                        <label for="category_id" class="form-label">
                                            Category
                                        </label>

                                        <select id="category_id" name="category_id" class="form-select" required>

                                            <?php foreach ($categories as $category): ?>

                                            <option value="<?= (int) $category['id'] ?>" <?= (int) $knowledge['category_id'] === (int) $category['id']
                                                        ? 'selected'
                                                        : '' ?>>
                                                <?= htmlspecialchars(
                                                        $category['name']
                                                    ) ?>
                                            </option>

                                            <?php endforeach; ?>

                                        </select>

                                    </div>


                                    <div class="col-md-6">

                                        <label for="department_id" class="form-label">
                                            Department
                                        </label>

                                        <select id="department_id" name="department_id" class="form-select" required>

                                            <?php foreach ($departments as $department): ?>

                                            <option value="<?= (int) $department['id'] ?>" <?= (int) $knowledge['department_id'] === (int) $department['id']
                                                        ? 'selected'
                                                        : '' ?>>
                                                <?= htmlspecialchars(
                                                        $department['name']
                                                    ) ?>
                                            </option>

                                            <?php endforeach; ?>

                                        </select>

                                    </div>

                                </div>


                                <div class="mb-3">

                                    <label for="knowledge_type" class="form-label">
                                        Knowledge Type
                                    </label>

                                    <select id="knowledge_type" name="knowledge_type" class="form-select" required>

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

                                        <option value="<?= htmlspecialchars($type) ?>" <?= $knowledge['knowledge_type'] === $type
                                                    ? 'selected'
                                                    : '' ?>>
                                            <?= htmlspecialchars($type) ?>
                                        </option>

                                        <?php endforeach; ?>

                                    </select>

                                </div>


                                <div class="mb-3">

                                    <label for="description" class="form-label">
                                        Short Description
                                    </label>

                                    <textarea id="description" name="description" class="form-control" rows="3"
                                        maxlength="1000" required><?= htmlspecialchars(
                                        $knowledge['description'] ?? ''
                                    ) ?></textarea>

                                </div>


                                <div class="mb-3">

                                    <label for="problem" class="form-label">
                                        Problem
                                    </label>

                                    <textarea id="problem" name="problem" class="form-control" rows="4"><?= htmlspecialchars(
                                        $knowledge['problem'] ?? ''
                                    ) ?></textarea>

                                </div>


                                <div class="mb-3">

                                    <label for="content" class="form-label">
                                        Knowledge / Explanation
                                    </label>

                                    <textarea id="content" name="content" class="form-control" rows="8" required><?= htmlspecialchars(
                                        $knowledge['content']
                                    ) ?></textarea>

                                </div>


                                <div class="mb-3">

                                    <label for="solution" class="form-label">
                                        Recommended Solution
                                    </label>

                                    <textarea id="solution" name="solution" class="form-control" rows="5"><?= htmlspecialchars(
                                        $knowledge['solution'] ?? ''
                                    ) ?></textarea>

                                </div>


                                <div class="mb-3">

                                    <label for="tags" class="form-label">
                                        Tags
                                    </label>

                                    <input type="text" id="tags" name="tags" class="form-control" value="<?= htmlspecialchars(
                                            implode(', ', $current_tags)
                                        ) ?>" maxlength="500" placeholder="Example: SMT, maintenance, vibration">

                                </div>

                            </div>

                        </div>

                    </div>

                    <!-- BAGIAN ATAS SUBMIT DOKUMEN -->

                    <div class="card border-0 shadow-sm mb-4">

                        <div class="card-header bg-white border-bottom">

                            <div class="d-flex align-items-center gap-2">

                                <i class="bi bi-paperclip"></i>

                                <strong>
                                    Documents
                                </strong>

                            </div>

                            <small class="text-muted">
                                Manage documents attached to this knowledge.
                            </small>

                        </div>


                        <div class="card-body">


                            <?php if (!empty($documents)): ?>

                            <div class="list-group mb-4">

                                <?php foreach ($documents as $document): ?>

                                <div class="list-group-item
                                                d-flex
                                                align-items-center
                                                justify-content-between
                                                gap-3">

                                    <div class="d-flex align-items-center gap-3">

                                        <div class="rounded-3
                                                        bg-light
                                                        d-flex
                                                        align-items-center
                                                        justify-content-center" style="
                                                        width:44px;
                                                        height:44px;
                                                    ">

                                            <i class="bi bi-file-earmark-text fs-5"></i>

                                        </div>


                                        <div>

                                            <div class="fw-semibold">

                                                <?= htmlspecialchars(
                                                            $document['file_name']
                                                        ) ?>

                                            </div>


                                            <small class="text-muted">

                                                <?= number_format(
                                                            $document['file_size'] / 1024,
                                                            1
                                                        ) ?>

                                                KB

                                                ·

                                                Version
                                                <?= htmlspecialchars(
                                                            $document['version']
                                                        ) ?>

                                            </small>

                                        </div>

                                    </div>


                                    <div class="d-flex gap-2">

                                        <a href="<?= BASE_URL . '/' .
                                                        htmlspecialchars(
                                                            $document['file_path']
                                                        ) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">

                                            <i class="bi bi-eye"></i>

                                            View

                                        </a>


                                        <form method="POST" action="<?= BASE_URL ?>/knowledge/delete_document.php"
                                            onsubmit="
                                                        return confirm(
                                                            'Hapus document ini? File akan dihapus secara permanen.'
                                                        );
                                                    ">

                                            <input type="hidden" name="document_id"
                                                value="<?= (int) $document['id'] ?>">

                                            <input type="hidden" name="knowledge_id" value="<?= (int) $knowledge_id ?>">

                                            <button type="submit" class="btn btn-sm btn-outline-danger">

                                                <i class="bi bi-trash"></i>

                                                Delete

                                            </button>

                                        </form>

                                    </div>

                                </div>

                                <?php endforeach; ?>

                            </div>

                            <?php else: ?>

                            <div class="text-center
                                        text-muted
                                        py-3">

                                <i class="bi bi-file-earmark-x fs-3 d-block mb-2"></i>

                                <div>
                                    No documents attached.
                                </div>

                            </div>

                            <?php endif; ?>


                            <hr>


                            <!-- Upload -->

                            <form method="POST" action="<?= BASE_URL ?>/knowledge/upload_document.php"
                                enctype="multipart/form-data">

                                <input type="hidden" name="knowledge_id" value="<?= (int) $knowledge_id ?>">


                                <label for="document" class="form-label fw-semibold">

                                    Add Document

                                </label>

                                <input type="file" class="form-control" id="document" name="document" accept="
                                        .pdf,
                                        .doc,
                                        .docx,
                                        .xls,
                                        .xlsx,
                                        .ppt,
                                        .pptx,
                                        .jpg,
                                        .jpeg,
                                        .png
                                    ">

                                <div class="form-text">

                                    PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX,
                                    JPG, JPEG, PNG.
                                    Maximum 10 MB.

                                </div>


                                <button type="submit" class="btn btn-primary mt-3">

                                    <i class="bi bi-cloud-arrow-up"></i>

                                    Upload Document

                                </button>

                            </form>

                        </div>

                    </div>

                    <!-- BAGIAN BAWAH SUBMIIT DOCS -->

                    <div class="col-xl-4">

                        <div class="card mb-4">

                            <div class="card-body p-4">

                                <h5 class="fw-600 mb-2">
                                    Current Status
                                </h5>

                                <?php

                                $status_class = match (
                                    $knowledge['status']
                                ) {

                                    'Published'
                                        => 'badge-success-soft',

                                    'Rejected'
                                        => 'badge-danger-soft',

                                    default
                                        => 'badge-soft'
                                };

                                ?>

                                <span class="badge-soft <?= $status_class ?>">
                                    <?= htmlspecialchars(
                                        $knowledge['status']
                                    ) ?>
                                </span>


                                <p class="text-secondary-custom fs-12 mt-3 mb-0">

                                    <?php if (
                                        $knowledge['status'] === 'Published'
                                    ): ?>

                                    Perubahan akan menjadi revision
                                    baru dan harus melalui approval.

                                    <?php elseif (
                                        $knowledge['status'] === 'Rejected'
                                    ): ?>

                                    Setelah diperbaiki, knowledge
                                    akan dikirim kembali untuk review.

                                    <?php else: ?>

                                    Draft ini belum dipublikasikan.

                                    <?php endif; ?>

                                </p>

                            </div>

                        </div>

                        <div class="d-grid gap-2">

                            <?php if ($knowledge['status'] === 'Draft'): ?>

                            <button type="submit" name="action" value="draft" class="btn btn-outline-primary">
                                <i class="bi bi-file-earmark me-1"></i>
                                Save as Draft
                            </button>


                            <button type="submit" name="action" value="submit" class="btn btn-primary">
                                <i class="bi bi-send me-1"></i>
                                Submit for Review
                            </button>


                            <?php elseif ($knowledge['status'] === 'Rejected'): ?>

                            <button type="submit" name="action" value="submit" class="btn btn-primary">
                                <i class="bi bi-send me-1"></i>
                                Save & Resubmit
                            </button>


                            <?php elseif ($knowledge['status'] === 'Published'): ?>

                            <button type="submit" name="action" value="submit" class="btn btn-primary">
                                <i class="bi bi-send me-1"></i>
                                Save & Submit Revision
                            </button>

                            <?php endif; ?>


                            <a href="<?= BASE_URL ?>/knowledge/my-knowledge.php" class="btn btn-outline-secondary">
                                Cancel
                            </a>

                        </div>

                    </div>

                </div>

            </form>

        </div>

    </main>

</div>

<?php

require_once __DIR__ . '/../includes/footer.php';

?>