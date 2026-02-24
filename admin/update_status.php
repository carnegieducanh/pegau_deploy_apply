<?php
define('IS_ADMIN', true);
require_once __DIR__ . '/../includes/bootstrap.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . ADMIN_URL . '/requests.php');
    exit;
}

checkCSRF();

$requestId   = (int)($_POST['request_id'] ?? 0);
$action      = $_POST['action'] ?? '';
$adminComment = trim($_POST['admin_comment'] ?? '');
$adminUser   = getCurrentUser();

if ($requestId <= 0 || !in_array($action, ['approve', 'reject', 'pending'])) {
    setFlash('error', '不正なリクエストです。');
    header('Location: ' . ADMIN_URL . '/requests.php');
    exit;
}

$db = getDB();

// Fetch request + user info
$stmt = $db->prepare("
    SELECT lr.*, u.name AS employee_name, u.email AS employee_email
    FROM leave_requests lr
    JOIN users u ON u.id = lr.user_id
    WHERE lr.id = ?
");
$stmt->execute([$requestId]);
$req = $stmt->fetch();

if (!$req) {
    setFlash('error', '申請が見つかりません。');
    header('Location: ' . ADMIN_URL . '/requests.php');
    exit;
}

// Map action to status
$newStatus = match ($action) {
    'approve' => 'approved',
    'reject'  => 'rejected',
    'pending' => 'pending',
    default   => null,
};

if (!$newStatus) {
    setFlash('error', '無効なアクションです。');
    header('Location: ' . ADMIN_URL . '/request_detail.php?id=' . $requestId);
    exit;
}

// Validate: rejection requires comment
if ($action === 'reject' && $adminComment === '') {
    setFlash('error', '却下理由を入力してください。');
    header('Location: ' . ADMIN_URL . '/request_detail.php?id=' . $requestId);
    exit;
}

try {
    $updateStmt = $db->prepare("
        UPDATE leave_requests
        SET status        = ?,
            admin_comment = ?,
            reviewed_by   = ?,
            reviewed_at   = NOW(),
            updated_at    = NOW()
        WHERE id = ?
    ");
    $updateStmt->execute([
        $newStatus,
        $adminComment ?: null,
        $adminUser['id'],
        $requestId,
    ]);

    // Send email notification (not for pending reset)
    if ($newStatus !== 'pending') {
        $userArr = [
            'name'  => $req['employee_name'],
            'email' => $req['employee_email'],
        ];
        notifyStatusChange($requestId, $userArr, $newStatus, $adminComment);
    }

    $label = match ($newStatus) {
        'approved' => '承認しました',
        'rejected' => '却下しました',
        'pending'  => '審査中に戻しました',
    };

    setFlash('success', "申請 #{$requestId} を{$label}。");

} catch (PDOException $e) {
    error_log('[UPDATE_STATUS] ' . $e->getMessage());
    setFlash('error', 'データベースエラーが発生しました。');
}

header('Location: ' . ADMIN_URL . '/request_detail.php?id=' . $requestId);
exit;
