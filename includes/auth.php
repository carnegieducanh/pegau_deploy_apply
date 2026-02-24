<?php
// ============================================================
// Authentication helpers
// ============================================================

/**
 * Redirect to login if not authenticated.
 */
function requireLogin(): void
{
    if (empty($_SESSION['user_id'])) {
        $redirect = urlencode($_SERVER['REQUEST_URI'] ?? '/');
        header('Location: ' . APP_URL . '/login.php?redirect=' . $redirect);
        exit;
    }
}

/**
 * Redirect to home if not admin/superadmin.
 */
function requireAdmin(): void
{
    requireLogin();
    if (!in_array($_SESSION['user_role'] ?? '', ['admin', 'superadmin'], true)) {
        header('Location: ' . APP_URL . '/index.php');
        exit;
    }
}

/**
 * Returns current user array or null.
 */
function getCurrentUser(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    return [
        'id'          => $_SESSION['user_id'],
        'name'        => $_SESSION['user_name'],
        'email'       => $_SESSION['user_email'],
        'role'        => $_SESSION['user_role'],
        'department'  => $_SESSION['user_department'] ?? '',
        'employee_id' => $_SESSION['user_employee_id'] ?? '',
    ];
}

function isLoggedIn(): bool
{
    return !empty($_SESSION['user_id']);
}

function isAdmin(): bool
{
    return in_array($_SESSION['user_role'] ?? '', ['admin', 'superadmin'], true);
}

/**
 * Store user data in session after successful login.
 */
function loginUser(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id']          = $user['id'];
    $_SESSION['user_name']        = $user['name'];
    $_SESSION['user_email']       = $user['email'];
    $_SESSION['user_role']        = $user['role'];
    $_SESSION['user_department']  = $user['department'] ?? '';
    $_SESSION['user_employee_id'] = $user['employee_id'];
}

/**
 * Destroy session and clear cookie.
 */
function logoutUser(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
