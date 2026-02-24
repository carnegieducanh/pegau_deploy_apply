<?php
// ============================================================
// PDO Database Connection (singleton)
// ============================================================

function getDB(): PDO
{
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    // ── Edit these to match your XAMPP / MySQL setup ──────────
    // $host    = '127.0.0.1';
    // $port    = '3306';
    // $dbname  = 'pegau_project';
    // $username = 'root';
    // $password = '';          // XAMPP default: empty password
    // ──────────────────────────────────────────────────────────

    // ── Edit these to match your infinityfree / MySQL setup ──────────
    $host    = 'sql102.infinityfree.com';
    $port    = '3306';
    $dbname  = 'if0_41225176_pegau_db';
    $username = 'if0_41225176';
    $password = 'uSPpv6YK4kLafaY';
    // ──────────────────────────────────────────────────────────

    $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
    ];

    try {
        $pdo = new PDO($dsn, $username, $password, $options);
    } catch (PDOException $e) {
        error_log('[DB] Connection failed: ' . $e->getMessage());
        http_response_code(500);
        die('<h2>データベース接続エラー</h2><p>管理者にお問い合わせください。</p>');
    }

    return $pdo;
}
