<?php
// ============================================================
// CSRF Token helpers
// ============================================================

function generateCSRFToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCSRFToken(string $token): bool
{
    if (empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Renders a hidden <input> with the CSRF token.
 */
function csrfField(): string
{
    $token = generateCSRFToken();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Call at the top of any POST handler.
 * Terminates on failure, regenerates token on success.
 */
function checkCSRF(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!validateCSRFToken($token)) {
        http_response_code(403);
        die('<h2>403 Forbidden</h2><p>不正なリクエストです。ブラウザの戻るボタンで戻り、再度お試しください。</p>');
    }
    // Rotate token after each use
    unset($_SESSION['csrf_token']);
}
