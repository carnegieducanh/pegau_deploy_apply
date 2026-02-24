<?php
// ============================================================
// Bootstrap – included at the top of every page
// ============================================================

// __DIR__ luôn là thư mục includes/ → project root luôn là một cấp trên
$_root = __DIR__ . '/../';

require_once $_root . 'config/config.php';
require_once $_root . 'config/database.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/mailer.php';

// Start session once
// session_name() phải gọi TRƯỚC session_start()
session_name(SESSION_NAME);
if (session_status() === PHP_SESSION_NONE) {
    // Dùng cú pháp positional để tương thích PHP 7.1+
    session_set_cookie_params(
        0,       // lifetime: 0 = hết khi đóng browser
        '/',     // path
        '',      // domain: mặc định
        false,   // secure: true nếu dùng HTTPS
        true     // httponly
    );
    session_start();
}
