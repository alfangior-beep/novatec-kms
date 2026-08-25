<?php

/**
 * Novatec Knowledge Hub
 * Application Configuration
 */

// =========================================================
// APPLICATION
// =========================================================

define('APP_NAME', 'Novatec Knowledge Hub');
define('APP_TAGLINE', 'Knowledge That Drives Innovation');


// =========================================================
// BASE URL
// =========================================================
//
// Untuk Laragon:
// http://localhost/myweb/novatec-kms2
//

define('BASE_URL', 'http://localhost/myweb/novatec-kms2');


// =========================================================
// TIMEZONE
// =========================================================

date_default_timezone_set('Asia/Jakarta');


// =========================================================
// CONTACT
// =========================================================

define('COMPANY_NAME', 'PT Novatec Electrindo');

define('WHATSAPP_NUMBER', '6288809412963');

define('CONTACT_EMAIL', 'support@novatec.local');


// =========================================================
// UPLOAD
// =========================================================

define('MAX_FILE_SIZE', 20 * 1024 * 1024); // 20 MB

define(
    'UPLOAD_DOCUMENT_PATH',
    __DIR__ . '/../uploads/documents/'
);

define(
    'UPLOAD_KNOWLEDGE_PATH',
    __DIR__ . '/../uploads/knowledge/'
);


// =========================================================
// SESSION
// =========================================================

define('SESSION_NAME', 'NOVATEC_KMS_SESSION');


// =========================================================
// APPLICATION STATUS
// =========================================================

define('APP_ENV', 'development');


// =========================================================
// DISPLAY ERROR
// =========================================================
//
// Development : true
// Production  : false
//

if (APP_ENV === 'development') {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    error_reporting(0);
}