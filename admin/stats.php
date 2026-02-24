<?php
define('IS_ADMIN', true);
require_once __DIR__ . '/../includes/bootstrap.php';
requireAdmin();

$pageTitle  = '統計・グラフ';
$activePage = 'stats';

$db = getDB();

// ── Filters ────────────────────────────────────────
$filterYear = (int)($_GET['year'] ?? date('Y'));
$filterDept = $_GET['dept'] ?? '';

$years = [];
$yStmt = $db->query("
    SELECT DISTINCT YEAR(start_date) AS y FROM leave_requests ORDER BY y DESC
");
foreach ($yStmt->fetchAll() as $row) {
    $years[] = $row['y'];
}
if (!in_array($filterYear, $years)) $years[] = $filterYear;
sort($years, SORT_NUMERIC);
$years = array_unique($years);
rsort($years, SORT_NUMERIC);

$departments = getDepartments();

// Build WHERE for most queries
$deptWhere  = $filterDept ? "AND u.department = ?" : '';
$deptParams = $filterDept ? [$filterDept] : [];

// ── 1. Monthly leave days (bar chart) ─────────────
$monthlyStmt = $db->prepare("
    SELECT
        MONTH(lr.start_date) AS mon,
        SUM(DATEDIFF(lr.end_date, lr.start_date) + 1) AS total_days,
        SUM(lr.status = 'approved') AS approved_days
    FROM leave_requests lr
    JOIN users u ON u.id = lr.user_id
    WHERE YEAR(lr.start_date) = ?
      AND lr.status = 'approved'
      $deptWhere
    GROUP BY MONTH(lr.start_date)
    ORDER BY mon
");
$monthlyStmt->execute(array_merge([$filterYear], $deptParams));
$monthlyRaw = $monthlyStmt->fetchAll();

$monthlyDays = array_fill(1, 12, 0);
foreach ($monthlyRaw as $row) {
    $monthlyDays[(int)$row['mon']] = (int)$row['total_days'];
}

$monthlyLabels = ['1月','2月','3月','4月','5月','6月','7月','8月','9月','10月','11月','12月'];
$monthlyData   = array_values($monthlyDays);

// ── 2. Leave type distribution (doughnut) ──────────
$typeStmt = $db->prepare("
    SELECT lt.name_jp, COUNT(*) AS cnt
    FROM leave_requests lr
    JOIN leave_types lt ON lt.id = lr.leave_type_id
    JOIN users u ON u.id = lr.user_id
    WHERE YEAR(lr.start_date) = ?
      AND lr.status = 'approved'
      $deptWhere
    GROUP BY lt.id, lt.name_jp
    ORDER BY cnt DESC
");
$typeStmt->execute(array_merge([$filterYear], $deptParams));
$typeRows = $typeStmt->fetchAll();

$typeLabels = array_column($typeRows, 'name_jp');
$typeCounts = array_column($typeRows, 'cnt');
$typeColors = ['#1565C0','#388E3C','#F57C00','#C62828','#6A1B9A','#00838F','#558B2F','#4527A0','#AD1457'];

// ── 3. Top requesters (this year, approved) ─────────
$topStmt = $db->prepare("
    SELECT u.name, u.department, COUNT(*) AS req_count,
           SUM(DATEDIFF(lr.end_date, lr.start_date) + 1) AS total_days
    FROM leave_requests lr
    JOIN users u ON u.id = lr.user_id
    WHERE YEAR(lr.start_date) = ?
      AND lr.status = 'approved'
      $deptWhere
    GROUP BY lr.user_id, u.name, u.department
    ORDER BY total_days DESC
    LIMIT 10
");
$topStmt->execute(array_merge([$filterYear], $deptParams));
$topUsers = $topStmt->fetchAll();

// ── 4. Monthly trend by status ─────────────────────
$statusMonthlyStmt = $db->prepare("
    SELECT
        MONTH(lr.start_date) AS mon,
        SUM(lr.status = 'pending')  AS pending,
        SUM(lr.status = 'approved') AS approved,
        SUM(lr.status = 'rejected') AS rejected
    FROM leave_requests lr
    JOIN users u ON u.id = lr.user_id
    WHERE YEAR(lr.start_date) = ?
      $deptWhere
    GROUP BY MONTH(lr.start_date)
    ORDER BY mon
");
$statusMonthlyStmt->execute(array_merge([$filterYear], $deptParams));
$statusMonthlyRaw = $statusMonthlyStmt->fetchAll();

$smByMonth = [];
for ($m = 1; $m <= 12; $m++) {
    $smByMonth[$m] = ['pending' => 0, 'approved' => 0, 'rejected' => 0];
}
foreach ($statusMonthlyRaw as $row) {
    $smByMonth[(int)$row['mon']] = [
        'pending'  => (int)$row['pending'],
        'approved' => (int)$row['approved'],
        'rejected' => (int)$row['rejected'],
    ];
}

$smApproved = array_column(array_values($smByMonth), 'approved');
$smRejected = array_column(array_values($smByMonth), 'rejected');
$smPending  = array_column(array_values($smByMonth), 'pending');

// ── 5. Summary numbers ─────────────────────────────
$summStmt = $db->prepare("
    SELECT
        COUNT(*) AS total,
        SUM(status='approved') AS approved,
        SUM(status='rejected') AS rejected,
        SUM(status='pending')  AS pending,
        SUM(CASE WHEN status='approved' THEN DATEDIFF(end_date,start_date)+1 ELSE 0 END) AS total_days
    FROM leave_requests lr
    JOIN users u ON u.id = lr.user_id
    WHERE YEAR(lr.start_date) = ?
      $deptWhere
");
$summStmt->execute(array_merge([$filterYear], $deptParams));
$summ = $summStmt->fetch();

require_once __DIR__ . '/header.php';
?>

<!-- Filter -->
<div class="filter-bar" style="margin-bottom:20px;">
  <form method="GET" style="display:contents;">
    <div class="filter-group">
      <label>年</label>
      <select name="year">
        <?php foreach ($years as $y): ?>
          <option value="<?= $y ?>" <?= $filterYear === $y ? 'selected' : '' ?>><?= $y ?>年</option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="filter-group">
      <label>部署</label>
      <select name="dept">
        <option value="">全部署</option>
        <?php foreach ($departments as $d): ?>
          <option value="<?= h($d) ?>" <?= $filterDept === $d ? 'selected' : '' ?>><?= h($d) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="btn btn-primary btn-sm">適用</button>
  </form>
</div>

<!-- Summary cards -->
<div class="stat-grid" style="margin-bottom:24px;">
  <div class="stat-card blue">
    <div class="stat-label">承認済申請数</div>
    <div class="stat-value"><?= (int)$summ['approved'] ?></div>
    <div class="stat-sub"><?= $filterYear ?>年</div>
  </div>
  <div class="stat-card green">
    <div class="stat-label">承認済日数（合計）</div>
    <div class="stat-value"><?= (int)$summ['total_days'] ?></div>
    <div class="stat-sub">日</div>
  </div>
  <div class="stat-card orange">
    <div class="stat-label">審査中</div>
    <div class="stat-value"><?= (int)$summ['pending'] ?></div>
    <div class="stat-sub">対応待ち</div>
  </div>
  <div class="stat-card red">
    <div class="stat-label">却下</div>
    <div class="stat-value"><?= (int)$summ['rejected'] ?></div>
    <div class="stat-sub"><?= $filterYear ?>年</div>
  </div>
</div>

<!-- Charts -->
<div class="chart-grid">

  <!-- Monthly leave days -->
  <div class="card">
    <div class="card-header">
      <span class="card-title">&#128202; 月別承認休暇日数 (<?= $filterYear ?>年)</span>
    </div>
    <div class="card-body">
      <div class="chart-container">
        <canvas id="chartMonthly"></canvas>
      </div>
    </div>
  </div>

  <!-- Leave type doughnut -->
  <div class="card">
    <div class="card-header">
      <span class="card-title">&#9685; 休暇種別割合</span>
    </div>
    <div class="card-body">
      <div class="chart-container">
        <canvas id="chartType"></canvas>
      </div>
    </div>
  </div>

</div>

<!-- Stacked monthly by status -->
<div class="card" style="margin-bottom:24px;">
  <div class="card-header">
    <span class="card-title">&#128337; 月別申請数（ステータス別）</span>
  </div>
  <div class="card-body">
    <div class="chart-container" style="height:250px;">
      <canvas id="chartStatusMonthly"></canvas>
    </div>
  </div>
</div>

<!-- Top users table -->
<div class="card">
  <div class="card-header">
    <span class="card-title">&#127942; 休暇取得ランキング（承認済・<?= $filterYear ?>年）</span>
  </div>
  <div class="card-body" style="padding:0;">
    <?php if (empty($topUsers)): ?>
      <div style="padding:30px;text-align:center;color:#bbb;">データなし</div>
    <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>順位</th>
            <th>氏名</th>
            <th>部署</th>
            <th>申請回数</th>
            <th>合計日数</th>
            <th>グラフ</th>
          </tr>
        </thead>
        <tbody>
          <?php
          $maxDays = $topUsers[0]['total_days'] ?? 1;
          foreach ($topUsers as $i => $u): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td><strong><?= h($u['name']) ?></strong></td>
            <td><?= h($u['department']) ?></td>
            <td><?= $u['req_count'] ?>回</td>
            <td><strong><?= $u['total_days'] ?>日</strong></td>
            <td style="min-width:120px;">
              <div style="background:#e0e7ff;border-radius:4px;height:12px;overflow:hidden;">
                <div style="background:#1565C0;height:100%;width:<?= round($u['total_days']/$maxDays*100) ?>%;"></div>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- Chart.js scripts -->
<script>
document.addEventListener('DOMContentLoaded', function() {

  // ── Monthly bar chart ────────────────────────────
  new Chart(document.getElementById('chartMonthly'), {
    type: 'bar',
    data: {
      labels: <?= json_encode($monthlyLabels) ?>,
      datasets: [{
        label: '承認済休暇日数',
        data:  <?= json_encode($monthlyData) ?>,
        backgroundColor: 'rgba(21,101,192,0.75)',
        borderColor: 'rgba(13,71,161,1)',
        borderWidth: 1,
        borderRadius: 4,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: {
          callbacks: { label: ctx => ctx.parsed.y + '日' }
        }
      },
      scales: {
        y: {
          beginAtZero: true,
          title: { display: true, text: '日数' },
          ticks: { stepSize: 1 }
        }
      }
    }
  });

  // ── Type doughnut ────────────────────────────────
  new Chart(document.getElementById('chartType'), {
    type: 'doughnut',
    data: {
      labels:   <?= json_encode($typeLabels) ?>,
      datasets: [{
        data:            <?= json_encode($typeCounts) ?>,
        backgroundColor: <?= json_encode(array_slice($typeColors, 0, count($typeLabels))) ?>,
        borderWidth: 2,
        borderColor: '#fff',
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { position: 'right', labels: { font: { size: 11 } } },
        tooltip: {
          callbacks: { label: ctx => ctx.label + ': ' + ctx.parsed + '件' }
        }
      }
    }
  });

  // ── Stacked status monthly ───────────────────────
  new Chart(document.getElementById('chartStatusMonthly'), {
    type: 'bar',
    data: {
      labels: <?= json_encode($monthlyLabels) ?>,
      datasets: [
        {
          label: '承認済',
          data:  <?= json_encode($smApproved) ?>,
          backgroundColor: 'rgba(46,125,50,0.8)',
          stack: 'status',
        },
        {
          label: '審査中',
          data:  <?= json_encode($smPending) ?>,
          backgroundColor: 'rgba(230,81,0,0.8)',
          stack: 'status',
        },
        {
          label: '却下',
          data:  <?= json_encode($smRejected) ?>,
          backgroundColor: 'rgba(198,40,40,0.8)',
          stack: 'status',
        },
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { position: 'top' } },
      scales: {
        x: { stacked: true },
        y: { stacked: true, beginAtZero: true, ticks: { stepSize: 1 } }
      }
    }
  });

});
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
