<?php
define('IS_ADMIN', true);
require_once __DIR__ . '/../includes/bootstrap.php';
requireAdmin();

$id = (int)($_GET['id'] ?? 0);

$stmt = getDB()->prepare("
    SELECT lr.*, u.name AS employee_name, u.email AS employee_email,
           u.department, u.employee_id AS emp_code, u.position,
           lt.name_jp AS type_name, lt.code AS type_code,
           admin.name AS reviewer_name
    FROM leave_requests lr
    JOIN users u ON u.id = lr.user_id
    JOIN leave_types lt ON lt.id = lr.leave_type_id
    LEFT JOIN users admin ON admin.id = lr.reviewed_by
    WHERE lr.id = ?
");
$stmt->execute([$id]);
$req = $stmt->fetch();

if (!$req) {
    setFlash('error', '申請が見つかりません。');
    header('Location: ' . ADMIN_URL . '/requests.php');
    exit;
}

$pageTitle  = "申請詳細 #$id";
$activePage = 'requests';

require_once __DIR__ . '/header.php';
?>

<div style="margin-bottom:16px;">
  <a href="<?= ADMIN_URL ?>/requests.php" class="btn btn-outline btn-sm">
    &#8592; 一覧に戻る
  </a>
</div>

<div style="display:grid;grid-template-columns:1fr 360px;gap:20px;align-items:start;">

<!-- Left: Request details -->
<div>
  <div class="card">
    <div class="card-header">
      <span class="card-title">&#128203; 申請情報 #<?= $req['id'] ?></span>
      <?= statusBadge($req['status']) ?>
    </div>
    <div class="card-body" style="padding:0;">

      <table class="data-table">
        <tr>
          <th style="width:35%;background:#f5f7fa;padding:10px 16px;font-weight:700;font-size:13px;border:1px solid #dee3ea;">申請者</th>
          <td style="padding:10px 16px;border:1px solid #dee3ea;border-left:none;">
            <strong><?= h($req['employee_name']) ?></strong>
            <span style="color:#999;font-size:12px;margin-left:8px;">(<?= h($req['emp_code']) ?>)</span>
          </td>
        </tr>
        <tr>
          <th style="background:#f5f7fa;padding:10px 16px;font-weight:700;font-size:13px;border:1px solid #dee3ea;border-top:none;">部署 / 役職</th>
          <td style="padding:10px 16px;border:1px solid #dee3ea;border-left:none;border-top:none;">
            <?= h($req['department']) ?> / <?= h($req['position'] ?? '―') ?>
          </td>
        </tr>
        <tr>
          <th style="background:#f5f7fa;padding:10px 16px;font-weight:700;font-size:13px;border:1px solid #dee3ea;border-top:none;">メールアドレス</th>
          <td style="padding:10px 16px;border:1px solid #dee3ea;border-left:none;border-top:none;">
            <a href="mailto:<?= h($req['employee_email']) ?>"><?= h($req['employee_email']) ?></a>
          </td>
        </tr>
        <tr>
          <th style="background:#f5f7fa;padding:10px 16px;font-weight:700;font-size:13px;border:1px solid #dee3ea;border-top:none;">休暇種別</th>
          <td style="padding:10px 16px;border:1px solid #dee3ea;border-left:none;border-top:none;">
            <strong><?= h($req['type_name']) ?></strong>
          </td>
        </tr>
        <tr>
          <th style="background:#f5f7fa;padding:10px 16px;font-weight:700;font-size:13px;border:1px solid #dee3ea;border-top:none;">開始日</th>
          <td style="padding:10px 16px;border:1px solid #dee3ea;border-left:none;border-top:none;"><?= fmtDate($req['start_date']) ?></td>
        </tr>
        <tr>
          <th style="background:#f5f7fa;padding:10px 16px;font-weight:700;font-size:13px;border:1px solid #dee3ea;border-top:none;">終了日</th>
          <td style="padding:10px 16px;border:1px solid #dee3ea;border-left:none;border-top:none;"><?= fmtDate($req['end_date']) ?></td>
        </tr>
        <tr>
          <th style="background:#f5f7fa;padding:10px 16px;font-weight:700;font-size:13px;border:1px solid #dee3ea;border-top:none;">日数</th>
          <td style="padding:10px 16px;border:1px solid #dee3ea;border-left:none;border-top:none;">
            <strong><?= daysBetween($req['start_date'], $req['end_date']) ?> 日</strong>
          </td>
        </tr>
        <?php if ($req['start_time']): ?>
        <tr>
          <th style="background:#f5f7fa;padding:10px 16px;font-weight:700;font-size:13px;border:1px solid #dee3ea;border-top:none;">出勤予定時刻</th>
          <td style="padding:10px 16px;border:1px solid #dee3ea;border-left:none;border-top:none;"><?= h($req['start_time']) ?></td>
        </tr>
        <?php endif; ?>
        <?php if ($req['end_time']): ?>
        <tr>
          <th style="background:#f5f7fa;padding:10px 16px;font-weight:700;font-size:13px;border:1px solid #dee3ea;border-top:none;">退社予定時刻</th>
          <td style="padding:10px 16px;border:1px solid #dee3ea;border-left:none;border-top:none;"><?= h($req['end_time']) ?></td>
        </tr>
        <?php endif; ?>
        <tr>
          <th style="background:#f5f7fa;padding:10px 16px;font-weight:700;font-size:13px;border:1px solid #dee3ea;border-top:none;">理由・備考</th>
          <td style="padding:10px 16px;border:1px solid #dee3ea;border-left:none;border-top:none;">
            <?= $req['reason'] ? nl2br(h($req['reason'])) : '<span style="color:#ccc;">なし</span>' ?>
          </td>
        </tr>
        <tr>
          <th style="background:#f5f7fa;padding:10px 16px;font-weight:700;font-size:13px;border:1px solid #dee3ea;border-top:none;">添付ファイル</th>
          <td style="padding:10px 16px;border:1px solid #dee3ea;border-left:none;border-top:none;">
            <?php if ($req['attachment_path']): ?>
              <a href="<?= UPLOAD_URL . h($req['attachment_path']) ?>" target="_blank" class="btn btn-sm btn-outline">
                &#128206; <?= h($req['attachment_original_name']) ?>
              </a>
            <?php else: ?>
              <span style="color:#ccc;">なし</span>
            <?php endif; ?>
          </td>
        </tr>
        <tr>
          <th style="background:#f5f7fa;padding:10px 16px;font-weight:700;font-size:13px;border:1px solid #dee3ea;border-top:none;">申請日時</th>
          <td style="padding:10px 16px;border:1px solid #dee3ea;border-left:none;border-top:none;color:#777;font-size:13px;">
            <?= fmtDateTime($req['created_at']) ?>
          </td>
        </tr>
        <?php if ($req['status'] !== 'pending'): ?>
        <tr>
          <th style="background:#f5f7fa;padding:10px 16px;font-weight:700;font-size:13px;border:1px solid #dee3ea;border-top:none;">処理者</th>
          <td style="padding:10px 16px;border:1px solid #dee3ea;border-left:none;border-top:none;"><?= h($req['reviewer_name'] ?? '―') ?></td>
        </tr>
        <tr>
          <th style="background:#f5f7fa;padding:10px 16px;font-weight:700;font-size:13px;border:1px solid #dee3ea;border-top:none;">処理日時</th>
          <td style="padding:10px 16px;border:1px solid #dee3ea;border-left:none;border-top:none;color:#777;font-size:13px;">
            <?= fmtDateTime($req['reviewed_at']) ?>
          </td>
        </tr>
        <?php if ($req['admin_comment']): ?>
        <tr>
          <th style="background:#f5f7fa;padding:10px 16px;font-weight:700;font-size:13px;border:1px solid #dee3ea;border-top:none;">管理者コメント</th>
          <td style="padding:10px 16px;border:1px solid #dee3ea;border-left:none;border-top:none;">
            <?= nl2br(h($req['admin_comment'])) ?>
          </td>
        </tr>
        <?php endif; ?>
        <?php endif; ?>
      </table>

    </div>
  </div>
</div>

<!-- Right: Action panel -->
<div>
  <div class="card">
    <div class="card-header">
      <span class="card-title">&#9998; 審査アクション</span>
    </div>
    <div class="card-body">

      <?php if ($req['status'] === 'pending'): ?>

      <!-- Approve form -->
      <form method="POST" action="<?= ADMIN_URL ?>/update_status.php" style="margin-bottom:16px;">
        <?= csrfField() ?>
        <input type="hidden" name="request_id" value="<?= $req['id'] ?>">
        <input type="hidden" name="action" value="approve">
        <div class="form-group">
          <label>コメント（任意）</label>
          <textarea name="admin_comment" class="form-control" rows="3"
                    placeholder="承認理由など..."></textarea>
        </div>
        <button type="submit" class="btn btn-success" style="width:100%;"
                onclick="return confirm('この申請を承認しますか？')">
          &#10003; 承認する
        </button>
      </form>

      <hr style="border:none;border-top:1px solid #eee;margin:16px 0;">

      <!-- Reject form -->
      <form method="POST" action="<?= ADMIN_URL ?>/update_status.php">
        <?= csrfField() ?>
        <input type="hidden" name="request_id" value="<?= $req['id'] ?>">
        <input type="hidden" name="action" value="reject">
        <div class="form-group">
          <label>却下理由 <span style="color:#C62828;">*</span></label>
          <textarea name="admin_comment" class="form-control" rows="3"
                    placeholder="却下の理由を入力してください..." required></textarea>
        </div>
        <button type="submit" class="btn btn-danger" style="width:100%;"
                onclick="return confirm('この申請を却下しますか？')">
          &#10005; 却下する
        </button>
      </form>

      <?php else: ?>
        <div class="alert alert-info" style="text-align:center;">
          この申請はすでに <?= statusBadge($req['status']) ?> されています。
        </div>

        <!-- Re-process form -->
        <form method="POST" action="<?= ADMIN_URL ?>/update_status.php">
          <?= csrfField() ?>
          <input type="hidden" name="request_id" value="<?= $req['id'] ?>">
          <input type="hidden" name="action" value="pending">
          <div class="form-group">
            <label>コメント（任意）</label>
            <textarea name="admin_comment" class="form-control" rows="2"
                      placeholder="理由など..."></textarea>
          </div>
          <button type="submit" class="btn btn-warning" style="width:100%;"
                  onclick="return confirm('この申請を審査中に戻しますか？')">
            &#8635; 審査中に戻す
          </button>
        </form>
      <?php endif; ?>

    </div>
  </div>

  <!-- Quick info -->
  <div class="card" style="margin-top:16px;">
    <div class="card-header"><span class="card-title">&#128100; 申請者</span></div>
    <div class="card-body">
      <p style="font-size:15px;font-weight:700;margin-bottom:4px;"><?= h($req['employee_name']) ?></p>
      <p style="font-size:12px;color:#999;margin-bottom:2px;"><?= h($req['department']) ?> | <?= h($req['position'] ?? '') ?></p>
      <p style="font-size:12px;color:#999;"><a href="mailto:<?= h($req['employee_email']) ?>"><?= h($req['employee_email']) ?></a></p>
    </div>
  </div>
</div>

</div><!-- /grid -->

<?php require_once __DIR__ . '/footer.php'; ?>
