<?php
require_once __DIR__ . '/includes/bootstrap.php';
requireLogin();

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . APP_URL . '/index.php');
    exit;
}

checkCSRF();

$user   = getCurrentUser();
$errors = [];

// ── 1. Collect & validate inputs ─────────────────────────────

$leaveTypeId = (int)($_POST['leave_type_id'] ?? 0);
$startDate   = trim($_POST['start_date'] ?? '');
$endDate     = trim($_POST['end_date']   ?? '');
$startTime   = trim($_POST['start_time'] ?? '');
$endTime     = trim($_POST['end_time']   ?? '');
$reason      = trim($_POST['reason']     ?? '');

// Leave type
if ($leaveTypeId <= 0) {
    $errors[] = '休暇種別を選択してください。';
    $leaveType = null;
} else {
    $leaveType = getLeaveType($leaveTypeId);
    if (!$leaveType || !$leaveType['is_active']) {
        $errors[] = '無効な休暇種別です。';
        $leaveType = null;
    }
}

// Start date
if ($startDate === '') {
    $errors[] = '開始日を入力してください。';
} elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate) || !strtotime($startDate)) {
    $errors[] = '開始日の形式が正しくありません。';
}

// End date
if ($endDate === '') {
    $errors[] = '終了日を入力してください。';
} elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate) || !strtotime($endDate)) {
    $errors[] = '終了日の形式が正しくありません。';
} elseif ($startDate !== '' && $endDate < $startDate) {
    $errors[] = '終了日は開始日以降の日付を選択してください。';
}

// Single-day types: force end_date = start_date
if ($leaveType && $leaveType['is_single_day'] && $startDate !== '') {
    $endDate = $startDate;
}

// Time validation
if ($leaveType && $leaveType['requires_time']) {
    if ($leaveType['code'] === 'late_arrival' && $startTime === '') {
        $errors[] = '遅刻の場合は出勤予定時刻を入力してください。';
    }
    if ($leaveType['code'] === 'early_departure' && $endTime === '') {
        $errors[] = '早退の場合は退社予定時刻を入力してください。';
    }
}

// ── 2. File upload ─────────────────────────────────────────────

$attachmentPath = null;
$attachmentOrigName = null;

if (!empty($_FILES['attachment']) && $_FILES['attachment']['error'] !== UPLOAD_ERR_NO_FILE) {
    $uploadResult = uploadFile($_FILES['attachment']);
    if (!$uploadResult['success']) {
        $errors[] = $uploadResult['error'];
    } else {
        $attachmentPath    = $uploadResult['path'];
        $attachmentOrigName = $uploadResult['original_name'];
    }
}

// ── 3. If errors, show form again ──────────────────────────────

if ($errors) {
    setFlash('error', implode(' / ', $errors));
    // Redirect back; post data won't survive – just show error
    header('Location: ' . APP_URL . '/index.php');
    exit;
}

// ── 4. Insert into DB ─────────────────────────────────────────

try {
    $db = getDB();
    $stmt = $db->prepare("
        INSERT INTO leave_requests
            (user_id, leave_type_id, start_date, end_date, start_time, end_time,
             reason, attachment_path, attachment_original_name, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')
    ");
    $stmt->execute([
        $user['id'],
        $leaveTypeId,
        $startDate,
        $endDate,
        $startTime   ?: null,
        $endTime     ?: null,
        $reason      ?: null,
        $attachmentPath,
        $attachmentOrigName,
    ]);

    $requestId = (int)$db->lastInsertId();

    // ── 5. Send notification email ─────────────────────────────
    // Fetch full user row for email
    $uStmt = $db->prepare('SELECT * FROM users WHERE id = ?');
    $uStmt->execute([$user['id']]);
    $fullUser = $uStmt->fetch();

    notifySubmitted($requestId, $fullUser, $leaveType);

    // ── 6. Redirect to confirmation ────────────────────────────
    $_SESSION['last_request_id'] = $requestId;
    header('Location: ' . APP_URL . '/confirm.php?id=' . $requestId);
    exit;

} catch (PDOException $e) {
    error_log('[SUBMIT] DB error: ' . $e->getMessage());
    setFlash('error', 'データベースエラーが発生しました。管理者にお問い合わせください。');
    header('Location: ' . APP_URL . '/index.php');
    exit;
}
