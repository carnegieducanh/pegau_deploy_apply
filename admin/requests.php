<?php
define('IS_ADMIN', true);
require_once __DIR__ . '/../includes/bootstrap.php';
requireAdmin();

$pageTitle  = '申請管理';
$activePage = 'requests';

$db = getDB();

// ── Filters ────────────────────────────────────────
$filterStatus   = $_GET['status']   ?? '';
$filterType     = (int)($_GET['type']     ?? 0);
$filterEmployee = (int)($_GET['employee'] ?? 0);
$filterMonth    = $_GET['month']    ?? '';   // YYYY-MM
$filterDept     = $_GET['dept']     ?? '';

// Pagination
$perPage = 20;
$page    = max(1, (int)($_GET['page'] ?? 1));
$offset  = ($page - 1) * $perPage;

// Build WHERE
$where  = ['1=1'];
$params = [];

if ($filterStatus && in_array($filterStatus, ['pending','approved','rejected'])) {
    $where[]  = 'lr.status = ?';
    $params[] = $filterStatus;
}
if ($filterType > 0) {
    $where[]  = 'lr.leave_type_id = ?';
    $params[] = $filterType;
}
if ($filterEmployee > 0) {
    $where[]  = 'lr.user_id = ?';
    $params[] = $filterEmployee;
}
if ($filterMonth && preg_match('/^\d{4}-\d{2}$/', $filterMonth)) {
    $where[]  = "DATE_FORMAT(lr.start_date, '%Y-%m') = ?";
    $params[] = $filterMonth;
}
if ($filterDept) {
    $where[]  = 'u.department = ?';
    $params[] = $filterDept;
}

$whereSQL = implode(' AND ', $where);

