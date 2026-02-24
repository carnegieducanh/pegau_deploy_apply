<?php
require_once __DIR__ . '/includes/bootstrap.php';
requireLogin();

$user       = getCurrentUser();
$leaveTypes = getLeaveTypes();
$pageTitle  = '休暇申請フォーム';
$activePage = 'form';

// Pre-fill today's date
$today = date('Y-m-d');

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-title">&#128203; 休暇申請フォーム</div>

<div class="card">
  <div class="card-header">
    &#128221; 申請内容を入力してください
    <span class="sub">※ 必須項目はすべてご記入ください</span>
  </div>
  <div class="card-body">

    <form id="leave-form" method="POST" action="<?= APP_URL ?>/submit.php" enctype="multipart/form-data">
      <?= csrfField() ?>

      <!-- Applicant Info (read-only) -->
      <div class="form-section-title">&#128100; 申請者情報</div>

      <div class="form-row">
        <div class="form-group">
          <label>氏名</label>
          <input type="text" class="form-control" value="<?= h($user['name']) ?>" readonly>
        </div>
        <div class="form-group">
          <label>所属部署</label>
          <input type="text" class="form-control" value="<?= h($user['department']) ?>" readonly>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label>社員番号</label>
          <input type="text" class="form-control" value="<?= h($user['employee_id']) ?>" readonly>
        </div>
        <div class="form-group">
          <label>メールアドレス</label>
          <input type="email" class="form-control" value="<?= h($user['email']) ?>" readonly>
        </div>
      </div>

      <!-- Leave Details -->
      <div class="form-section-title" style="margin-top:8px;">&#128337; 休暇詳細</div>

      <div class="form-group">
        <label for="leave_type_id">
          休暇種別 <span class="required-mark">*</span>
        </label>
        <select id="leave_type_id" name="leave_type_id" class="form-control" required>
          <option value="">――　種別を選択してください　――</option>
          <?php foreach ($leaveTypes as $lt): ?>
          <option value="<?= $lt['id'] ?>"
                  data-code="<?= h($lt['code']) ?>"
                  data-requires-time="<?= $lt['requires_time'] ?>"
                  data-single-day="<?= $lt['is_single_day'] ?>"
                  <?= (isset($_POST['leave_type_id']) && $_POST['leave_type_id'] == $lt['id']) ? 'selected' : '' ?>>
            <?= h($lt['name_jp']) ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>

      <!-- Date range -->
      <div class="form-row">
        <div class="form-group">
          <label for="start_date">
            開始日 <span class="required-mark">*</span>
          </label>
          <input type="date" id="start_date" name="start_date" class="form-control"
                 value="<?= h($_POST['start_date'] ?? $today) ?>" required>
        </div>

        <div class="form-group" id="end-date-group">
          <label for="end_date">
            終了日 <span class="required-mark">*</span>
          </label>
          <input type="date" id="end_date" name="end_date" class="form-control"
                 value="<?= h($_POST['end_date'] ?? $today) ?>" required>
          <div class="form-hint">複数日の場合は終了日を選択してください</div>
        </div>
      </div>

      <!-- Time fields (遅刻 / 早退) -->
      <div id="time-fields" class="time-fields">
        <div class="form-row">
          <div class="form-group" id="start-time-group">
            <label for="start_time">
              出勤予定時刻 <span class="required-mark">*</span>
            </label>
            <input type="time" id="start_time" name="start_time" class="form-control"
                   value="<?= h($_POST['start_time'] ?? '') ?>">
            <div class="form-hint">遅刻の場合：出勤する予定時刻</div>
          </div>
          <div class="form-group" id="end-time-group">
            <label for="end_time">
              退社予定時刻 <span class="required-mark">*</span>
            </label>
            <input type="time" id="end_time" name="end_time" class="form-control"
                   value="<?= h($_POST['end_time'] ?? '') ?>">
            <div class="form-hint">早退の場合：退社する予定時刻</div>
          </div>
        </div>
      </div>

      <!-- Reason -->
      <div class="form-group">
        <label for="reason">理由・備考</label>
        <textarea id="reason" name="reason" class="form-control" rows="3"
                  placeholder="例）私用のため、体調不良のため など"><?= h($_POST['reason'] ?? '') ?></textarea>
      </div>

      <!-- File attachment -->
      <div class="form-group">
        <label for="attachment">
          添付ファイル
        </label>
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
          <label style="cursor:pointer;padding:8px 14px;background:#f0f4f8;border:1px dashed #90A4AE;border-radius:6px;font-size:13px;color:#546E7A;">
            &#128206; <span id="file-label">ファイルを選択</span>
            <input type="file" id="attachment" name="attachment"
                   accept=".jpg,.jpeg,.png,.pdf"
                   style="display:none">
          </label>
          <span style="font-size:12px;color:#999;">JPG / PNG / PDF ・ 最大5MB</span>
        </div>

        <div class="attachment-note" id="attachment-note">
          &#9888; この休暇種別では証明書類（診断書・通知書など）の添付が必要な場合があります。
        </div>
      </div>

      <!-- Submit -->
      <div style="text-align:center;margin-top:24px;padding-top:20px;border-top:1px solid #eee;">
        <button type="submit" class="btn btn-primary btn-lg">
          &#128228; 申請を提出する
        </button>
        <div style="margin-top:10px;font-size:12px;color:#999;">
          提出後は管理者が確認し、承認・却下をお知らせします。
        </div>
      </div>

    </form>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
