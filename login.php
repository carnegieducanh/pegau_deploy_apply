<?php
require_once __DIR__ . '/includes/bootstrap.php';

// Already logged in → redirect
if (isLoggedIn()) {
    header('Location: ' . (isAdmin() ? ADMIN_URL . '/index.php' : APP_URL . '/index.php'));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCSRF();

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'メールアドレスとパスワードを入力してください。';
    } else {
        $stmt = getDB()->prepare(
            'SELECT * FROM users WHERE email = ? AND is_active = 1 LIMIT 1'
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            loginUser($user);
            $redirect = $_GET['redirect'] ?? '';
            if ($redirect && strpos($redirect, APP_URL) === 0) {
                header('Location: ' . $redirect);
            } elseif (isAdmin()) {
                header('Location: ' . ADMIN_URL . '/index.php');
            } else {
                header('Location: ' . APP_URL . '/index.php');
            }
            exit;
        } else {
            $error = 'メールアドレスまたはパスワードが正しくありません。';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ログイン | <?= h(APP_NAME) ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= APP_URL ?>/assets/favicon.svg">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
  <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+JP:wght@400;500;700&display=swap" rel="stylesheet">
</head>
<body>

<div class="login-wrap">
  <div class="login-card">
    <div class="login-header">
      <div class="logo-box">P</div>
      <h1><?= h(APP_NAME) ?></h1>
      <p>Pegatron Japan 内部システム</p>
    </div>

    <div class="login-body">
      <?php if ($error): ?>
        <div class="alert alert-danger"><?= h($error) ?></div>
      <?php endif; ?>

      <form method="POST" action="">
        <?= csrfField() ?>

        <div class="form-group">
          <label for="email">メールアドレス</label>
          <input type="email" id="email" name="email"
                 class="form-control"
                 value="<?= h($_POST['email'] ?? '') ?>"
                 placeholder="example@pegatron.jp"
                 required autofocus>
        </div>

        <div class="form-group">
          <label for="password">パスワード</label>
          <input type="password" id="password" name="password"
                 class="form-control"
                 placeholder="パスワードを入力"
                 required>
        </div>

        <button type="submit" class="btn btn-primary btn-block btn-lg">
          ログイン
        </button>
      </form>

      <div style="margin-top:20px;padding-top:16px;border-top:1px solid #eee;font-size:12px;color:#999;text-align:center;">
        <strong>テスト用アカウント</strong><br>
        管理者: admin@pegatron.jp / admin123<br>
        社員: hanako.tanaka@pegatron.jp / employee123
      </div>
    </div>
  </div>
</div>

</body>
</html>
