<?php
// ============================================================
// Email notification helpers
// Set MAIL_ENABLED = true in config.php to enable real emails
// ============================================================

/**
 * Low-level send wrapper.
 * Logs the result to DB notifications table.
 */
function sendEmail(
    string $to,
    string $subject,
    string $htmlBody,
    int    $requestId,
    string $type
): bool {
    if (!MAIL_ENABLED) {
        error_log("[MAIL] Would send to={$to} subject={$subject}");
        _logNotification($requestId, $to, $type, 'sent');
        return true;
    }

    $headers  = implode("\r\n", [
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . MAIL_FROM_NAME . ' <' . MAIL_FROM . '>',
        'X-Mailer: PegaU-HR/1.0',
    ]);

    $ok = @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $htmlBody, $headers);

    if ($ok) {
        _logNotification($requestId, $to, $type, 'sent');
    } else {
        $err = error_get_last()['message'] ?? 'Unknown error';
        _logNotification($requestId, $to, $type, 'failed', $err);
    }

    return $ok;
}

function _logNotification(int $rid, string $email, string $type, string $status, string $err = ''): void
{
    try {
        $stmt = getDB()->prepare(
            'INSERT INTO notifications (leave_request_id, recipient_email, notification_type, status, error_message)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$rid, $email, $type, $status, $err ?: null]);
    } catch (Exception $e) {
        error_log('[NOTIF LOG] ' . $e->getMessage());
    }
}

/** Notify employee that their request was received. */
function notifySubmitted(int $requestId, array $user, array $leaveType): void
{
    $body = _buildTemplate('申請受付', $user['name'], "
        <p>以下の内容で休暇申請を受け付けました。</p>
        <table class='info-table'>
          <tr><th>申請番号</th><td>#{$requestId}</td></tr>
          <tr><th>休暇種別</th><td>" . h($leaveType['name_jp']) . "</td></tr>
          <tr><th>ステータス</th><td><strong style='color:#e67e22'>審査中</strong></td></tr>
        </table>
        <p>審査結果はメールにてお知らせします。</p>
    ");

    sendEmail($user['email'],
        "【PegaU】休暇申請受付 #{$requestId} - " . $leaveType['name_jp'],
        $body, $requestId, 'submitted');
}

/** Notify employee of approval or rejection. */
function notifyStatusChange(int $requestId, array $user, string $status, string $comment = ''): void
{
    $label   = $status === 'approved' ? '承認されました' : '却下されました';
    $color   = $status === 'approved' ? '#27ae60' : '#e74c3c';
    $commentHtml = $comment
        ? "<p><strong>管理者コメント:</strong><br>" . nl2br(h($comment)) . "</p>"
        : '';

    $body = _buildTemplate('申請結果通知', $user['name'], "
        <p>休暇申請（<strong>#{$requestId}</strong>）が
           <strong style='color:{$color}'>{$label}</strong>。</p>
        {$commentHtml}
    ");

    sendEmail($user['email'],
        "【PegaU】休暇申請が{$label} #{$requestId}",
        $body, $requestId, $status);
}

function _buildTemplate(string $title, string $userName, string $content): string
{
    $appName = APP_NAME;
    return <<<HTML
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <style>
    body{font-family:'Hiragino Sans','Meiryo',sans-serif;background:#f5f6fa;margin:0;padding:20px}
    .wrap{max-width:560px;margin:0 auto;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.1)}
    .hdr{background:#0D47A1;color:#fff;padding:16px 24px;font-size:18px}
    .body{padding:24px}
    .info-table{width:100%;border-collapse:collapse;margin:12px 0}
    .info-table th,.info-table td{padding:8px 12px;border:1px solid #ddd;text-align:left}
    .info-table th{background:#f0f4ff;width:120px}
    .ftr{background:#f5f6fa;padding:12px 24px;font-size:12px;color:#888;text-align:center}
  </style>
</head>
<body>
<div class="wrap">
  <div class="hdr">{$appName} ー {$title}</div>
  <div class="body">
    <p>{$userName} 様</p>
    {$content}
  </div>
  <div class="ftr">このメールは自動送信です。返信はご遠慮ください。</div>
</div>
</body>
</html>
HTML;
}
