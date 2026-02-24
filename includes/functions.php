<?php
// ============================================================
// General helper functions
// ============================================================

/** Escape output */
function h(string $str): string
{
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

/** Format date to Japanese style */
function fmtDate(?string $date): string
{
    if (!$date) return '―';
    return date('Y年m月d日', strtotime($date));
}

/** Format datetime to Japanese style */
function fmtDateTime(?string $dt): string
{
    if (!$dt) return '―';
    return date('Y年m月d日 H:i', strtotime($dt));
}

/** Status badge HTML */
function statusBadge(string $status): string
{
    return match ($status) {
        'pending'  => '<span class="badge badge-warning">審査中</span>',
        'approved' => '<span class="badge badge-success">承認済</span>',
        'rejected' => '<span class="badge badge-danger">却下</span>',
        default    => '<span class="badge">不明</span>',
    };
}

/** Status label (Japanese text only) */
function statusLabel(string $status): string
{
    return match ($status) {
        'pending'  => '審査中',
        'approved' => '承認済',
        'rejected' => '却下',
        default    => '不明',
    };
}

/**
 * Handle a file upload safely.
 * Returns ['success'=>true, 'path'=>..., 'original_name'=>...]
 *      or ['success'=>false, 'error'=>...]
 */
function uploadFile(array $file): array
{
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['success' => true, 'path' => null, 'original_name' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'ファイルアップロードに失敗しました。(コード:' . $file['error'] . ')'];
    }

    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'error' => 'ファイルサイズは5MB以下にしてください。'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXTENSIONS, true)) {
        return ['success' => false, 'error' => '許可されているファイル形式: JPG / PNG / PDF のみです。'];
    }

    // Validate MIME via finfo
    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    if (!in_array($mimeType, ALLOWED_MIME_TYPES, true)) {
        return ['success' => false, 'error' => 'ファイルの内容が許可されていない形式です。'];
    }

    // Random safe filename
    $safeName   = bin2hex(random_bytes(16)) . '.' . $ext;
    $uploadPath = UPLOAD_DIR . $safeName;

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
        return ['success' => false, 'error' => 'ファイルの保存に失敗しました。サーバー権限を確認してください。'];
    }

    return [
        'success'       => true,
        'path'          => $safeName,
        'original_name' => basename($file['name']),
    ];
}

/** Fetch all active leave types ordered by sort_order */
function getLeaveTypes(): array
{
    $stmt = getDB()->query('SELECT * FROM leave_types WHERE is_active = 1 ORDER BY sort_order');
    return $stmt->fetchAll();
}

/** Fetch a single leave type by ID */
function getLeaveType(int $id): ?array
{
    $stmt = getDB()->prepare('SELECT * FROM leave_types WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/** Count days between two dates (inclusive) */
function daysBetween(string $start, string $end): int
{
    $s = new DateTime($start);
    $e = new DateTime($end);
    return (int)$s->diff($e)->days + 1;
}

/** Flash message helpers */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'msg' => $message];
}

function getFlash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function renderFlash(): string
{
    $f = getFlash();
    if (!$f) return '';
    $cls = match ($f['type']) {
        'success' => 'alert-success',
        'error'   => 'alert-danger',
        'warning' => 'alert-warning',
        default   => 'alert-info',
    };
    return '<div class="alert ' . $cls . '">' . h($f['msg']) . '</div>';
}

/** Get all departments from users table */
function getDepartments(): array
{
    $stmt = getDB()->query('SELECT DISTINCT department FROM users WHERE department IS NOT NULL ORDER BY department');
    return array_column($stmt->fetchAll(), 'department');
}

/** Get all employees (role=employee) */
function getEmployees(): array
{
    $stmt = getDB()->query("SELECT id, employee_id, name, department FROM users WHERE role = 'employee' AND is_active = 1 ORDER BY name");
    return $stmt->fetchAll();
}
