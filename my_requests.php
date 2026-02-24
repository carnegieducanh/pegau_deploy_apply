<?php
require_once __DIR__ . '/includes/bootstrap.php';
requireLogin();

$user       = getCurrentUser();
$pageTitle  = '申請履歴';
$activePage = 'history';

// Filters
$filterStatus = $_GET['status'] ?? '';
$filterType   = (int)($_GET['type'] ?? 0);
$filterMonth  = $_GET['month'] ?? '';  // YYYY-MM

// Build query
$where  = ['lr.user_id = ?'];
$params = [$user['id']];

if ($filterStatus && in_array($filterStatus, ['pending', 'approved', 'rejected'])) {
    $where[]  = 'lr.status = ?';
    $params[] = $filterStatus;
}
if ($filterType > 0) {
    $where[]  = 'lr.leave_type_id = ?';
    $params[] = $filterType;
}
if ($filterMonth && preg_match('/^\d{4}-\d{2}$/', $filterMonth)) {
    $where[]  = 'DATE_FORMAT(lr.start_date, "%Y-%m") = ?';
    $params[] = $filterMonth;
}

$sql = "
    SELECT lr.*, lt.name_jp AS type_name
    FROM leave_requests lr
    JOIN leave_types lt ON lt.id = lr.leave_type_id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY lr.created_at DESC
";

$stmt = getDB()->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll();

$leaveTypes = getLeaveTypes();

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-title">&#128337; 申請履歴</div>

<!-- Filter form -->
<div class="card" style="margin-bottom:16px;">
  <div class="card-body" style="padding:16px;">
    <form method="GET" style="display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;">
      <div>
        <label style="font-size:11px;font-weight:700;color:#757575;display:block;margin-bottom:4px;">月</label>
        <input type="month" name="month" class="form-control" style="width:160px;"
               value="<?= h($filterMonth) ?>" placeholder="年月を選択">
      </div>
      <div>
        <label style="font-size:11px;font-weight:700;color:#757575;display:block;margin-bottom:4px;">種別</label>
        <select name="type" class="form-control" style="width:180px;">
          <option value="">すべて</option>
          <?php foreach ($leaveTypes as $lt): ?>
          <option value="<?= $lt['id'] ?>" <?= $filterType == $lt['id'] ? 'selected' : '' ?>>
            <?= h($lt['name_jp']) ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label style="font-size:11px;font-weight:700;color:#757575;display:block;margin-bottom:4px;">ステータス</label>
        <select name="status" class="form-control" style="width:130px;">
          <option value="">すべて</option>
          <option value="pending"  <?= $filterStatus === 'pending'  ? 'selected' : '' ?>>審査中</option>
          <option value="approved" <?= $filterStatus === 'approved' ? 'selected' : '' ?>>承認済</option>
          <option value="rejected" <?= $filterStatus === 'rejected' ? 'selected' : '' ?>>却下</option>
        </select>
      </div>
      <button type="submit" class="btn btn-primary btn-sm">検索</button>
      <a href="<?= APP_URL ?>/my_requests.php" class="btn btn-outline btn-sm">クリア</a>
    </form>
  </div>
</div>

<!-- Results -->
<div class="card">
  <div class="card-header">
    &#128202; 申請一覧
    <span class="sub"><?= count($requests) ?> 件</span>
  </div>
  <div class="card-body" style="padding:0;">
    <?php if (empty($requests)): ?>
      <div style="padding:40px;text-align:center;color:#999;">
        <div style="font-size:40px;margin-bottom:12px;">&#128203;</div>
        該当する申請がありません
      </div>
    <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>#</th>
            <th>種別</th>
            <th>開始日</th>
            <th>終了日</th>
            <th>日数</th>
            <th>ステータス</th>
            <th>管理者コメント</th>
            <th>申請日時</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($requests as $req): ?>
          <tr>
            <td style="color:#999;font-size:12px;">#<?= $req['id'] ?></td>
            <td><?= h($req['type_name']) ?></td>
            <td><?= fmtDate($req['start_date']) ?></td>
            <td><?= fmtDate($req['end_date']) ?></td>
            <td><?= daysBetween($req['start_date'], $req['end_date']) ?>日</td>
            <td><?= statusBadge($req['status']) ?></td>
            <td>
              <?php if ($req['admin_comment']): ?>
                <span title="<?= h($req['admin_comment']) ?>"
                      style="color:#555;font-size:12px;cursor:help;">
                  <?= h(mb_strimwidth($req['admin_comment'], 0, 30, '...')) ?>
                </span>
              <?php else: ?>
                <span style="color:#ccc;">―</span>
              <?php endif; ?>
            </td>
            <td style="font-size:12px;color:#777;"><?= fmtDateTime($req['created_at']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
