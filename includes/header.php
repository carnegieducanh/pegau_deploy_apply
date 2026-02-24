<?php
// Employee portal shared header
// Requires: $pageTitle, $activePage (optional)
$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="ja">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($pageTitle ?? 'PegaU') ?> | <?= h(APP_NAME) ?></title>

  <!-- Thêm favicon -->
  <link rel="icon" type="image/svg+xml" href="<?= APP_URL ?>/assets/favicon.svg">

  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/plugins/monthSelect/style.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+JP:wght@400;500;700&display=swap" rel="stylesheet">
</head>

<body>

  <header class="site-header">
    <div class="header-inner">
      <div class="header-logo">
        <span class="logo-icon">P</span>
        <span class="logo-text"><?= h(APP_NAME) ?></span>
      </div>
      <?php if ($user): ?>
        <nav class="header-nav">
          <a href="<?= APP_URL ?>/index.php" class="nav-link <?= ($activePage ?? '') === 'form' ? 'active' : '' ?>">
            &#128203; 休暇申請
          </a>
          <a href="<?= APP_URL ?>/my_requests.php"
            class="nav-link <?= ($activePage ?? '') === 'history' ? 'active' : '' ?>">
            &#128337; 申請履歴
          </a>
          <?php if (isAdmin()): ?>
            <a href="<?= ADMIN_URL ?>/index.php" class="nav-link nav-admin">
              &#9881; 管理画面
            </a>
          <?php endif; ?>
        </nav>
        <div class="header-user">
          <span class="user-name">&#128100; <?= h($user['name']) ?></span>
          <a href="<?= APP_URL ?>/logout.php" class="btn-logout">ログアウト</a>
        </div>
      <?php endif; ?>
    </div>
  </header>

  <main class="site-main">
    <div class="container">
      <?= renderFlash() ?>