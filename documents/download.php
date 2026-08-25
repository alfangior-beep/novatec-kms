<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$document_id = (int) ($_GET['id'] ?? 0);

if ($document_id <= 0) {
    http_response_code(400);
    exit('Invalid document.');
}

try {

    $stmt = $pdo->prepare(
        "SELECT
            id,
            file_name,
            file_path,
            file_size,
            mime_type,
            knowledge_id
         FROM documents
         WHERE id = :id
         LIMIT 1"
    );

    $stmt->execute([
        'id' => $document_id
    ]);

    $document = $stmt->fetch();

    if (!$document) {
        http_response_code(404);
        exit('Document not found.');
    }

    /*
    |--------------------------------------------------------------------------
    | Resolve physical file path
    |--------------------------------------------------------------------------
    */

    $relative_path = ltrim(
        str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $document['file_path']),
        DIRECTORY_SEPARATOR
    );

    $file_path = realpath(
        __DIR__ . '/../' . $relative_path
    );

    $upload_root = realpath(
        __DIR__ . '/../uploads'
    );

    /*
    |--------------------------------------------------------------------------
    | Security Validation
    |--------------------------------------------------------------------------
    */

    if (
        $file_path === false ||
        $upload_root === false ||
        !is_file($file_path)
    ) {
        http_response_code(404);
        exit('File not found.');
    }

    if (
        strpos(
            $file_path,
            $upload_root . DIRECTORY_SEPARATOR
        ) !== 0
    ) {
        http_response_code(403);
        exit('Access denied.');
    }

    /*
    |--------------------------------------------------------------------------
    | Download
    |--------------------------------------------------------------------------
    */

    $download_name = basename($document['file_name']);

    $mime_type = $document['mime_type'];

    if (!$mime_type) {
        $mime_type = 'application/octet-stream';
    }

    header('Content-Description: File Transfer');
    header('Content-Type: ' . $mime_type);
    header(
        'Content-Disposition: attachment; filename="' .
        str_replace('"', '', $download_name) .
        '"'
    );
    header('Content-Length: ' . filesize($file_path));
    header('Cache-Control: private, must-revalidate');
    header('Pragma: public');

    readfile($file_path);
    exit;

} catch (PDOException $e) {

    http_response_code(500);
    exit('Unable to download document.');
}