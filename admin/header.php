<?php
// Admin shared header – requires $pageTitle, $activePage
$user = getCurrentUser();
$pendingCount = (int)getDB()->query("SELECT COUNT(*) FROM leave_requests WHERE status='pending'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($pageTitle ?? '管理画面') ?> | <?= h(APP_NAME) ?> 管理</title>
  <link rel="icon" type="image/svg+xml" href="<?= APP_URL ?>/assets/favicon.svg">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/admin.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/plugins/monthSelect/style.css">
  <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+JP:wght@400;500;700&display=swap" rel="stylesheet">
</head>
<body>
<div class="admin-layout">

<!-- ── Sidebar ──────────────────────────────────── -->
<aside class="sidebar">
  <div class="sidebar-logo">
    <div class="logo-row">
      <div class="logo-icon">P</div>
      <div class="logo-brand">
        <div class="logo-text">PegaU HR</div>
        <div class="logo-sub">管理パネル</div>
      </div>
      <button class="sidebar-toggle" id="sidebarToggle" title="メニューを開閉">&#9776;</button>
    </div>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section-label">メイン</div>
    <a href="<?= ADMIN_URL ?>/index.php"
       class="sidebar-link <?= ($activePage ?? '') === 'dashboard' ? 'active' : '' ?>">
      <span class="icon">&#9962;</span>
      <span class="nav-label">ダッシュボード</span>
    </a>

    <a href="<?= ADMIN_URL ?>/requests.php"
       class="sidebar-link <?= ($activePage ?? '') === 'requests' ? 'active' : '' ?>">
      <span class="icon-wrap">
        <span class="icon">&#128203;</span>
        <?php if ($pendingCount > 0): ?>
          <span class="sidebar-badge"><?= $pendingCount ?></span>
        <?php endif; ?>
      </span>
      <span class="nav-label">申請管理</span>
    </a>

    <div class="nav-section-label" style="margin-top:8px;">レポート</div>
    <a href="<?= ADMIN_URL ?>/stats.php"
       class="sidebar-link <?= ($activePage ?? '') === 'stats' ? 'active' : '' ?>">
      <span class="icon">&#128202;</span>
      <span class="nav-label">統計・グラフ</span>
    </a>

    <a href="<?= ADMIN_URL ?>/history.php"
       class="sidebar-link <?= ($activePage ?? '') === 'history' ? 'active' : '' ?>">
      <span class="icon">&#128393;</span>
      <span class="nav-label">通知履歴</span>
    </a>

    <div class="nav-section-label" style="margin-top:8px;">システム</div>
    <a href="<?= APP_URL ?>/index.php" class="sidebar-link">
      <span class="icon">&#128100;</span>
      <span class="nav-label">社員画面へ</span>
    </a>
  </nav>

  <div class="sidebar-footer">
    <div class="sidebar-user">
      <strong><?= h($user['name'] ?? '') ?></strong>
      <?= h($user['department'] ?? '') ?>
    </div>
    <a href="<?= APP_URL ?>/logout.php" class="sidebar-logout">ログアウト</a>
  </div>
</aside>

<!-- ── Content ───────────────────────────────────── -->
<div class="admin-content">
  <div class="admin-topbar">
    <div class="topbar-title"><?= h($pageTitle ?? '') ?></div>
    <div class="topbar-meta"><?= date('Y年m月d日（') . ['日','月','火','水','木','金','土'][date('w')] . '）' ?></div>
  </div>

  <div class="admin-main">
    <?= renderFlash() ?>