// Count total
$cStmt = $db->prepare("
    SELECT COUNT(*)
    FROM leave_requests lr
    JOIN users u ON u.id = lr.user_id
    WHERE $whereSQL
");
$cStmt->execute($params);
$totalRows = (int)$cStmt->fetchColumn();
$totalPages = (int)ceil($totalRows / $perPage);

// Fetch page
$stmt = $db->prepare("
    SELECT lr.*, u.name AS employee_name, u.department, u.employee_id AS emp_code,
           lt.name_jp AS type_name, lt.code AS type_code,
           admin.name AS reviewer_name
    FROM leave_requests lr
    JOIN users u ON u.id = lr.user_id
    JOIN leave_types lt ON lt.id = lr.leave_type_id
    LEFT JOIN users admin ON admin.id = lr.reviewed_by
    WHERE $whereSQL
    ORDER BY
        CASE lr.status WHEN 'pending' THEN 0 ELSE 1 END,
        lr.created_at DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$requests = $stmt->fetchAll();

$leaveTypes  = getLeaveTypes();
$employees   = getEmployees();
$departments = getDepartments();

// Build current query string for pagination links
function buildQuery(array $overrides = []): string {
    $base = [
        'status'   => $_GET['status']   ?? '',
        'type'     => $_GET['type']     ?? '',
        'employee' => $_GET['employee'] ?? '',
        'month'    => $_GET['month']    ?? '',
        'dept'     => $_GET['dept']     ?? '',
        'page'     => $_GET['page']     ?? 1,
    ];
    $merged = array_merge($base, $overrides);
    return '?' . http_build_query(array_filter($merged, fn($v) => $v !== '' && $v !== 0 && $v !== '0'));
}

require_once __DIR__ . '/header.php';
?>

<!-- Filter bar -->
<div class="filter-bar">
  <form method="GET" style="display:contents;">
    <div class="filter-group">
      <label>月</label>
      <input type="month" name="month" value="<?= h($filterMonth) ?>" placeholder="年月を選択">
    </div>
    <div class="filter-group">
      <label>部署</label>
      <select name="dept">
        <option value="">すべて</option>
        <?php foreach ($departments as $d): ?>
          <option value="<?= h($d) ?>" <?= $filterDept === $d ? 'selected' : '' ?>>
            <?= h($d) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="filter-group">
      <label>社員</label>
      <select name="employee">
        <option value="">すべて</option>
        <?php foreach ($employees as $emp): ?>
          <option value="<?= $emp['id'] ?>" <?= $filterEmployee == $emp['id'] ? 'selected' : '' ?>>
            <?= h($emp['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="filter-group">
      <label>種別</label>
      <select name="type">
        <option value="">すべて</option>
        <?php foreach ($leaveTypes as $lt): ?>
          <option value="<?= $lt['id'] ?>" <?= $filterType == $lt['id'] ? 'selected' : '' ?>>
            <?= h($lt['name_jp']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="filter-group">
      <label>ステータス</label>
      <select name="status">
        <option value="">すべて</option>
        <option value="pending"  <?= $filterStatus === 'pending'  ? 'selected' : '' ?>>審査中</option>
        <option value="approved" <?= $filterStatus === 'approved' ? 'selected' : '' ?>>承認済</option>
        <option value="rejected" <?= $filterStatus === 'rejected' ? 'selected' : '' ?>>却下</option>
      </select>
    </div>
    <button type="submit" class="btn btn-primary btn-sm">検索</button>
    <a href="<?= ADMIN_URL ?>/requests.php" class="btn btn-outline btn-sm">クリア</a>
  </form>
</div>

<!-- Results table -->
<div class="card">
  <div class="card-header">
    <span class="card-title">&#128203; 申請一覧</span>
    <span style="font-size:13px;color:#757575;"><?= $totalRows ?> 件中 <?= $offset+1 ?>–<?= min($offset+$perPage, $totalRows) ?> 件表示</span>
  </div>
  <div class="card-body" style="padding:0;">
    <?php if (empty($requests)): ?>
      <div style="padding:40px;text-align:center;color:#bbb;">
        <div style="font-size:40px;margin-bottom:12px;">&#128203;</div>
        該当する申請がありません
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
            <th>日数</th>
            <th>ステータス</th>
            <th>申請日</th>
            <th>操作</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($requests as $r): ?>
          <tr>
            <td style="color:#999;font-size:12px;">#<?= $r['id'] ?></td>
            <td>
              <strong><?= h($r['employee_name']) ?></strong>
              <div style="font-size:11px;color:#999;"><?= h($r['emp_code']) ?></div>
            </td>
            <td><?= h($r['department']) ?></td>
            <td><?= h($r['type_name']) ?></td>
            <td><?= fmtDate($r['start_date']) ?></td>
            <td><?= fmtDate($r['end_date']) ?></td>
            <td><?= daysBetween($r['start_date'], $r['end_date']) ?>日</td>
            <td><?= statusBadge($r['status']) ?></td>
            <td style="font-size:12px;color:#777;"><?= fmtDateTime($r['created_at']) ?></td>
            <td>
              <a href="<?= ADMIN_URL ?>/request_detail.php?id=<?= $r['id'] ?>"
                 class="btn btn-sm btn-primary">詳細</a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div class="pagination">
      <?php if ($page > 1): ?>
        <a class="page-link" href="<?= ADMIN_URL ?>/requests.php<?= buildQuery(['page' => $page-1]) ?>">&#8249; 前</a>
      <?php else: ?>
        <span class="page-link disabled">&#8249; 前</span>
      <?php endif; ?>

      <?php for ($p = max(1,$page-2); $p <= min($totalPages,$page+2); $p++): ?>
        <a class="page-link <?= $p === $page ? 'active' : '' ?>"
           href="<?= ADMIN_URL ?>/requests.php<?= buildQuery(['page' => $p]) ?>"><?= $p ?></a>
      <?php endfor; ?>

      <?php if ($page < $totalPages): ?>
        <a class="page-link" href="<?= ADMIN_URL ?>/requests.php<?= buildQuery(['page' => $page+1]) ?>">次 &#8250;</a>
      <?php else: ?>
        <span class="page-link disabled">次 &#8250;</span>
      <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
