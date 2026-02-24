<?php
require_once __DIR__ . '/includes/bootstrap.php';
requireLogin();

$user      = getCurrentUser();
$requestId = (int)($_GET['id'] ?? 0);

// Security: only allow viewing own request (or admins)
$stmt = getDB()->prepare("
    SELECT lr.*, lt.name_jp AS type_name, lt.name_en AS type_en
    FROM leave_requests lr
    JOIN leave_types lt ON lt.id = lr.leave_type_id
    WHERE lr.id = ?
");
$stmt->execute([$requestId]);
$req = $stmt->fetch();

if (!$req || ($req['user_id'] != $user['id'] && !isAdmin())) {
    header('Location: ' . APP_URL . '/index.php');
    exit;
}

$pageTitle  = '申請完了';
$activePage = 'form';

require_once __DIR__ . '/includes/header.php';
?>

<div class="card">
  <div class="card-header">
    &#10003; 申請完了
  </div>
  <div class="card-body">
    <div class="confirm-box">
      <div class="confirm-icon">&#127881;</div>
      <h2>申請を受け付けました</h2>
      <p style="color:#757575;margin-top:8px;">
        休暇申請が正常に登録されました。管理者が確認後、結果をご連絡します。
      </p>

      <table class="info-table" style="max-width:500px;margin:24px auto;">
        <tr>
          <th>申請番号</th>
          <td><strong style="color:#1565C0;font-size:18px;">#<?= $req['id'] ?></strong></td>
        </tr>
        <tr>
          <th>休暇種別</th>
          <td><?= h($req['type_name']) ?></td>
        </tr>
        <tr>
          <th>開始日</th>
          <td><?= fmtDate($req['start_date']) ?></td>
        </tr>
        <tr>
          <th>終了日</th>
          <td><?= fmtDate($req['end_date']) ?></td>
        </tr>
        <?php if ($req['start_time']): ?>
        <tr>
          <th>出勤予定時刻</th>
          <td><?= h($req['start_time']) ?></td>
        </tr>
        <?php endif; ?>
        <?php if ($req['end_time']): ?>
        <tr>
          <th>退社予定時刻</th>
          <td><?= h($req['end_time']) ?></td>
        </tr>
        <?php endif; ?>
        <?php if ($req['reason']): ?>
        <tr>
          <th>理由</th>
          <td><?= h($req['reason']) ?></td>
        </tr>
        <?php endif; ?>
        <tr>
          <th>添付ファイル</th>
          <td><?= $req['attachment_path'] ? h($req['attachment_original_name']) : 'なし' ?></td>
        </tr>
        <tr>
          <th>ステータス</th>
          <td><?= statusBadge($req['status']) ?></td>
        </tr>
        <tr>
          <th>申請日時</th>
          <td><?= fmtDateTime($req['created_at']) ?></td>
        </tr>
      </table>

      <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-top:8px;">
        <a href="<?= APP_URL ?>/index.php" class="btn btn-primary">
          &#128203; 新規申請
        </a>
        <a href="<?= APP_URL ?>/my_requests.php" class="btn btn-secondary">
          &#128337; 申請履歴を見る
        </a>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
