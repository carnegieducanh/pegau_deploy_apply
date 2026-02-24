<?php
define('IS_ADMIN', true);
require_once __DIR__ . '/../includes/bootstrap.php';
requireAdmin();

$pageTitle  = 'ダッシュボード';
$activePage = 'dashboard';

$db = getDB();

// ── Summary stats ──────────────────────────────────
$thisMonth = date('Y-m');
$lastMonth = date('Y-m', strtotime('first day of last month'));

// Total this month
$totalMonth = (int)$db->prepare("
    SELECT COUNT(*) FROM leave_requests
    WHERE DATE_FORMAT(start_date, '%Y-%m') = ?
")->execute([$thisMonth]) ? $db->query("
    SELECT COUNT(*) FROM leave_requests
    WHERE DATE_FORMAT(start_date, '%Y-%m') = '$thisMonth'
")->fetchColumn() : 0;

// Use a single query approach
$stmt = $db->query("
    SELECT
        COUNT(*) AS total,
        SUM(status='pending')  AS pending,
        SUM(status='approved') AS approved,
        SUM(status='rejected') AS rejected,
        SUM(DATE_FORMAT(start_date,'%Y-%m') = '$thisMonth') AS this_month
    FROM leave_requests
");
$summary = $stmt->fetch();

// Pending requests (oldest first)
$pending = $db->query("
    SELECT lr.*, u.name AS employee_name, u.department,
           lt.name_jp AS type_name
    FROM leave_requests lr
    JOIN users u ON u.id = lr.user_id
    JOIN leave_types lt ON lt.id = lr.leave_type_id
    WHERE lr.status = 'pending'
    ORDER BY lr.created_at ASC
    LIMIT 10
")->fetchAll();

// Recent approved/rejected
$recent = $db->query("
    SELECT lr.*, u.name AS employee_name, lt.name_jp AS type_name,
           admin.name AS reviewer_name
    FROM leave_requests lr
    JOIN users u ON u.id = lr.user_id
    JOIN leave_types lt ON lt.id = lr.leave_type_id
    LEFT JOIN users admin ON admin.id = lr.reviewed_by
    WHERE lr.status != 'pending'
    ORDER BY lr.reviewed_at DESC
")->fetchAll();

require_once __DIR__ . '/header.php';
?>

<!-- Stat cards -->
<div class="stat-grid">
  <div class="stat-card orange">
    <div class="stat-label">審査中</div>
    <div class="stat-value"><?= (int)$summary['pending'] ?></div>
    <div class="stat-sub">対応が必要です</div>
  </div>
  <div class="stat-card green">
    <div class="stat-label">承認済（全期間）</div>
    <div class="stat-value"><?= (int)$summary['approved'] ?></div>
    <div class="stat-sub">承認した申請</div>
  </div>
  <div class="stat-card red">
    <div class="stat-label">却下（全期間）</div>
    <div class="stat-value"><?= (int)$summary['rejected'] ?></div>
    <div class="stat-sub">却下した申請</div>
  </div>
  <div class="stat-card blue">
    <div class="stat-label">今月の申請数</div>
    <div class="stat-value"><?= (int)$summary['this_month'] ?></div>
    <div class="stat-sub"><?= date('Y年m月') ?></div>
  </div>
  <div class="stat-card purple">
    <div class="stat-label">全申請数</div>
    <div class="stat-value"><?= (int)$summary['total'] ?></div>
    <div class="stat-sub">累計</div>
  </div>
</div>

<!-- Pending requests -->
<div class="card">
  <div class="card-header">
    <span class="card-title">&#9888; 審査待ち申請</span>
    <?php if (count($pending) >= 10): ?>
      <a href="<?= ADMIN_URL ?>/requests.php?status=pending" class="btn btn-sm btn-outline">すべて見る</a>
    <?php endif; ?>
  </div>
  <div class="card-body" style="padding:0;">
    <?php if (empty($pending)): ?>
      <div style="padding:30px;text-align:center;color:#bbb;">
        <div style="font-size:36px;margin-bottom:8px;">&#10003;</div>
        審査待ちの申請はありません
      </div>
    <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>#</th>
            <th>申請者</th>
            <th>部署</th>
            <th>種別</th>
            <th>開始日</th>
            <th>終了日</th>
            <th>申請日</th>
            <th>操作</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($pending as $r): ?>
          <tr>
            <td style="color:#999;font-size:12px;">#<?= $r['id'] ?></td>
            <td><strong><?= h($r['employee_name']) ?></strong></td>
            <td><?= h($r['department']) ?></td>
            <td><?= h($r['type_name']) ?></td>
            <td><?= fmtDate($r['start_date']) ?></td>
            <td><?= fmtDate($r['end_date']) ?></td>
            <td style="font-size:12px;color:#777;"><?= fmtDateTime($r['created_at']) ?></td>
            <td>
              <a href="<?= ADMIN_URL ?>/request_detail.php?id=<?= $r['id'] ?>"
                 class="btn btn-sm btn-primary">確認</a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- Recent reviewed -->
<?php if (!empty($recent)): ?>
<div class="card">
  <div class="card-header">
    <span class="card-title">&#128338; 最近の処理履歴</span>
    <button class="btn btn-sm btn-outline" id="recentToggle" data-target="recentBody">すべて見る</button>
  </div>
  <div class="card-body" id="recentBody" style="padding:0;">
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>#</th>
            <th>申請者</th>
            <th>種別</th>
            <th>開始日</th>
            <th>ステータス</th>
            <th>処理者</th>
            <th>処理日時</th>
          </tr>
        </thead>
        <tbody id="recentTbody">
          <?php foreach ($recent as $r): ?>
          <tr>
            <td style="color:#999;font-size:12px;">#<?= $r['id'] ?></td>
            <td><?= h($r['employee_name']) ?></td>
            <td><?= h($r['type_name']) ?></td>
            <td><?= fmtDate($r['start_date']) ?></td>
            <td><?= statusBadge($r['status']) ?></td>
            <td><?= h($r['reviewer_name'] ?? '―') ?></td>
            <td style="font-size:12px;color:#777;"><?= fmtDateTime($r['reviewed_at']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/footer.php'; ?>
