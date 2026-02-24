<?php
// ============================================================
// Application Configuration
// ============================================================

define('APP_NAME',    'PegaU 休暇管理システム');
define('APP_VERSION', '1.0.0');

// Base URL – change to match your server setup
// define('APP_URL',   'http://localhost/pegaU_project');
define('APP_URL', 'http://pegau.infinityfreeapp.com');
define('ADMIN_URL', APP_URL . '/admin');

// Session
define('SESSION_NAME', 'pegu_sess');

// File Upload
define('UPLOAD_DIR',        __DIR__ . '/../uploads/');
define('UPLOAD_URL',        APP_URL . '/uploads/');
define('MAX_FILE_SIZE',     5 * 1024 * 1024);           // 5 MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'pdf']);
define('ALLOWED_MIME_TYPES', [
    'image/jpeg',
    'image/png',
    'application/pdf',
]);

// Email (set MAIL_ENABLED = true and configure SMTP if you want real emails)
define('MAIL_ENABLED',   false);
define('MAIL_FROM',      'noreply@pegatron.jp');
define('MAIL_FROM_NAME', 'PegaU HR System');

// Timezone
date_default_timezone_set('Asia/Tokyo');

// Error display (set false in production)
// ini_set('display_errors', 1);
// error_reporting(E_ALL);

// TẮT hiển thị lỗi khi production
ini_set('display_errors', 0);
error_reporting(0);
