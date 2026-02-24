<?php
define('IS_ADMIN', true);
require_once __DIR__ . '/../includes/bootstrap.php';
requireAdmin();

$pageTitle  = '通知履歴';
$activePage = 'history';

$db = getDB();

// Filters
$filterType   = $_GET['type']   ?? '';    // submitted/approved/rejected
$filterStatus = $_GET['status'] ?? '';    // sent/failed
$filterMonth  = $_GET['month']  ?? '';    // YYYY-MM

$where  = ['1=1'];
$params = [];

if ($filterType && in_array($filterType, ['submitted','approved','rejected'])) {
    $where[]  = 'n.notification_type = ?';
    $params[] = $filterType;
}
if ($filterStatus && in_array($filterStatus, ['sent','failed'])) {
    $where[]  = 'n.status = ?';
    $params[] = $filterStatus;
}
if ($filterMonth && preg_match('/^\d{4}-\d{2}$/', $filterMonth)) {
    $where[]  = "DATE_FORMAT(n.sent_at, '%Y-%m') = ?";
    $params[] = $filterMonth;
}

$whereSQL = implode(' AND ', $where);

$stmt = $db->prepare("
    SELECT n.*, u.name AS employee_name, lt.name_jp AS type_name,
           lr.start_date, lr.status AS req_status
    FROM notifications n
    JOIN leave_requests lr ON lr.id = n.leave_request_id
    JOIN users u ON u.id = lr.user_id
    JOIN leave_types lt ON lt.id = lr.leave_type_id
    WHERE $whereSQL
    ORDER BY n.sent_at DESC
    LIMIT 200
");
$stmt->execute($params);
$history = $stmt->fetchAll();

require_once __DIR__ . '/header.php';
?>

<!-- Filters -->
<div class="filter-bar">
  <form method="GET" style="display:contents;">
    <div class="filter-group">
      <label>月</label>
      <input type="month" name="month" value="<?= h($filterMonth) ?>">
    </div>
    <div class="filter-group">
      <label>通知種別</label>
      <select name="type">
        <option value="">すべて</option>
        <option value="submitted" <?= $filterType === 'submitted' ? 'selected' : '' ?>>申請受付</option>
        <option value="approved"  <?= $filterType === 'approved'  ? 'selected' : '' ?>>承認</option>
        <option value="rejected"  <?= $filterType === 'rejected'  ? 'selected' : '' ?>>却下</option>
      </select>
    </div>
    <div class="filter-group">
      <label>送信ステータス</label>
      <select name="status">
        <option value="">すべて</option>
        <option value="sent"   <?= $filterStatus === 'sent'   ? 'selected' : '' ?>>送信済</option>
        <option value="failed" <?= $filterStatus === 'failed' ? 'selected' : '' ?>>失敗</option>
      </select>
    </div>
    <button type="submit" class="btn btn-primary btn-sm">検索</button>
    <a href="<?= ADMIN_URL ?>/history.php" class="btn btn-outline btn-sm">クリア</a>
  </form>
</div>

<!-- Stats -->
<?php
$sentCount   = count(array_filter($history, fn($r) => $r['status'] === 'sent'));
$failedCount = count(array_filter($history, fn($r) => $r['status'] === 'failed'));
?>
<div class="stat-grid" style="margin-bottom:20px;">
  <div class="stat-card green">
    <div class="stat-label">送信済</div>
    <div class="stat-value"><?= $sentCount ?></div>
  </div>
  <div class="stat-card red">
    <div class="stat-label">送信失敗</div>
    <div class="stat-value"><?= $failedCount ?></div>
  </div>
  <div class="stat-card blue">
    <div class="stat-label">合計</div>
    <div class="stat-value"><?= count($history) ?></div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <span class="card-title">&#128393; 通知ログ</span>
    <span style="font-size:13px;color:#757575;"><?= count($history) ?> 件（最大200件）</span>
  </div>
  <div class="card-body" style="padding:0;">
    <?php if (empty($history)): ?>
      <div style="padding:40px;text-align:center;color:#bbb;">
        通知履歴がありません
      </div>
    <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>#</th>
            <th>申請#</th>
            <th>申請者</th>
            <th>休暇種別</th>
            <th>開始日</th>
            <th>通知種別</th>
            <th>宛先メール</th>
            <th>送信日時</th>
            <th>ステータス</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($history as $n): ?>
          <tr>
            <td style="color:#999;font-size:12px;"><?= $n['id'] ?></td>
            <td>
              <a href="<?= ADMIN_URL ?>/request_detail.php?id=<?= $n['leave_request_id'] ?>">
                #<?= $n['leave_request_id'] ?>
              </a>
            </td>
            <td><?= h($n['employee_name']) ?></td>
            <td><?= h($n['type_name']) ?></td>
            <td><?= fmtDate($n['start_date']) ?></td>
            <td>
              <?php
              $nLabel = match($n['notification_type']) {
                  'submitted' => '<span class="badge badge-info">申請受付</span>',
                  'approved'  => '<span class="badge badge-success">承認</span>',
                  'rejected'  => '<span class="badge badge-danger">却下</span>',
                  default     => '<span class="badge">' . h($n['notification_type']) . '</span>',
              };
              echo $nLabel;
              ?>
            </td>
            <td style="font-size:12px;"><?= h($n['recipient_email']) ?></td>
            <td style="font-size:12px;color:#777;"><?= fmtDateTime($n['sent_at']) ?></td>
            <td>
              <?php if ($n['status'] === 'sent'): ?>
                <span class="badge badge-success">送信済</span>
              <?php else: ?>
                <span class="badge badge-danger" title="<?= h($n['error_message'] ?? '') ?>">
                  失敗
                </span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
